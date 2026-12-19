<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Repositories\UserRepository;
use App\Services\NotificationService;

final class CustomerController
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly NotificationService $notifications
    ) {}

    public function index(Request $request): void
    {
        $search = trim((string) $request->query('q', ''));
        $customers = $this->users->listAllWithStats($search);

        Response::view('admin/customers/index', [
            'pageTitle' => 'Quản lý khách hàng — Admin',
            'customers' => $customers,
            'search' => $search,
        ], 200, 'layouts/admin');
    }

    /**
     * @param array<string, string> $params
     */
    public function toggleActive(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $current = current_user();
        if ($current !== null && (int) $current['id'] === $id) {
            Session::flash('error', 'Không thể tự khóa tài khoản quản trị đang đăng nhập.');
            Response::redirect('/admin/customers');
        }

        $this->users->toggleActive($id);
        Session::flash('success', 'Đã cập nhật trạng thái hoạt động của tài khoản.');
        Response::redirect('/admin/customers');
    }

    /**
     * @param array<string, string> $params
     */
    public function adjustPoints(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $delta = (int) $request->post('points_delta', 0);
        $reason = trim((string) $request->post('reason', 'Điều chỉnh từ quản trị viên'));

        if ($delta === 0) {
            Session::flash('error', 'Vui lòng nhập số điểm thay đổi khác 0.');
            Response::redirect('/admin/customers');
        }

        $this->users->adjustLoyaltyPoints($id, $delta);
        $sign = $delta > 0 ? "+{$delta}" : (string) $delta;
        $this->notifications->notify(
            $id,
            'Biến động điểm thưởng Aura Points',
            "Tài khoản của bạn vừa được điều chỉnh {$sign} điểm ({$reason}).",
            '/account/profile',
            'promo'
        );

        Session::flash('success', "Đã điều chỉnh {$sign} điểm thưởng cho khách hàng #{$id}.");
        Response::redirect('/admin/customers');
    }

    /**
     * @param array<string, string> $params
     */
    public function updateRole(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $role = (string) $request->post('role', 'customer');
        $current = current_user();

        if (!in_array($role, ['customer', 'admin'], true)) {
            Session::flash('error', 'Vai trò không hợp lệ.');
            Response::redirect('/admin/customers');
        }
        if ($current !== null && (int) $current['id'] === $id && $role !== 'admin') {
            Session::flash('error', 'Không thể tự hạ quyền tài khoản admin đang đăng nhập.');
            Response::redirect('/admin/customers');
        }

        $this->users->updateRole($id, $role);
        Session::flash('success', 'Đã cập nhật phân quyền người dùng.');
        Response::redirect('/admin/customers');
    }
}
