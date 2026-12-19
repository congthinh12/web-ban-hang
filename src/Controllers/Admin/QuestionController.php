<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\DomainException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\QuestionService;

final class QuestionController
{
    public function __construct(
        private readonly QuestionService $questions
    ) {}

    public function index(Request $request): void
    {
        Response::view('admin/questions/index', [
            'pageTitle' => 'Quản lý Hỏi & Đáp (Q&A) — Admin',
            'questions' => $this->questions->listAllForAdmin(),
        ], 200, 'layouts/admin');
    }

    /**
     * @param array<string, string> $params
     */
    public function reply(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $answer = (string) $request->post('answer', '');
        $admin = current_user();
        $adminName = ($admin['full_name'] ?? 'Aura Store CSKH') . ' (Aura Store)';

        try {
            $this->questions->reply($id, $answer, $adminName);
            Session::flash('success', 'Đã gửi câu trả lời cho khách hàng.');
        } catch (DomainException $e) {
            Session::flash('error', $e->getMessage());
        }
        Response::redirect('/admin/questions');
    }

    /**
     * @param array<string, string> $params
     */
    public function toggle(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $this->questions->toggleVisible($id);
        Session::flash('success', 'Đã cập nhật hiển thị câu hỏi.');
        Response::redirect('/admin/questions');
    }

    /**
     * @param array<string, string> $params
     */
    public function delete(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $this->questions->delete($id);
        Session::flash('success', 'Đã xóa câu hỏi.');
        Response::redirect('/admin/questions');
    }
}
