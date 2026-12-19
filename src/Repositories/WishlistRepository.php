<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class WishlistRepository
{
    public function __construct(
        private readonly PDO $pdo
    ) {}

    /**
     * @return array<int, int>
     */
    public function getProductIdsByUser(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT product_id FROM wishlists WHERE user_id = :user_id ORDER BY created_at DESC'
        );
        $stmt->execute(['user_id' => $userId]);
        $rows = $stmt->fetchAll(PDO::FETCH_COLUMN);

        return array_map('intval', is_array($rows) ? $rows : []);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getProductsByUser(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT p.*, c.name AS category_name, c.slug AS category_slug, w.created_at AS wishlisted_at
             FROM wishlists w
             INNER JOIN products p ON p.id = w.product_id
             INNER JOIN categories c ON c.id = p.category_id
             WHERE w.user_id = :user_id AND p.status = 'active'
             ORDER BY w.created_at DESC"
        );
        $stmt->execute(['user_id' => $userId]);

        return $stmt->fetchAll();
    }

    public function exists(int $userId, int $productId): bool
    {
        $stmt = $this->pdo->prepare(
            'SELECT 1 FROM wishlists WHERE user_id = :user_id AND product_id = :product_id LIMIT 1'
        );
        $stmt->execute([
            'user_id' => $userId,
            'product_id' => $productId,
        ]);

        return $stmt->fetchColumn() !== false;
    }

    public function add(int $userId, int $productId): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT IGNORE INTO wishlists (user_id, product_id) VALUES (:user_id, :product_id)'
        );
        $stmt->execute([
            'user_id' => $userId,
            'product_id' => $productId,
        ]);
    }

    public function remove(int $userId, int $productId): void
    {
        $stmt = $this->pdo->prepare(
            'DELETE FROM wishlists WHERE user_id = :user_id AND product_id = :product_id'
        );
        $stmt->execute([
            'user_id' => $userId,
            'product_id' => $productId,
        ]);
    }
}
