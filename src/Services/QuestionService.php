<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\DomainException;
use App\Repositories\ProductRepository;
use App\Repositories\QuestionRepository;

final class QuestionService
{
    public function __construct(
        private readonly QuestionRepository $questions,
        private readonly ProductRepository $products,
        private readonly NotificationService $notifications
    ) {}

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getForProduct(int $productId): array
    {
        return $this->questions->findVisibleByProduct($productId);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listAllForAdmin(): array
    {
        return $this->questions->listAllForAdmin();
    }

    /**
     * @return array<string, mixed>
     */
    public function ask(int $productId, ?int $userId, string $authorName, string $question): array
    {
        $product = $this->products->findById($productId);
        if ($product === null) {
            throw new DomainException('Sản phẩm không tồn tại.', 404);
        }

        $cleanAuthor = trim($authorName);
        $cleanQuestion = trim($question);

        if (mb_strlen($cleanAuthor) < 2) {
            throw new DomainException('Vui lòng nhập tên của bạn (tối thiểu 2 ký tự).', 422);
        }
        if (mb_strlen($cleanQuestion) < 8) {
            throw new DomainException('Nội dung câu hỏi cần tối thiểu 8 ký tự.', 422);
        }

        $id = $this->questions->create($productId, $userId, $cleanAuthor, $cleanQuestion);

        return [
            'id' => $id,
            'author_name' => $cleanAuthor,
            'question' => $cleanQuestion,
            'created_at' => date('d/m/Y H:i'),
        ];
    }

    public function reply(int $id, string $answer, string $answeredBy = 'Aura Store CSKH'): void
    {
        $cleanAnswer = trim($answer);
        if (mb_strlen($cleanAnswer) < 4) {
            throw new DomainException('Nội dung trả lời quá ngắn.', 422);
        }

        $row = $this->questions->findById($id);
        if ($row === null) {
            throw new DomainException('Không tìm thấy câu hỏi.', 404);
        }

        $this->questions->answer($id, $cleanAnswer, $answeredBy);

        if (!empty($row['user_id'])) {
            $this->notifications->notify(
                (int) $row['user_id'],
                'Aura Store đã trả lời câu hỏi của bạn',
                "Câu hỏi về sản phẩm {$row['product_name']} đã có phản hồi mới từ đội ngũ tư vấn.",
                '/products/' . $row['product_slug'] . '#tab-qa',
                'system'
            );
        }
    }

    public function toggleVisible(int $id): void
    {
        $this->questions->toggleVisible($id);
    }

    public function delete(int $id): void
    {
        $this->questions->delete($id);
    }
}
