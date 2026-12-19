<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\DomainException;
use App\Core\Session;
use App\Repositories\ProductRepository;
use App\Repositories\ReviewRepository;
use App\Repositories\WishlistRepository;

final class WishlistService
{
    private const SESSION_KEY = 'guest_wishlist';

    public function __construct(
        private readonly WishlistRepository $wishlists,
        private readonly ProductRepository $products,
        private readonly ReviewRepository $reviews
    ) {}

    /**
     * @return array<int, int>
     */
    public function getProductIds(?int $userId): array
    {
        if ($userId !== null) {
            return $this->wishlists->getProductIdsByUser($userId);
        }

        $raw = Session::get(self::SESSION_KEY, []);
        return is_array($raw) ? array_values(array_unique(array_map('intval', $raw))) : [];
    }

    /**
     * @return array{wishlisted: bool, count: int, product_ids: array<int, int>}
     */
    public function toggle(int $productId, ?int $userId): array
    {
        $product = $this->products->findById($productId);
        if ($product === null || ($product['status'] ?? '') !== 'active') {
            throw new DomainException('Sản phẩm không tồn tại.', 404);
        }

        if ($userId !== null) {
            if ($this->wishlists->exists($userId, $productId)) {
                $this->wishlists->remove($userId, $productId);
                $wishlisted = false;
            } else {
                $this->wishlists->add($userId, $productId);
                $wishlisted = true;
            }
            $ids = $this->wishlists->getProductIdsByUser($userId);
        } else {
            $ids = $this->getProductIds(null);
            if (in_array($productId, $ids, true)) {
                $ids = array_values(array_filter($ids, static fn(int $id): bool => $id !== $productId));
                $wishlisted = false;
            } else {
                array_unshift($ids, $productId);
                $wishlisted = true;
            }
            Session::set(self::SESSION_KEY, $ids);
        }

        return [
            'wishlisted' => $wishlisted,
            'count' => count($ids),
            'product_ids' => $ids,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getProducts(?int $userId): array
    {
        if ($userId !== null) {
            $items = $this->wishlists->getProductsByUser($userId);
        } else {
            $ids = $this->getProductIds(null);
            $items = $ids !== [] ? $this->products->findByIds($ids) : [];
        }

        if ($items === []) {
            return [];
        }

        $ratingsMap = $this->reviews->getRatingsMapForProducts(
            array_map(static fn(array $p): int => (int) $p['id'], $items)
        );

        foreach ($items as &$item) {
            $pid = (int) $item['id'];
            $item['avg_rating'] = $ratingsMap[$pid]['average'] ?? 0.0;
            $item['review_count'] = $ratingsMap[$pid]['count'] ?? 0;
        }
        unset($item);

        return $items;
    }
}
