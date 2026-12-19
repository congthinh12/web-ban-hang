<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Repositories\BlogRepository;
use App\Repositories\ProductRepository;

final class BlogController
{
    public function __construct(
        private readonly BlogRepository $posts,
        private readonly ProductRepository $products
    ) {}

    public function index(Request $request): void
    {
        Response::view('admin/blog/index', [
            'pageTitle' => 'Quản lý Blog công nghệ — Admin',
            'posts' => $this->posts->listAllForAdmin(),
            'products' => $this->products->findAllForAdmin(),
        ], 200, 'layouts/admin');
    }

    public function store(Request $request): void
    {
        $title = trim((string) $request->post('title', ''));
        $excerpt = trim((string) $request->post('excerpt', ''));
        $content = trim((string) $request->post('content', ''));

        if (mb_strlen($title) < 6 || mb_strlen($excerpt) < 10 || mb_strlen($content) < 20) {
            Session::flash('error', 'Vui lòng nhập đầy đủ tiêu đề, tóm tắt và nội dung bài viết.');
            Response::redirect('/admin/blog');
        }

        $rawSlug = trim((string) $request->post('slug', ''));
        $slug = $rawSlug !== '' ? slugify($rawSlug) : slugify($title) . '-' . substr((string) time(), -4);

        $data = $request->allPost();
        $data['slug'] = $slug;
        $data['is_published'] = 1;

        $this->posts->create($data);
        Session::flash('success', "Đã đăng bài viết \"{$title}\" lên Aura Journal.");
        Response::redirect('/admin/blog');
    }

    /**
     * @param array<string, string> $params
     */
    public function toggle(Request $request, array $params): void
    {
        $this->posts->togglePublish((int) ($params['id'] ?? 0));
        Session::flash('success', 'Đã cập nhật trạng thái xuất bản bài viết.');
        Response::redirect('/admin/blog');
    }

    /**
     * @param array<string, string> $params
     */
    public function delete(Request $request, array $params): void
    {
        $this->posts->delete((int) ($params['id'] ?? 0));
        Session::flash('success', 'Đã xóa bài viết.');
        Response::redirect('/admin/blog');
    }
}
