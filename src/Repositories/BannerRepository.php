<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class BannerRepository
{
    public function __construct(
        private readonly PDO $pdo
    ) {}

    /**
     * @return array<string, mixed>|null
     */
    public function getActiveHero(): ?array
    {
        $stmt = $this->pdo->query(
            'SELECT * FROM banners WHERE is_active = 1 ORDER BY sort_order ASC, id DESC LIMIT 1'
        );
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listAll(): array
    {
        $stmt = $this->pdo->query('SELECT * FROM banners ORDER BY sort_order ASC, id DESC');
        return $stmt->fetchAll();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO banners (eyebrow, title, subtitle, cta_label, cta_url, secondary_label, secondary_url, image_url, badge_text, highlight_title, highlight_price, highlight_url, is_active, sort_order)
             VALUES (:eyebrow, :title, :subtitle, :cta_label, :cta_url, :secondary_label, :secondary_url, :image_url, :badge_text, :highlight_title, :highlight_price, :highlight_url, :is_active, :sort_order)'
        );
        $stmt->execute([
            'eyebrow' => trim((string) ($data['eyebrow'] ?? 'Aura Collection 2026')),
            'title' => trim((string) ($data['title'] ?? '')),
            'subtitle' => trim((string) ($data['subtitle'] ?? '')),
            'cta_label' => trim((string) ($data['cta_label'] ?? 'Khám phá ngay')),
            'cta_url' => trim((string) ($data['cta_url'] ?? '/products')),
            'secondary_label' => trim((string) ($data['secondary_label'] ?? '')) ?: null,
            'secondary_url' => trim((string) ($data['secondary_url'] ?? '')) ?: null,
            'image_url' => trim((string) ($data['image_url'] ?? '/assets/images/products/headphones-anc.jpg')),
            'badge_text' => trim((string) ($data['badge_text'] ?? '')) ?: null,
            'highlight_title' => trim((string) ($data['highlight_title'] ?? '')) ?: null,
            'highlight_price' => trim((string) ($data['highlight_price'] ?? '')) ?: null,
            'highlight_url' => trim((string) ($data['highlight_url'] ?? '/products')),
            'is_active' => !empty($data['is_active']) ? 1 : 0,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function toggleActive(int $id): void
    {
        $stmt = $this->pdo->prepare('UPDATE banners SET is_active = IF(is_active = 1, 0, 1) WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    public function delete(int $id): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM banners WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }
}
