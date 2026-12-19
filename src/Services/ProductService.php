<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\DomainException;
use App\Repositories\CategoryRepository;
use App\Repositories\ProductImageRepository;
use App\Repositories\ProductRepository;
use App\Repositories\ProductVariantRepository;
use App\Repositories\ReviewRepository;

final class ProductService
{
    public function __construct(
        private readonly ProductRepository $products,
        private readonly CategoryRepository $categories,
        private readonly ReviewRepository $reviews,
        private readonly ProductVariantRepository $variants,
        private readonly ProductImageRepository $images
    ) {}

    /**
     * @return array{
     *   categories: array<int, array<string, mixed>>,
     *   new_products: array<int, array<string, mixed>>,
     *   discounted_products: array<int, array<string, mixed>>
     * }
     */
    public function getHomeData(): array
    {
        return [
            'categories' => $this->categories->allWithProductCount(),
            'new_products' => $this->attachRatings($this->products->getFeaturedNew(8)),
            'discounted_products' => $this->attachRatings($this->products->getDiscounted(4)),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function liveSearch(string $query, int $limit = 6): array
    {
        $clean = trim($query);
        if (mb_strlen($clean) < 1) {
            return [];
        }

        return $this->products->quickSearch($clean, $limit);
    }

    /**
     * @param array<int, int> $ids
     * @return array<int, array<string, mixed>>
     */
    public function getProductsForCompare(array $ids): array
    {
        $cleanIds = array_slice(array_values(array_unique(array_filter(array_map('intval', $ids), static fn(int $id): bool => $id > 0))), 0, 3);
        if ($cleanIds === []) {
            return [];
        }

        $items = $this->attachRatings($this->products->findByIds($cleanIds));
        foreach ($items as &$item) {
            $item['variants'] = $this->variants->getByProductId((int) $item['id']);
        }
        unset($item);

        return $items;
    }

    /**
     * @param array<string, mixed> $query
     * @return array<string, mixed>
     */
    public function listForStorefront(array $query, int $perPage = 9): array
    {
        $page = max(1, (int) ($query['page'] ?? 1));
        $categorySlug = trim((string) ($query['category'] ?? ''));
        $search = trim((string) ($query['q'] ?? ''));
        $sort = (string) ($query['sort'] ?? 'newest');
        $minPriceRaw = trim((string) ($query['min_price'] ?? ''));
        $maxPriceRaw = trim((string) ($query['max_price'] ?? ''));
        $inStock = !empty($query['in_stock']) && $query['in_stock'] !== '0';
        $onSale = !empty($query['on_sale']) && $query['on_sale'] !== '0';

        $categoryId = null;
        if ($categorySlug !== '') {
            $cat = $this->categories->findBySlug($categorySlug);
            $categoryId = $cat !== null ? (int) $cat['id'] : -1;
        }

        $minPrice = ($minPriceRaw !== '' && is_numeric($minPriceRaw)) ? (float) $minPriceRaw : null;
        $maxPrice = ($maxPriceRaw !== '' && is_numeric($maxPriceRaw)) ? (float) $maxPriceRaw : null;

        $allowedSorts = ['newest', 'price_asc', 'price_desc', 'discount'];
        if (!in_array($sort, $allowedSorts, true)) {
            $sort = 'newest';
        }

        $filterParams = [
            'status' => 'active',
            'category_id' => $categoryId,
            'search' => $search !== '' ? $search : null,
            'min_price' => $minPrice,
            'max_price' => $maxPrice,
            'in_stock' => $inStock,
            'on_sale' => $onSale,
            'sort' => $sort,
        ];

        $result = $this->products->paginate($filterParams, $page, $perPage);
        $totalPages = max(1, (int) ceil($result['total'] / $perPage));
        if ($page > $totalPages && $result['total'] > 0) {
            $page = $totalPages;
            $result = $this->products->paginate($filterParams, $page, $perPage);
        }

        return [
            'items' => $this->attachRatings($result['items']),
            'total' => $result['total'],
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => $totalPages,
            'categories' => $this->categories->allWithProductCount(),
            'filters' => [
                'category' => $categorySlug,
                'q' => $search,
                'min_price' => $minPriceRaw,
                'max_price' => $maxPriceRaw,
                'in_stock' => $inStock,
                'on_sale' => $onSale,
                'sort' => $sort,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getDetailBySlug(string $slug): array
    {
        $product = $this->products->findBySlug($slug);
        if ($product === null || ($product['status'] ?? '') !== 'active') {
            throw new DomainException('Sản phẩm không tồn tại hoặc đã ngừng kinh doanh.', 404);
        }

        $productId = (int) $product['id'];
        $related = $this->attachRatings(
            $this->products->getRelated((int) $product['category_id'], $productId, 4)
        );
        $reviewSummary = $this->reviews->getSummaryByProductId($productId);
        $product['avg_rating'] = $reviewSummary['average'];
        $product['review_count'] = $reviewSummary['count'];

        return [
            'product' => $product,
            'variants' => $this->variants->getByProductId($productId),
            'gallery_images' => $this->images->getByProductId($productId),
            'combo_products' => $this->products->getComboSuggestions($productId, 2),
            'related' => $related,
            'reviews' => $this->reviews->getByProductId($productId),
            'review_summary' => $reviewSummary,
        ];
    }

    /**
     * @param array<string, mixed> $query
     * @return array{items: array<int, array<string, mixed>>, total: int, page: int, total_pages: int}
     */
    public function listForAdmin(array $query, int $perPage = 12): array
    {
        $page = max(1, (int) ($query['page'] ?? 1));
        $search = trim((string) ($query['q'] ?? ''));

        $result = $this->products->paginate([
            'search' => $search !== '' ? $search : null,
            'sort' => 'newest',
        ], $page, $perPage);

        return [
            'items' => $result['items'],
            'total' => $result['total'],
            'page' => $page,
            'total_pages' => max(1, (int) ceil($result['total'] / $perPage)),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function findOrFail(int $id): array
    {
        $product = $this->products->findById($id);
        if ($product === null) {
            throw new DomainException('Không tìm thấy sản phẩm.', 404);
        }
        return $product;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getGalleryImages(int $productId): array
    {
        return $this->images->getByProductId($productId);
    }

    /**
     * @param array<int, string> $urls
     */
    public function addGalleryImages(int $productId, array $urls, string $altText = ''): void
    {
        foreach ($urls as $idx => $url) {
            $this->images->add($productId, $url, $altText, $idx);
        }
    }

    public function deleteGalleryImage(int $imageId, int $productId): void
    {
        $this->images->delete($imageId, $productId);
    }

    /**
     * @param array<string, mixed> $input
     */
    public function create(array $input): int
    {
        $data = $this->validateProductInput($input);
        $data['slug'] = $this->generateUniqueSlug($data['name']);
        return $this->products->create($data);
    }

    /**
     * @param array<string, mixed> $input
     */
    public function update(int $id, array $input): void
    {
        $existing = $this->findOrFail($id);
        $data = $this->validateProductInput($input);
        $data['slug'] = $existing['name'] === $data['name']
            ? (string) $existing['slug']
            : $this->generateUniqueSlug($data['name'], $id);

        $this->products->update($id, $data);
    }

    public function quickUpdateStockAndPrice(int $id, int $stockQuantity, ?float $discountPrice): void
    {
        $product = $this->findOrFail($id);
        if ($stockQuantity < 0) {
            throw new DomainException('Số lượng tồn kho không thể âm.', 422);
        }
        $basePrice = (float) $product['price'];
        if ($discountPrice !== null && ($discountPrice <= 0 || $discountPrice >= $basePrice)) {
            throw new DomainException('Giá khuyến mãi phải lớn hơn 0 và nhỏ hơn giá gốc (' . format_vnd($basePrice) . ').', 422);
        }

        $this->products->updateInlineStockAndPrice($id, $stockQuantity, $discountPrice);
    }

    public function delete(int $id): string
    {
        $this->findOrFail($id);
        if ($this->products->hasOrders($id)) {
            $this->products->deactivate($id);
            return 'Sản phẩm đã có đơn hàng nên đã được chuyển sang trạng thái ngừng bán.';
        }

        $this->products->delete($id);
        return 'Đã xóa sản phẩm thành công.';
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getAllCategories(): array
    {
        return $this->categories->all();
    }

    /**
     * @param array<int, array<string, mixed>> $items
     * @return array<int, array<string, mixed>>
     */
    private function attachRatings(array $items): array
    {
        if ($items === []) {
            return [];
        }

        $ids = array_map(static fn(array $p): int => (int) $p['id'], $items);
        $map = $this->reviews->getRatingsMapForProducts($ids);

        foreach ($items as &$item) {
            $id = (int) $item['id'];
            $item['avg_rating'] = $map[$id]['average'] ?? 0.0;
            $item['review_count'] = $map[$id]['count'] ?? 0;
        }
        unset($item);

        return $items;
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    private function validateProductInput(array $input): array
    {
        $name = trim((string) ($input['name'] ?? ''));
        $categoryId = (int) ($input['category_id'] ?? 0);
        $description = trim((string) ($input['description'] ?? ''));
        $price = (float) ($input['price'] ?? 0);
        $discountRaw = trim((string) ($input['discount_price'] ?? ''));
        $discountPrice = $discountRaw !== '' ? (float) $discountRaw : null;
        $stockQuantity = (int) ($input['stock_quantity'] ?? 0);
        $imageUrl = trim((string) ($input['image_url'] ?? ''));
        $status = in_array(($input['status'] ?? 'active'), ['active', 'inactive'], true)
            ? (string) $input['status']
            : 'active';

        $errors = [];
        if ($name === '') {
            $errors['name'] = 'Tên sản phẩm không được để trống.';
        }
        if ($categoryId <= 0 || $this->categories->findById($categoryId) === null) {
            $errors['category_id'] = 'Vui lòng chọn danh mục hợp lệ.';
        }
        if ($price <= 0) {
            $errors['price'] = 'Giá gốc phải lớn hơn 0.';
        }
        if ($discountPrice !== null && ($discountPrice <= 0 || $discountPrice >= $price)) {
            $errors['discount_price'] = 'Giá khuyến mãi phải lớn hơn 0 và nhỏ hơn giá gốc.';
        }
        if ($stockQuantity < 0) {
            $errors['stock_quantity'] = 'Số lượng tồn kho không thể âm.';
        }

        if ($errors !== []) {
            throw new DomainException('Dữ liệu sản phẩm chưa hợp lệ.', 422, $errors);
        }

        return [
            'category_id' => $categoryId,
            'name' => $name,
            'description' => $description,
            'price' => $price,
            'discount_price' => $discountPrice,
            'stock_quantity' => $stockQuantity,
            'image_url' => $imageUrl !== '' ? $imageUrl : '/assets/images/products/placeholder.svg',
            'status' => $status,
        ];
    }

    private function generateUniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = slugify($name) ?: 'san-pham';
        $slug = $base;
        $counter = 1;
        while (true) {
            $existing = $this->products->findBySlug($slug);
            if ($existing === null || ($ignoreId !== null && (int) $existing['id'] === $ignoreId)) {
                return $slug;
            }
            $slug = $base . '-' . $counter;
            $counter++;
        }
    }
}
