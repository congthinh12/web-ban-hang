<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class UserRepository
{
    public function __construct(
        private readonly PDO $pdo
    ) {}

    /**
     * @return array<string, mixed>|null
     */
    public function findByEmail(string $email): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, full_name, email, password_hash, phone, address, role, loyalty_points, is_active, created_at
             FROM users
             WHERE email = :email
             LIMIT 1'
        );
        $stmt->execute(['email' => $email]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, full_name, email, phone, address, role, loyalty_points, is_active, created_at
             FROM users
             WHERE id = :id
             LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findWithPasswordById(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, full_name, email, password_hash, phone, address, role, loyalty_points
             FROM users
             WHERE id = :id
             LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    /**
     * @param array{full_name: string, email: string, password_hash: string, phone: ?string, address: ?string, role?: string} $data
     */
    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO users (full_name, email, password_hash, phone, address, role)
             VALUES (:full_name, :email, :password_hash, :phone, :address, :role)'
        );
        $stmt->execute([
            'full_name' => $data['full_name'],
            'email' => $data['email'],
            'password_hash' => $data['password_hash'],
            'phone' => $data['phone'] ?? null,
            'address' => $data['address'] ?? null,
            'role' => $data['role'] ?? 'customer',
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function updateProfile(int $id, string $fullName, ?string $phone, ?string $address): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE users SET full_name = :full_name, phone = :phone, address = :address WHERE id = :id'
        );
        $stmt->execute([
            'full_name' => $fullName,
            'phone' => $phone,
            'address' => $address,
            'id' => $id,
        ]);
    }

    public function updatePassword(int $id, string $passwordHash): void
    {
        $stmt = $this->pdo->prepare('UPDATE users SET password_hash = :hash WHERE id = :id');
        $stmt->execute(['hash' => $passwordHash, 'id' => $id]);
    }

    public function getLoyaltyPoints(int $userId): int
    {
        $stmt = $this->pdo->prepare('SELECT loyalty_points FROM users WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $userId]);
        return (int) ($stmt->fetchColumn() ?: 0);
    }

    public function adjustLoyaltyPoints(int $userId, int $delta): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE users SET loyalty_points = GREATEST(0, CAST(loyalty_points AS SIGNED) + :delta) WHERE id = :id'
        );
        $stmt->execute(['delta' => $delta, 'id' => $userId]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listAllWithStats(string $search = ''): array
    {
        $where = '';
        $params = [];
        if (trim($search) !== '') {
            $where = 'WHERE u.full_name LIKE :q OR u.email LIKE :q OR u.phone LIKE :q';
            $params['q'] = '%' . trim($search) . '%';
        }

        $sql = "SELECT u.id, u.full_name, u.email, u.phone, u.role, u.loyalty_points, u.is_active, u.created_at,
                       COUNT(o.id) AS order_count,
                       COALESCE(SUM(CASE WHEN o.status <> 'cancelled' THEN o.total_amount ELSE 0 END), 0) AS total_spent
                FROM users u
                LEFT JOIN orders o ON o.user_id = u.id
                {$where}
                GROUP BY u.id
                ORDER BY u.created_at DESC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function toggleActive(int $id): void
    {
        $stmt = $this->pdo->prepare('UPDATE users SET is_active = IF(is_active = 1, 0, 1) WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    public function updateRole(int $id, string $role): void
    {
        $stmt = $this->pdo->prepare('UPDATE users SET role = :role WHERE id = :id');
        $stmt->execute(['role' => $role, 'id' => $id]);
    }

    public function countCustomers(): int
    {
        $stmt = $this->pdo->query("SELECT COUNT(*) FROM users WHERE role = 'customer'");
        return $stmt !== false ? (int) $stmt->fetchColumn() : 0;
    }
}
