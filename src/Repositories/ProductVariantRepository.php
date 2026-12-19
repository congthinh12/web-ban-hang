<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class ProductVariantRepository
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
            'SELECT * FROM product_variants
             WHERE product_id = :product_id
             ORDER BY is_default DESC, id ASC'
        );
        $stmt->execute(['product_id' => $productId]);
        return $stmt->fetchAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM product_variants WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * @param array<int, int> $ids
     * @return array<int, array<string, mixed>>
     */
    public function findByIds(array $ids): array
    {
        if ($ids === []) {
            return [];
        }
        $placeholders = [];
        $params = [];
        foreach (array_values(array_unique($ids)) as $idx => $id) {
            $key = ':vid_' . $idx;
            $placeholders[] = $key;
            $params[$key] = (int) $id;
        }
        $in = implode(', ', $placeholders);
        $stmt = $this->pdo->prepare("SELECT * FROM product_variants WHERE id IN ({$in})");
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v, PDO::PARAM_INT);
        }
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findForUpdate(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM product_variants WHERE id = :id LIMIT 1 FOR UPDATE');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    public function decrementStock(int $id, int $quantity): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE product_variants
             SET stock_quantity = stock_quantity - :qty_sub
             WHERE id = :id AND stock_quantity >= :qty_check'
        );
        $stmt->execute([
            'qty_sub' => $quantity,
            'qty_check' => $quantity,
            'id' => $id,
        ]);
        return $stmt->rowCount() > 0;
    }

    public function incrementStock(int $id, int $quantity): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE product_variants SET stock_quantity = stock_quantity + :qty WHERE id = :id'
        );
        $stmt->execute(['qty' => $quantity, 'id' => $id]);
    }
}
