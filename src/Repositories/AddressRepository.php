<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class AddressRepository
{
    public function __construct(
        private readonly PDO $pdo
    ) {}

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getByUserId(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM user_addresses
             WHERE user_id = :user_id
             ORDER BY is_default DESC, id DESC'
        );
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll();
    }

    /**
     * @param array{
     *   user_id: int,
     *   label: string,
     *   recipient_name: string,
     *   phone: string,
     *   address: string,
     *   region: string,
     *   is_default: int
     * } $data
     */
    public function create(array $data): int
    {
        if ($data['is_default'] === 1) {
            $this->clearDefault($data['user_id']);
        }

        $stmt = $this->pdo->prepare(
            'INSERT INTO user_addresses (user_id, label, recipient_name, phone, address, region, is_default)
             VALUES (:user_id, :label, :recipient_name, :phone, :address, :region, :is_default)'
        );
        $stmt->execute($data);
        return (int) $this->pdo->lastInsertId();
    }

    public function setDefault(int $id, int $userId): void
    {
        $this->clearDefault($userId);
        $stmt = $this->pdo->prepare(
            'UPDATE user_addresses SET is_default = 1 WHERE id = :id AND user_id = :user_id'
        );
        $stmt->execute(['id' => $id, 'user_id' => $userId]);
    }

    public function delete(int $id, int $userId): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM user_addresses WHERE id = :id AND user_id = :user_id');
        $stmt->execute(['id' => $id, 'user_id' => $userId]);
    }

    private function clearDefault(int $userId): void
    {
        $stmt = $this->pdo->prepare('UPDATE user_addresses SET is_default = 0 WHERE user_id = :user_id');
        $stmt->execute(['user_id' => $userId]);
    }
}
