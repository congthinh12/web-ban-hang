<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\DomainException;
use App\Core\Request;
use App\Core\Response;
use App\Services\CartService;
use App\Services\CouponService;

final class CartController
{
    public function __construct(
        private readonly CartService $cart,
        private readonly CouponService $coupons
    ) {}

    public function index(Request $request): void
    {
        $summary = $this->enrichSummary($this->cart->getSummary());

        Response::view('cart/index', [
            'pageTitle' => 'Giỏ hàng — Aura Store',
            'cart' => $summary,
            'activeCoupons' => $this->coupons->getActiveCoupons(),
        ]);
    }

    public function summaryApi(Request $request): void
    {
        Response::json([
            'success' => true,
            'cart' => $this->enrichSummary($this->cart->getSummary()),
        ]);
    }

    public function addApi(Request $request): void
    {
        $payload = $request->json();
        $productId = (int) ($payload['product_id'] ?? $request->post('product_id', 0));
        $quantity = (int) ($payload['quantity'] ?? $request->post('quantity', 1));
        $variantId = (int) ($payload['variant_id'] ?? $request->post('variant_id', 0));

        try {
            $summary = $this->enrichSummary($this->cart->addItem($productId, $quantity, $variantId));
            Response::json([
                'success' => true,
                'message' => 'Đã thêm sản phẩm vào giỏ hàng.',
                'cart' => $summary,
            ]);
        } catch (DomainException $e) {
            Response::json([
                'success' => false,
                'message' => $e->getMessage(),
            ], $e->getStatusCode());
        }
    }

    public function addBundleApi(Request $request): void
    {
        $payload = $request->json();
        $items = isset($payload['items']) && is_array($payload['items']) ? $payload['items'] : [];

        try {
            $summary = $this->enrichSummary($this->cart->addBundle($items));
            Response::json([
                'success' => true,
                'message' => 'Đã thêm trọn bộ Combo vào giỏ hàng!',
                'cart' => $summary,
            ]);
        } catch (DomainException $e) {
            Response::json([
                'success' => false,
                'message' => $e->getMessage(),
            ], $e->getStatusCode());
        }
    }

    public function updateApi(Request $request): void
    {
        $payload = $request->json();
        $cartKey = (string) ($payload['cart_key'] ?? $payload['product_id'] ?? $request->post('cart_key', $request->post('product_id', '0')));
        $quantity = (int) ($payload['quantity'] ?? $request->post('quantity', 0));

        try {
            $summary = $this->enrichSummary($this->cart->updateQuantity($cartKey, $quantity));
            Response::json([
                'success' => true,
                'message' => 'Đã cập nhật giỏ hàng.',
                'cart' => $summary,
            ]);
        } catch (DomainException $e) {
            Response::json([
                'success' => false,
                'message' => $e->getMessage(),
            ], $e->getStatusCode());
        }
    }

    public function removeApi(Request $request): void
    {
        $payload = $request->json();
        $cartKey = (string) ($payload['cart_key'] ?? $payload['product_id'] ?? $request->post('cart_key', $request->post('product_id', '0')));

        $summary = $this->enrichSummary($this->cart->removeItem($cartKey));
        Response::json([
            'success' => true,
            'message' => 'Đã xóa sản phẩm khỏi giỏ hàng.',
            'cart' => $summary,
        ]);
    }

    /**
     * @param array<string, mixed> $summary
     * @return array<string, mixed>
     */
    private function enrichSummary(array $summary): array
    {
        $subtotal = (float) ($summary['subtotal'] ?? 0.0);
        $coupon = $this->coupons->evaluateSessionCoupon($subtotal);
        $summary['coupon'] = $coupon;
        $summary['estimated_total'] = max(0.0, $subtotal - $coupon['discount_amount']);
        $summary['free_shipping_threshold'] = 2000000.0;
        return $summary;
    }
}
