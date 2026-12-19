<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\DomainException;
use App\Repositories\ProductRepository;
use App\Repositories\ReviewRepository;

final class ReviewService
{
    public function __construct(
        private readonly ReviewRepository $reviews,
        private readonly ProductRepository $products
    ) {}

    /**
     * @return array{
     *   items: array<int, array<string, mixed>>,
     *   summary: array{average: float, count: int, breakdown: array<int, int>}
     * }
     */
    public function getForProduct(int $productId): array
    {
        return [
            'items' => $this->reviews->getByProductId($productId),
            'summary' => $this->reviews->getSummaryByProductId($productId),
        ];
    }

    /**
     * @param array<string, mixed>|null $user
     * @param array<string, mixed> $input
     * @return array{
     *   items: array<int, array<string, mixed>>,
     *   summary: array{average: float, count: int, breakdown: array<int, int>}
     * }
     */
    public function addReview(int $productId, ?array $user, array $input): array
    {
        $product = $this->products->findById($productId);
        if ($product === null || ($product['status'] ?? '') !== 'active') {
            throw new DomainException('Sản phẩm không tồn tại.', 404);
        }

        $authorName = $user !== null
            ? (string) $user['full_name']
            : trim((string) ($input['author_name'] ?? ''));
        $rating = (int) ($input['rating'] ?? 0);
        $comment = trim((string) ($input['comment'] ?? ''));

        $errors = [];
        if ($authorName === '' || mb_strlen($authorName) < 2) {
            $errors['author_name'] = 'Vui lòng nhập tên của bạn (tối thiểu 2 ký tự).';
        }
        if ($rating < 1 || $rating > 5) {
            $errors['rating'] = 'Vui lòng chọn mức đánh giá từ 1 đến 5 sao.';
        }
        if ($comment === '' || mb_strlen($comment) < 5) {
            $errors['comment'] = 'Vui lòng viết nhận xét tối thiểu 5 ký tự.';
        }

        if ($errors !== []) {
            throw new DomainException('Thông tin đánh giá chưa đầy đủ.', 422, $errors);
        }

        $this->reviews->create([
            'product_id' => $productId,
            'user_id' => $user !== null ? (int) $user['id'] : null,
            'author_name' => $authorName,
            'rating' => $rating,
            'comment' => $comment,
        ]);

        return $this->getForProduct($productId);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listAllForAdmin(): array
    {
        return $this->reviews->allForAdmin();
    }

    public function toggleApproved(int $reviewId): void
    {
        $this->reviews->toggleApproved($reviewId);
    }

    public function reply(int $reviewId, string $replyText): void
    {
        $clean = trim($replyText);
        if ($clean === '' || mb_strlen($clean) < 3) {
            throw new DomainException('Nội dung phản hồi tối thiểu 3 ký tự.', 422);
        }
        $this->reviews->setAdminReply($reviewId, $clean);
    }

    public function delete(int $reviewId): void
    {
        $this->reviews->delete($reviewId);
    }
}
