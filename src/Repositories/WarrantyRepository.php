<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class WarrantyRepository
{
    public function __construct(
        private readonly PDO $pdo
    ) {}

    /**
     * @return array<int, array<string, mixed>>
     */
    public function search(string $query): array
    {
        $q = trim($query);
        if ($q === '') {
            return [];
        }

        $stmt = $this->pdo->prepare(
            'SELECT w.*, p.name AS product_name, p.slug AS product_slug, p.image_url AS product_image
             FROM warranties w
             INNER JOIN products p ON p.id = w.product_id
             WHERE w.serial_code = :exact OR w.customer_phone = :exact_phone OR w.serial_code LIKE :like_q
             ORDER BY w.created_at DESC
             LIMIT 20'
        );
        $stmt->execute([
            'exact' => strtoupper($q),
            'exact_phone' => $q,
            'like_q' => '%' . strtoupper($q) . '%',
        ]);

        return $stmt->fetchAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findBySerial(string $serialCode): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT w.*, p.name AS product_name, p.slug AS product_slug, p.image_url AS product_image
             FROM warranties w
             INNER JOIN products p ON p.id = w.product_id
             WHERE w.serial_code = :serial
             LIMIT 1'
        );
        $stmt->execute(['serial' => strtoupper(trim($serialCode))]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT w.*, p.name AS product_name
             FROM warranties w
             INNER JOIN products p ON p.id = w.product_id
             WHERE w.id = :id
             LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listAllForAdmin(): array
    {
        $stmt = $this->pdo->query(
            'SELECT w.*, p.name AS product_name, p.image_url AS product_image
             FROM warranties w
             INNER JOIN products p ON p.id = w.product_id
             ORDER BY w.created_at DESC, w.id DESC'
        );

        return $stmt->fetchAll();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO warranties (serial_code, order_id, product_id, user_id, customer_name, customer_phone, warranty_months, activated_at, expires_at, status, claim_note)
             VALUES (:serial_code, :order_id, :product_id, :user_id, :customer_name, :customer_phone, :warranty_months, :activated_at, :expires_at, :status, :claim_note)'
        );
        $stmt->execute([
            'serial_code' => strtoupper(trim((string) $data['serial_code'])),
            'order_id' => $data['order_id'] ?? null,
            'product_id' => (int) $data['product_id'],
            'user_id' => $data['user_id'] ?? null,
            'customer_name' => trim((string) $data['customer_name']),
            'customer_phone' => trim((string) $data['customer_phone']),
            'warranty_months' => (int) ($data['warranty_months'] ?? 24),
            'activated_at' => (string) $data['activated_at'],
            'expires_at' => (string) $data['expires_at'],
            'status' => (string) ($data['status'] ?? 'active'),
            'claim_note' => $data['claim_note'] ?? null,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function updateStatus(int $id, string $status, ?string $claimNote = null): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE warranties SET status = :status, claim_note = :claim_note WHERE id = :id'
        );
        $stmt->execute([
            'status' => $status,
            'claim_note' => $claimNote,
            'id' => $id,
        ]);
    }

    public function delete(int $id): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM warranties WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }
}
