<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Repositories\BannerRepository;

final class BannerController
{
    public function __construct(
        private readonly BannerRepository $banners
    ) {}

    public function index(Request $request): void
    {
        Response::view('admin/banners/index', [
            'pageTitle' => 'Quản lý Banner trang chủ — Admin',
            'banners' => $this->banners->listAll(),
        ], 200, 'layouts/admin');
    }

    public function store(Request $request): void
    {
        $title = trim((string) $request->post('title', ''));
        $subtitle = trim((string) $request->post('subtitle', ''));
        if (mb_strlen($title) < 4 || mb_strlen($subtitle) < 6) {
            Session::flash('error', 'Vui lòng nhập tiêu đề và mô tả banner đầy đủ.');
            Response::redirect('/admin/banners');
        }

        $data = $request->allPost();
        $data['is_active'] = 1;
        $this->banners->create($data);
        Session::flash('success', 'Đã thêm Banner trang chủ mới.');
        Response::redirect('/admin/banners');
    }

    /**
     * @param array<string, string> $params
     */
    public function toggle(Request $request, array $params): void
    {
        $this->banners->toggleActive((int) ($params['id'] ?? 0));
        Session::flash('success', 'Đã cập nhật trạng thái hiển thị Banner.');
        Response::redirect('/admin/banners');
    }

    /**
     * @param array<string, string> $params
     */
    public function delete(Request $request, array $params): void
    {
        $this->banners->delete((int) ($params['id'] ?? 0));
        Session::flash('success', 'Đã xóa Banner.');
        Response::redirect('/admin/banners');
    }
}
