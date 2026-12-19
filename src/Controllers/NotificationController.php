<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Services\NotificationService;

final class NotificationController
{
    public function __construct(
        private readonly NotificationService $notifications
    ) {}

    public function listApi(Request $request): void
    {
        $user = current_user();
        if ($user === null) {
            Response::json(['success' => false, 'message' => 'Vui lòng đăng nhập.'], 401);
            return;
        }

        $userId = (int) $user['id'];
        $items = $this->notifications->listForUser($userId, 15);
        $unread = $this->notifications->countUnread($userId);

        Response::json([
            'success' => true,
            'unread_count' => $unread,
            'items' => array_map(static fn(array $n): array => [
                'id' => (int) $n['id'],
                'title' => (string) $n['title'],
                'message' => (string) $n['message'],
                'link_url' => (string) ($n['link_url'] ?? '/account/orders'),
                'type' => (string) $n['type'],
                'is_read' => (int) $n['is_read'] === 1,
                'created_at' => date('d/m/Y H:i', strtotime((string) $n['created_at'])),
            ], $items),
        ]);
    }

    public function markAllReadApi(Request $request): void
    {
        $user = current_user();
        if ($user === null) {
            Response::json(['success' => false, 'message' => 'Vui lòng đăng nhập.'], 401);
            return;
        }

        $this->notifications->markAllRead((int) $user['id']);
        Response::json(['success' => true, 'unread_count' => 0]);
    }
}
