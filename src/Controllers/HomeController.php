<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Repositories\BannerRepository;
use App\Repositories\BlogRepository;
use App\Repositories\FlashSaleRepository;
use App\Services\ProductService;
use App\Services\WishlistService;

final class HomeController
{
    public function __construct(
        private readonly ProductService $products,
        private readonly WishlistService $wishlists,
        private readonly BannerRepository $banners,
        private readonly FlashSaleRepository $flashSales,
        private readonly BlogRepository $blogPosts
    ) {}

    public function index(Request $request): void
    {
        $data = $this->products->getHomeData();
        $user = current_user();
        $userId = $user !== null ? (int) $user['id'] : null;

        Response::view('home/index', [
            'pageTitle' => 'Aura Store — Công nghệ tối giản & Chính hãng',
            'categories' => $data['categories'],
            'newProducts' => $data['new_products'],
            'discountedProducts' => $data['discounted_products'],
            'wishlistIds' => $this->wishlists->getProductIds($userId),
            'heroBanner' => $this->banners->getActiveHero(),
            'activeFlashSale' => $this->flashSales->getActiveCampaign(),
            'latestPosts' => $this->blogPosts->listPublished(null, 3),
        ]);
    }
}
