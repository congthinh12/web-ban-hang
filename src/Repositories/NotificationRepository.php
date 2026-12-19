<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class NotificationRepository
{
    public function __construct(
        private readonly PDO $pdo
    ) {}

    public function create(int $userId, string $title, string $message, ?string $linkUrl = null, string $type = 'system'): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO notifications (user_id, title, message, link_url, type)
             VALUES (:user_id, :title, :message, :link_url, :type)'
        );
        $stmt->execute([
            'user_id' => $userId,
            'title' => $title,
            'message' => $message,
            'link_url' => $linkUrl,
            'type' => in_array($type, ['order', 'warranty', 'promo', 'system'], true) ? $type : 'system',
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listByUser(int $userId, int $limit = 15): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, title, message, link_url, type, is_read, created_at
             FROM notifications
             WHERE user_id = :user_id
             ORDER BY created_at DESC, id DESC
             LIMIT :lim'
        );
        $stmt->bindValue('user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue('lim', max(1, min(50, $limit)), PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function countUnread(int $userId): int
    {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM notifications WHERE user_id = :user_id AND is_read = 0'
        );
        $stmt->execute(['user_id' => $userId]);

        return (int) $stmt->fetchColumn();
    }

    public function markAllRead(int $userId): void
    {
        $stmt = $this->pdo->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = :user_id AND is_read = 0');
        $stmt->execute(['user_id' => $userId]);
    }

    public function markRead(int $id, int $userId): void
    {
        $stmt = $this->pdo->prepare('UPDATE notifications SET is_read = 1 WHERE id = :id AND user_id = :user_id');
        $stmt->execute(['id' => $id, 'user_id' => $userId]);
    }
}
