<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class QuestionRepository
{
    public function __construct(
        private readonly PDO $pdo
    ) {}

    /**
     * @return array<int, array<string, mixed>>
     */
    public function findVisibleByProduct(int $productId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, product_id, user_id, author_name, question, answer, answered_by, answered_at, created_at
             FROM product_questions
             WHERE product_id = :product_id AND is_visible = 1
             ORDER BY created_at DESC, id DESC'
        );
        $stmt->execute(['product_id' => $productId]);

        return $stmt->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listAllForAdmin(): array
    {
        $stmt = $this->pdo->query(
            'SELECT q.*, p.name AS product_name, p.slug AS product_slug
             FROM product_questions q
             INNER JOIN products p ON p.id = q.product_id
             ORDER BY (q.answer IS NULL) DESC, q.created_at DESC'
        );

        return $stmt->fetchAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT q.*, p.name AS product_name, p.slug AS product_slug
             FROM product_questions q
             INNER JOIN products p ON p.id = q.product_id
             WHERE q.id = :id LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    public function create(int $productId, ?int $userId, string $authorName, string $question): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO product_questions (product_id, user_id, author_name, question)
             VALUES (:product_id, :user_id, :author_name, :question)'
        );
        $stmt->execute([
            'product_id' => $productId,
            'user_id' => $userId,
            'author_name' => $authorName,
            'question' => $question,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function answer(int $id, string $answer, string $answeredBy): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE product_questions
             SET answer = :answer, answered_by = :answered_by, answered_at = NOW()
             WHERE id = :id'
        );
        $stmt->execute([
            'answer' => $answer,
            'answered_by' => $answeredBy,
            'id' => $id,
        ]);
    }

    public function toggleVisible(int $id): void
    {
        $stmt = $this->pdo->prepare('UPDATE product_questions SET is_visible = IF(is_visible = 1, 0, 1) WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    public function delete(int $id): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM product_questions WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }
}
