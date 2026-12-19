<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\DomainException;
use App\Core\Request;
use App\Core\Response;
use App\Services\ReviewService;

final class ReviewController
{
    public function __construct(
        private readonly ReviewService $reviews
    ) {}

    /**
     * @param array<string, string> $params
     */
    public function storeApi(Request $request, array $params): void
    {
        $productId = (int) ($params['id'] ?? 0);
        $payload = $request->json();
        if ($payload === []) {
            $payload = $request->allPost();
        }

        try {
            $data = $this->reviews->addReview($productId, current_user(), $payload);
            Response::json([
                'success' => true,
                'message' => 'Cảm ơn bạn đã gửi đánh giá sản phẩm!',
                'reviews' => $data['items'],
                'summary' => $data['summary'],
            ], 201);
        } catch (DomainException $e) {
            Response::json([
                'success' => false,
                'message' => $e->getMessage(),
                'errors' => $e->getErrors(),
            ], $e->getStatusCode());
        }
    }
}
