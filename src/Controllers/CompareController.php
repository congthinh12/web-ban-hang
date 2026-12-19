<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Services\ProductService;

final class CompareController
{
    public function __construct(
        private readonly ProductService $products
    ) {}

    public function index(Request $request): void
    {
        $raw = (string) $request->query('ids', '');
        $ids = array_map('intval', array_filter(explode(',', $raw)));
        $items = $this->products->getProductsForCompare($ids);

        Response::view('products/compare', [
            'pageTitle' => 'So sánh sản phẩm — Aura Store',
            'items' => $items,
        ]);
    }

    public function api(Request $request): void
    {
        $raw = (string) $request->query('ids', '');
        $ids = array_map('intval', array_filter(explode(',', $raw)));

        Response::json([
            'success' => true,
            'items' => $this->products->getProductsForCompare($ids),
        ]);
    }
}
