<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\NotificationRepository;

final class NotificationService
{
    public function __construct(
        private readonly NotificationRepository $notifications
    ) {}

    public function notify(?int $userId, string $title, string $message, ?string $linkUrl = null, string $type = 'system'): void
    {
        if ($userId === null || $userId <= 0) {
            return;
        }
        $this->notifications->create($userId, $title, $message, $linkUrl, $type);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listForUser(int $userId, int $limit = 15): array
    {
        return $this->notifications->listByUser($userId, $limit);
    }

    public function countUnread(?int $userId): int
    {
        if ($userId === null || $userId <= 0) {
            return 0;
        }
        return $this->notifications->countUnread($userId);
    }

    public function markAllRead(int $userId): void
    {
        $this->notifications->markAllRead($userId);
    }

    public function markRead(int $id, int $userId): void
    {
        $this->notifications->markRead($id, $userId);
    }
}
