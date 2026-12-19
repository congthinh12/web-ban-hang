<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\DomainException;
use App\Core\Request;
use App\Core\Response;
use App\Services\WishlistService;

final class WishlistController
{
    public function __construct(
        private readonly WishlistService $wishlists
    ) {}

    public function index(Request $request): void
    {
        $user = current_user();
        $userId = $user !== null ? (int) $user['id'] : null;

        Response::view('wishlist/index', [
            'pageTitle' => 'Sản phẩm yêu thích — Aura Store',
            'products' => $this->wishlists->getProducts($userId),
            'wishlistIds' => $this->wishlists->getProductIds($userId),
        ]);
    }

    public function toggleApi(Request $request): void
    {
        $payload = $request->json();
        $productId = (int) ($payload['product_id'] ?? $request->post('product_id', 0));
        $user = current_user();
        $userId = $user !== null ? (int) $user['id'] : null;

        try {
            $result = $this->wishlists->toggle($productId, $userId);
            Response::json([
                'success' => true,
                'message' => $result['wishlisted']
                    ? 'Đã thêm vào danh sách yêu thích.'
                    : 'Đã xóa khỏi danh sách yêu thích.',
                'wishlisted' => $result['wishlisted'],
                'count' => $result['count'],
            ]);
        } catch (DomainException $e) {
            Response::json(['success' => false, 'message' => $e->getMessage()], $e->getStatusCode());
        }
    }
}
