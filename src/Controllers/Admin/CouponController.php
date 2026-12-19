<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\DomainException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\CouponService;

final class CouponController
{
    public function __construct(
        private readonly CouponService $coupons
    ) {}

    public function index(Request $request): void
    {
        Response::view('admin/coupons/index', [
            'pageTitle' => 'Quản lý mã giảm giá — Admin',
            'coupons' => $this->coupons->listAllForAdmin(),
        ], 200, 'layouts/admin');
    }

    public function store(Request $request): void
    {
        try {
            $this->coupons->create($request->allPost());
            Session::flash('success', 'Đã tạo mã giảm giá mới.');
        } catch (DomainException $e) {
            Session::flash('error', $e->getMessage());
        }
        Response::redirect('/admin/coupons');
    }

    /**
     * @param array<string, string> $params
     */
    public function toggle(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        try {
            $this->coupons->toggleActive($id);
            Session::flash('success', 'Đã thay đổi trạng thái mã giảm giá.');
        } catch (DomainException $e) {
            Session::flash('error', $e->getMessage());
        }
        Response::redirect('/admin/coupons');
    }

    /**
     * @param array<string, string> $params
     */
    public function delete(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        try {
            $this->coupons->delete($id);
            Session::flash('success', 'Đã xóa mã giảm giá.');
        } catch (DomainException $e) {
            Session::flash('error', $e->getMessage());
        }
        Response::redirect('/admin/coupons');
    }
}
