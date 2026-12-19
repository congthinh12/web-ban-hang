<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\DomainException;
use App\Core\Session;
use App\Repositories\ProductRepository;
use App\Repositories\ProductVariantRepository;

final class CartService
{
    private const SESSION_KEY = 'cart';

    public function __construct(
        private readonly ProductRepository $products,
        private readonly ProductVariantRepository $variants
    ) {}

    /**
     * @return array{
     *   items: array<int, array<string, mixed>>,
     *   subtotal: float,
     *   total_quantity: int
     * }
     */
    public function getSummary(): array
    {
        $rawCart = $this->getNormalizedCart();
        if ($rawCart === []) {
            return ['items' => [], 'subtotal' => 0.0, 'total_quantity' => 0];
        }

        $productIds = [];
        $variantIds = [];
        foreach ($rawCart as $entry) {
            $productIds[] = $entry['product_id'];
            if ($entry['variant_id'] > 0) {
                $variantIds[] = $entry['variant_id'];
            }
        }

        $dbProducts = $this->products->findByIds($productIds);
        $indexedProducts = [];
        foreach ($dbProducts as $p) {
            $indexedProducts[(int) $p['id']] = $p;
        }

        $dbVariants = $this->variants->findByIds($variantIds);
        $indexedVariants = [];
        foreach ($dbVariants as $v) {
            $indexedVariants[(int) $v['id']] = $v;
        }

        $items = [];
        $subtotal = 0.0;
        $totalQuantity = 0;
        $cleaned = [];

        foreach ($rawCart as $cartKey => $entry) {
            $pid = $entry['product_id'];
            $vid = $entry['variant_id'];
            $qty = $entry['quantity'];

            $product = $indexedProducts[$pid] ?? null;
            if ($product === null || ($product['status'] ?? '') !== 'active') {
                continue;
            }

            $variant = $vid > 0 ? ($indexedVariants[$vid] ?? null) : null;
            if ($vid > 0 && ($variant === null || (int) $variant['product_id'] !== $pid)) {
                $variant = null;
                $vid = 0;
            }

            $stock = $variant !== null
                ? min((int) $variant['stock_quantity'], (int) $product['stock_quantity'])
                : (int) $product['stock_quantity'];

            if ($stock <= 0) {
                continue;
            }

            $finalQty = min(max(1, $qty), $stock);
            $baseUnit = $product['discount_price'] !== null
                ? (float) $product['discount_price']
                : (float) $product['price'];
            $delta = $variant !== null ? (float) $variant['price_delta'] : 0.0;
            $unitPrice = max(0.0, $baseUnit + $delta);
            $lineTotal = $unitPrice * $finalQty;

            $variantLabel = $variant !== null
                ? trim((string) $variant['color_name'] . ' • ' . (string) $variant['option_label'])
                : null;

            $key = $this->makeKey($pid, $vid);
            $cleaned[$key] = $finalQty;
            $subtotal += $lineTotal;
            $totalQuantity += $finalQty;

            $items[] = [
                'cart_key' => $key,
                'product_id' => $pid,
                'variant_id' => $vid > 0 ? $vid : null,
                'variant_label' => $variantLabel,
                'name' => (string) $product['name'],
                'slug' => (string) $product['slug'],
                'image_url' => (string) (($variant['image_url'] ?? null) ?: ($product['image_url'] ?? '/assets/images/products/placeholder.svg')),
                'category_name' => (string) ($product['category_name'] ?? ''),
                'original_price' => (float) $product['price'] + $delta,
                'unit_price' => $unitPrice,
                'quantity' => $finalQty,
                'stock_quantity' => $stock,
                'line_total' => $lineTotal,
            ];
        }

        Session::set(self::SESSION_KEY, $cleaned);

        return [
            'items' => $items,
            'subtotal' => $subtotal,
            'total_quantity' => $totalQuantity,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function addItem(int $productId, int $quantity = 1, int $variantId = 0): array
    {
        if ($quantity < 1) {
            throw new DomainException('Số lượng phải lớn hơn hoặc bằng 1.', 422);
        }

        $product = $this->products->findById($productId);
        if ($product === null || ($product['status'] ?? '') !== 'active') {
            throw new DomainException('Sản phẩm không tồn tại hoặc đã ngừng bán.', 404);
        }

        $stock = (int) $product['stock_quantity'];
        if ($variantId > 0) {
            $variant = $this->variants->findById($variantId);
            if ($variant === null || (int) $variant['product_id'] !== $productId) {
                throw new DomainException('Phiên bản sản phẩm không hợp lệ.', 422);
            }
            $stock = min($stock, (int) $variant['stock_quantity']);
        }

        if ($stock <= 0) {
            throw new DomainException('Sản phẩm hiện đã hết hàng.', 409);
        }

        $cart = $this->getRawKeyedCart();
        $key = $this->makeKey($productId, $variantId);
        $newQty = (int) ($cart[$key] ?? 0) + $quantity;

        if ($newQty > $stock) {
            throw new DomainException("Chỉ còn {$stock} sản phẩm trong kho.", 409);
        }

        $cart[$key] = $newQty;
        Session::set(self::SESSION_KEY, $cart);

        return $this->getSummary();
    }

    /**
     * Add multiple products in one action (for Combo / Frequently Bought Together).
     *
     * @param array<int, array{product_id: int, variant_id?: int}> $bundleItems
     * @return array<string, mixed>
     */
    public function addBundle(array $bundleItems): array
    {
        if ($bundleItems === []) {
            throw new DomainException('Vui lòng chọn ít nhất 1 sản phẩm trong combo.', 422);
        }

        foreach ($bundleItems as $b) {
            $pid = (int) ($b['product_id'] ?? 0);
            $vid = (int) ($b['variant_id'] ?? 0);
            if ($pid > 0) {
                $this->addItem($pid, 1, $vid);
            }
        }

        return $this->getSummary();
    }

    /**
     * @return array<string, mixed>
     */
    public function updateQuantity(string $cartKeyOrProductId, int $quantity): array
    {
        $cart = $this->getRawKeyedCart();
        $key = $this->resolveKey($cart, $cartKeyOrProductId);
        if ($key === null || !isset($cart[$key])) {
            throw new DomainException('Sản phẩm không có trong giỏ hàng.', 404);
        }

        if ($quantity <= 0) {
            unset($cart[$key]);
            Session::set(self::SESSION_KEY, $cart);
            return $this->getSummary();
        }

        [$pid, $vid] = $this->parseKey($key);
        $product = $this->products->findById($pid);
        if ($product === null || ($product['status'] ?? '') !== 'active') {
            unset($cart[$key]);
            Session::set(self::SESSION_KEY, $cart);
            throw new DomainException('Sản phẩm không còn khả dụng.', 404);
        }

        $stock = (int) $product['stock_quantity'];
        if ($vid > 0) {
            $variant = $this->variants->findById($vid);
            if ($variant !== null) {
                $stock = min($stock, (int) $variant['stock_quantity']);
            }
        }

        if ($quantity > $stock) {
            throw new DomainException("Số lượng vượt quá tồn kho hiện tại ({$stock} sản phẩm).", 409);
        }

        $cart[$key] = $quantity;
        Session::set(self::SESSION_KEY, $cart);

        return $this->getSummary();
    }

    /**
     * @return array<string, mixed>
     */
    public function removeItem(string $cartKeyOrProductId): array
    {
        $cart = $this->getRawKeyedCart();
        $key = $this->resolveKey($cart, $cartKeyOrProductId);
        if ($key !== null) {
            unset($cart[$key]);
            Session::set(self::SESSION_KEY, $cart);
        }

        return $this->getSummary();
    }

    public function clear(): void
    {
        Session::remove(self::SESSION_KEY);
    }

    public function getTotalQuantity(): int
    {
        return array_sum($this->getRawKeyedCart());
    }

    private function makeKey(int $productId, int $variantId): string
    {
        return $productId . ':' . max(0, $variantId);
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function parseKey(string $key): array
    {
        if (str_contains($key, ':')) {
            [$p, $v] = explode(':', $key, 2);
            return [(int) $p, (int) $v];
        }
        return [(int) $key, 0];
    }

    /**
     * @param array<string, int> $cart
     */
    private function resolveKey(array $cart, string $input): ?string
    {
        if (isset($cart[$input])) {
            return $input;
        }
        $fallback = $this->makeKey((int) $input, 0);
        if (isset($cart[$fallback])) {
            return $fallback;
        }
        foreach (array_keys($cart) as $k) {
            if (str_starts_with($k, ((int) $input) . ':')) {
                return $k;
            }
        }
        return null;
    }

    /**
     * @return array<string, int>
     */
    private function getRawKeyedCart(): array
    {
        $raw = Session::get(self::SESSION_KEY, []);
        if (!is_array($raw)) {
            return [];
        }
        $normalized = [];
        foreach ($raw as $k => $qty) {
            [$pid, $vid] = $this->parseKey((string) $k);
            if ($pid > 0 && (int) $qty > 0) {
                $key = $this->makeKey($pid, $vid);
                $normalized[$key] = ($normalized[$key] ?? 0) + (int) $qty;
            }
        }
        return $normalized;
    }

    /**
     * @return array<string, array{product_id: int, variant_id: int, quantity: int}>
     */
    private function getNormalizedCart(): array
    {
        $keyed = $this->getRawKeyedCart();
        $out = [];
        foreach ($keyed as $k => $qty) {
            [$pid, $vid] = $this->parseKey($k);
            $out[$k] = ['product_id' => $pid, 'variant_id' => $vid, 'quantity' => $qty];
        }
        return $out;
    }
}
