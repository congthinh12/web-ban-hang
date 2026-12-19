<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class CouponRepository
{
    public function __construct(
        private readonly PDO $pdo
    ) {}

    /**
     * @return array<string, mixed>|null
     */
    public function findByCode(string $code): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM coupons WHERE UPPER(code) = UPPER(:code) LIMIT 1'
        );
        $stmt->execute(['code' => trim($code)]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    /**
     * Lock coupon row inside an active checkout transaction to prevent race conditions on usage_limit.
     *
     * @return array<string, mixed>|null
     */
    public function findByCodeForUpdate(string $code): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM coupons WHERE UPPER(code) = UPPER(:code) LIMIT 1 FOR UPDATE'
        );
        $stmt->execute(['code' => trim($code)]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    public function incrementUsage(int $id): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE coupons SET used_count = used_count + 1 WHERE id = :id'
        );
        $stmt->execute(['id' => $id]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getActiveCoupons(): array
    {
        $stmt = $this->pdo->query(
            'SELECT code, description, type, value, min_order_amount, max_discount_amount, expires_at
             FROM coupons
             WHERE is_active = 1
               AND (expires_at IS NULL OR expires_at > NOW())
               AND (usage_limit IS NULL OR used_count < usage_limit)
             ORDER BY id ASC'
        );

        return $stmt !== false ? $stmt->fetchAll() : [];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function all(): array
    {
        $stmt = $this->pdo->query('SELECT * FROM coupons ORDER BY id DESC');
        return $stmt !== false ? $stmt->fetchAll() : [];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM coupons WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO coupons (code, description, type, value, min_order_amount, max_discount_amount, usage_limit, expires_at, is_active)
             VALUES (:code, :description, :type, :value, :min_order_amount, :max_discount_amount, :usage_limit, :expires_at, :is_active)'
        );
        $stmt->execute($data);
        return (int) $this->pdo->lastInsertId();
    }

    public function toggleActive(int $id): void
    {
        $stmt = $this->pdo->prepare('UPDATE coupons SET is_active = IF(is_active = 1, 0, 1) WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    public function delete(int $id): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM coupons WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }
}
