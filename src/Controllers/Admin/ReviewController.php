<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\DomainException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\ReviewService;

final class ReviewController
{
    public function __construct(
        private readonly ReviewService $reviews
    ) {}

    public function index(Request $request): void
    {
        Response::view('admin/reviews/index', [
            'pageTitle' => 'Quản lý đánh giá — Admin',
            'reviews' => $this->reviews->listAllForAdmin(),
        ], 200, 'layouts/admin');
    }

    /**
     * @param array<string, string> $params
     */
    public function toggle(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $this->reviews->toggleApproved($id);
        Session::flash('success', 'Đã cập nhật trạng thái hiển thị đánh giá.');
        Response::redirect('/admin/reviews');
    }

    /**
     * @param array<string, string> $params
     */
    public function reply(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $reply = (string) $request->post('admin_reply', '');
        try {
            $this->reviews->reply($id, $reply);
            Session::flash('success', 'Đã gửi phản hồi từ Aura Store.');
        } catch (DomainException $e) {
            Session::flash('error', $e->getMessage());
        }
        Response::redirect('/admin/reviews');
    }

    /**
     * @param array<string, string> $params
     */
    public function delete(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $this->reviews->delete($id);
        Session::flash('success', 'Đã xóa đánh giá.');
        Response::redirect('/admin/reviews');
    }
}
