<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Repositories\FlashSaleRepository;
use App\Repositories\ProductRepository;

final class FlashSaleController
{
    public function __construct(
        private readonly FlashSaleRepository $flashSales,
        private readonly ProductRepository $products
    ) {}

    public function index(Request $request): void
    {
        Response::view('admin/flash_sales/index', [
            'pageTitle' => 'Quản lý Flash Sale — Admin',
            'campaigns' => $this->flashSales->listAllForAdmin(),
            'products' => $this->products->findAllForAdmin(),
        ], 200, 'layouts/admin');
    }

    public function store(Request $request): void
    {
        $name = trim((string) $request->post('name', ''));
        $startsAt = str_replace('T', ' ', trim((string) $request->post('starts_at', '')));
        $endsAt = str_replace('T', ' ', trim((string) $request->post('ends_at', '')));

        if (mb_strlen($name) < 3 || $startsAt === '' || $endsAt === '' || strtotime($endsAt) <= strtotime($startsAt)) {
            Session::flash('error', 'Tên chiến dịch hoặc khung giờ bắt đầu / kết thúc không hợp lệ.');
            Response::redirect('/admin/flash-sales');
        }

        $this->flashSales->createCampaign($name, $startsAt, $endsAt);
        Session::flash('success', "Đã tạo chiến dịch Flash Sale \"{$name}\".");
        Response::redirect('/admin/flash-sales');
    }

    /**
     * @param array<string, string> $params
     */
    public function addItem(Request $request, array $params): void
    {
        $campaignId = (int) ($params['id'] ?? 0);
        $productId = (int) $request->post('product_id', 0);
        $salePrice = (float) $request->post('sale_price', 0);
        $stockLimit = (int) $request->post('stock_limit', 20);

        if ($campaignId <= 0 || $productId <= 0 || $salePrice <= 0) {
            Session::flash('error', 'Vui lòng chọn sản phẩm và giá Flash Sale hợp lệ.');
            Response::redirect('/admin/flash-sales');
        }

        $this->flashSales->addItem($campaignId, $productId, $salePrice, $stockLimit);
        Session::flash('success', 'Đã thêm sản phẩm vào khung giờ Flash Sale.');
        Response::redirect('/admin/flash-sales');
    }

    /**
     * @param array<string, string> $params
     */
    public function removeItem(Request $request, array $params): void
    {
        $this->flashSales->removeItem((int) ($params['itemId'] ?? 0));
        Session::flash('success', 'Đã gỡ sản phẩm khỏi Flash Sale.');
        Response::redirect('/admin/flash-sales');
    }

    /**
     * @param array<string, string> $params
     */
    public function toggle(Request $request, array $params): void
    {
        $this->flashSales->toggleCampaign((int) ($params['id'] ?? 0));
        Session::flash('success', 'Đã cập nhật trạng thái chiến dịch Flash Sale.');
        Response::redirect('/admin/flash-sales');
    }

    /**
     * @param array<string, string> $params
     */
    public function delete(Request $request, array $params): void
    {
        $this->flashSales->deleteCampaign((int) ($params['id'] ?? 0));
        Session::flash('success', 'Đã xóa chiến dịch Flash Sale.');
        Response::redirect('/admin/flash-sales');
    }
}
