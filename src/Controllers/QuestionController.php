<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\DomainException;
use App\Core\Request;
use App\Core\Response;
use App\Services\QuestionService;

final class QuestionController
{
    public function __construct(
        private readonly QuestionService $questions
    ) {}

    /**
     * @param array<string, string> $params
     */
    public function storeApi(Request $request, array $params): void
    {
        $productId = (int) ($params['id'] ?? 0);
        $user = current_user();
        $userId = $user !== null ? (int) $user['id'] : null;
        $authorName = $user !== null
            ? (string) $user['full_name']
            : (string) $request->post('author_name', '');
        $question = (string) $request->post('question', '');

        try {
            $created = $this->questions->ask($productId, $userId, $authorName, $question);
            Response::json([
                'success' => true,
                'message' => 'Đã gửi câu hỏi! Aura Store sẽ phản hồi sớm nhất.',
                'question' => $created,
            ], 201);
        } catch (DomainException $e) {
            Response::json([
                'success' => false,
                'message' => $e->getMessage(),
            ], $e->statusCode());
        }
    }
}
