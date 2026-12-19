<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\DomainException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\CategoryService;

final class CategoryController
{
    public function __construct(
        private readonly CategoryService $categories
    ) {}

    public function index(Request $request): void
    {
        Response::view('admin/categories/index', [
            'pageTitle' => 'Quản lý danh mục — Admin',
            'categories' => $this->categories->allWithCounts(),
        ], 200, 'layouts/admin');
    }

    public function store(Request $request): void
    {
        try {
            $this->categories->create($request->allPost());
            Session::flash('success', 'Đã thêm danh mục mới thành công.');
        } catch (DomainException $e) {
            Session::flash('error', $e->getMessage());
        }
        Response::redirect('/admin/categories');
    }

    /**
     * @param array<string, string> $params
     */
    public function update(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        try {
            $this->categories->update($id, $request->allPost());
            Session::flash('success', 'Đã cập nhật danh mục.');
        } catch (DomainException $e) {
            Session::flash('error', $e->getMessage());
        }
        Response::redirect('/admin/categories');
    }

    /**
     * @param array<string, string> $params
     */
    public function delete(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        try {
            $this->categories->delete($id);
            Session::flash('success', 'Đã xóa danh mục thành công.');
        } catch (DomainException $e) {
            Session::flash('error', $e->getMessage());
        }
        Response::redirect('/admin/categories');
    }
}
