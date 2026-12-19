<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\DomainException;
use App\Core\Request;
use App\Core\Response;
use App\Services\ProductService;
use App\Services\QuestionService;
use App\Services\WishlistService;

final class ProductController
{
    public function __construct(
        private readonly ProductService $products,
        private readonly WishlistService $wishlists,
        private readonly ?QuestionService $questions = null
    ) {}

    public function index(Request $request): void
    {
        $catalog = $this->products->listForStorefront($request->allQuery(), 9);
        $user = current_user();
        $userId = $user !== null ? (int) $user['id'] : null;
        $wishlistIds = $this->wishlists->getProductIds($userId);

        if ($request->isAjax()) {
            Response::json([
                'success' => true,
                'data' => $catalog,
                'wishlist_ids' => $wishlistIds,
            ]);
            return;
        }

        Response::view('products/index', [
            'pageTitle' => 'Cửa hàng sản phẩm — Aura Store',
            'catalog' => $catalog,
            'wishlistIds' => $wishlistIds,
        ]);
    }

    public function liveSearchApi(Request $request): void
    {
        $q = trim((string) $request->query('q', ''));
        $items = $this->products->liveSearch($q, 6);

        Response::json([
            'success' => true,
            'query' => $q,
            'items' => $items,
        ]);
    }

    /**
     * @param array<string, string> $params
     */
    public function quickViewApi(Request $request, array $params): void
    {
        $slug = (string) ($params['slug'] ?? '');
        $user = current_user();
        $userId = $user !== null ? (int) $user['id'] : null;

        try {
            $detail = $this->products->getDetailBySlug($slug);
            $wishlistIds = $this->wishlists->getProductIds($userId);
            $product = $detail['product'];
            $product['wishlisted'] = in_array((int) $product['id'], $wishlistIds, true);

            Response::json([
                'success' => true,
                'product' => $product,
            ]);
        } catch (DomainException $e) {
            Response::json(['success' => false, 'message' => $e->getMessage()], $e->getStatusCode());
        }
    }

    /**
     * @param array<string, string> $params
     */
    public function show(Request $request, array $params): void
    {
        $slug = (string) ($params['slug'] ?? '');
        $user = current_user();
        $userId = $user !== null ? (int) $user['id'] : null;

        try {
            $detail = $this->products->getDetailBySlug($slug);
        } catch (DomainException $e) {
            Response::view('errors/404', [
                'pageTitle' => 'Không tìm thấy sản phẩm',
                'message' => $e->getMessage(),
            ], 404);
            return;
        }

        Response::view('products/show', [
            'pageTitle' => $detail['product']['name'] . ' — Aura Store',
            'product' => $detail['product'],
            'questions' => $this->questions !== null ? $this->questions->getForProduct((int) $detail['product']['id']) : [],
            'variants' => $detail['variants'],
            'galleryImages' => $detail['gallery_images'],
            'comboProducts' => $detail['combo_products'],
            'relatedProducts' => $detail['related'],
            'reviews' => $detail['reviews'],
            'reviewSummary' => $detail['review_summary'],
            'wishlistIds' => $this->wishlists->getProductIds($userId),
        ]);
    }
}
