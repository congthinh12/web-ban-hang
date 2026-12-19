<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\DomainException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\OrderService;

final class OrderController
{
    public function __construct(
        private readonly OrderService $orders
    ) {}

    public function index(Request $request): void
    {
        $status = $request->query('status');
        $page = (int) $request->query('page', 1);

        $data = $this->orders->listAllForAdmin(is_string($status) ? $status : null, $page, 12);

        Response::view('admin/orders/index', [
            'pageTitle' => 'Quản lý đơn hàng — Admin',
            'ordersData' => $data,
            'currentStatus' => is_string($status) ? $status : '',
        ], 200, 'layouts/admin');
    }

    /**
     * @param array<string, string> $params
     */
    public function show(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);

        try {
            $detail = $this->orders->getOrderDetailForAdmin($id);
        } catch (DomainException $e) {
            Session::flash('error', $e->getMessage());
            Response::redirect('/admin/orders');
        }

        Response::view('admin/orders/show', [
            'pageTitle' => "Chi tiết đơn hàng #{$id} — Admin",
            'order' => $detail['order'],
            'items' => $detail['items'],
        ], 200, 'layouts/admin');
    }

    /**
     * @param array<string, string> $params
     */
    public function updateStatus(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $status = (string) $request->post('status', '');

        try {
            $this->orders->updateStatus($id, $status);
            Session::flash('success', "Đã cập nhật trạng thái đơn hàng #{$id}.");
        } catch (DomainException $e) {
            Session::flash('error', $e->getMessage());
        }

        Response::redirect("/admin/orders/{$id}");
    }

    public function exportCsv(Request $request): void
    {
        $status = $request->query('status');
        $cleanStatus = is_string($status) && $status !== '' ? $status : null;
        $rows = $this->orders->getOrdersForCsvExport($cleanStatus);

        $filename = 'aura-store-orders-' . date('Ymd-His') . ($cleanStatus ? '-' . $cleanStatus : '') . '.csv';

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        $out = fopen('php://output', 'wb');
        if ($out === false) {
            return;
        }

        // UTF-8 BOM for Microsoft Excel compatibility with Vietnamese characters
        fwrite($out, "\xEF\xBB\xBF");

        fputcsv($out, [
            'Mã đơn',
            'Khách hàng',
            'Số điện thoại',
            'Địa chỉ giao hàng',
            'Khu vực',
            'Số SP',
            'Tạm tính (VNĐ)',
            'Phí vận chuyển (VNĐ)',
            'Mã giảm giá',
            'Giảm giá (VNĐ)',
            'Tổng thanh toán (VNĐ)',
            'Phương thức thanh toán',
            'Trạng thái',
            'Ngày đặt',
        ]);

        foreach ($rows as $row) {
            fputcsv($out, [
                '#' . $row['id'],
                $row['customer_name'],
                $row['customer_phone'],
                $row['shipping_address'],
                shipping_region_label((string) ($row['shipping_region'] ?? 'inner_city')),
                $row['item_count'],
                (float) ($row['subtotal_amount'] ?? $row['total_amount']),
                (float) ($row['shipping_fee'] ?? 0),
                $row['coupon_code'] ?? '',
                (float) ($row['discount_amount'] ?? 0),
                (float) $row['total_amount'],
                payment_method_label((string) $row['payment_method']),
                order_status_label((string) $row['status']),
                $row['created_at'],
            ]);
        }

        fclose($out);
        exit;
    }
}
