<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class ProductImageRepository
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
            'SELECT * FROM product_images
             WHERE product_id = :product_id
             ORDER BY sort_order ASC, id ASC'
        );
        $stmt->execute(['product_id' => $productId]);
        return $stmt->fetchAll();
    }

    public function add(int $productId, string $imageUrl, string $altText = '', int $sortOrder = 0): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO product_images (product_id, image_url, alt_text, sort_order)
             VALUES (:product_id, :image_url, :alt_text, :sort_order)'
        );
        $stmt->execute([
            'product_id' => $productId,
            'image_url' => $imageUrl,
            'alt_text' => $altText,
            'sort_order' => $sortOrder,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function delete(int $id, int $productId): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM product_images WHERE id = :id AND product_id = :product_id');
        $stmt->execute(['id' => $id, 'product_id' => $productId]);
    }
}
