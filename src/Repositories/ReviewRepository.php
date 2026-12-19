<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class ReviewRepository
{
    public function __construct(
        private readonly PDO $pdo
    ) {}

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getByProductId(int $productId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, product_id, user_id, author_name, rating, comment, admin_reply, replied_at, created_at
             FROM reviews
             WHERE product_id = :product_id AND is_approved = 1
             ORDER BY created_at DESC, id DESC'
        );
        $stmt->execute(['product_id' => $productId]);

        return $stmt->fetchAll();
    }

    /**
     * @return array{average: float, count: int, breakdown: array<int, int>}
     */
    public function getSummaryByProductId(int $productId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT rating, COUNT(*) AS cnt
             FROM reviews
             WHERE product_id = :product_id AND is_approved = 1
             GROUP BY rating'
        );
        $stmt->execute(['product_id' => $productId]);
        $rows = $stmt->fetchAll();

        $breakdown = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
        $totalCount = 0;
        $totalScore = 0;

        foreach ($rows as $row) {
            $star = (int) $row['rating'];
            $cnt = (int) $row['cnt'];
            if (isset($breakdown[$star])) {
                $breakdown[$star] = $cnt;
                $totalCount += $cnt;
                $totalScore += $star * $cnt;
            }
        }

        return [
            'average' => $totalCount > 0 ? round($totalScore / $totalCount, 1) : 0.0,
            'count' => $totalCount,
            'breakdown' => $breakdown,
        ];
    }

    /**
     * @param array<int, int> $productIds
     * @return array<int, array{average: float, count: int}>
     */
    public function getRatingsMapForProducts(array $productIds): array
    {
        if ($productIds === []) {
            return [];
        }

        $placeholders = [];
        $params = [];
        foreach (array_values(array_unique($productIds)) as $idx => $id) {
            $key = ':pid_' . $idx;
            $placeholders[] = $key;
            $params[$key] = (int) $id;
        }

        $inClause = implode(', ', $placeholders);
        $stmt = $this->pdo->prepare(
            "SELECT product_id, ROUND(AVG(rating), 1) AS avg_rating, COUNT(*) AS review_count
             FROM reviews
             WHERE is_approved = 1 AND product_id IN ({$inClause})
             GROUP BY product_id"
        );
        foreach ($params as $key => $val) {
            $stmt->bindValue($key, $val, PDO::PARAM_INT);
        }
        $stmt->execute();

        $map = [];
        foreach ($stmt->fetchAll() as $row) {
            $map[(int) $row['product_id']] = [
                'average' => (float) $row['avg_rating'],
                'count' => (int) $row['review_count'],
            ];
        }

        return $map;
    }

    /**
     * @param array{product_id: int, user_id: ?int, author_name: string, rating: int, comment: string} $data
     */
    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO reviews (product_id, user_id, author_name, rating, comment, is_approved)
             VALUES (:product_id, :user_id, :author_name, :rating, :comment, 1)'
        );
        $stmt->execute($data);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function allForAdmin(): array
    {
        $stmt = $this->pdo->query(
            'SELECT r.*, p.name AS product_name, p.slug AS product_slug
             FROM reviews r
             INNER JOIN products p ON p.id = r.product_id
             ORDER BY r.created_at DESC, r.id DESC'
        );
        return $stmt !== false ? $stmt->fetchAll() : [];
    }

    public function toggleApproved(int $id): void
    {
        $stmt = $this->pdo->prepare('UPDATE reviews SET is_approved = IF(is_approved = 1, 0, 1) WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    public function setAdminReply(int $id, string $reply): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE reviews SET admin_reply = :reply, replied_at = NOW() WHERE id = :id'
        );
        $stmt->execute(['reply' => $reply, 'id' => $id]);
    }

    public function delete(int $id): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM reviews WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }
}
