<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class BlogRepository
{
    public function __construct(
        private readonly PDO $pdo
    ) {}

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listPublished(?string $category = null, int $limit = 12): array
    {
        $where = 'WHERE b.is_published = 1';
        $params = [];
        if ($category !== null && trim($category) !== '') {
            $where .= ' AND b.category_label = :cat';
            $params['cat'] = trim($category);
        }

        $stmt = $this->pdo->prepare(
            "SELECT b.*, p.name AS related_product_name, p.slug AS related_product_slug
             FROM blog_posts b
             LEFT JOIN products p ON p.id = b.related_product_id
             {$where}
             ORDER BY b.published_at DESC, b.id DESC
             LIMIT :lim"
        );
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue('lim', max(1, min(50, $limit)), PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findPublishedBySlug(string $slug): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT b.*,
                    p.id AS rp_id, p.name AS rp_name, p.slug AS rp_slug,
                    p.price AS rp_price, p.discount_price AS rp_discount_price, p.image_url AS rp_image_url
             FROM blog_posts b
             LEFT JOIN products p ON p.id = b.related_product_id
             WHERE b.slug = :slug AND b.is_published = 1
             LIMIT 1'
        );
        $stmt->execute(['slug' => $slug]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    public function incrementViews(int $id): void
    {
        $stmt = $this->pdo->prepare('UPDATE blog_posts SET views_count = views_count + 1 WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listAllForAdmin(): array
    {
        $stmt = $this->pdo->query(
            'SELECT b.*, p.name AS related_product_name
             FROM blog_posts b
             LEFT JOIN products p ON p.id = b.related_product_id
             ORDER BY b.created_at DESC, b.id DESC'
        );

        return $stmt->fetchAll();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO blog_posts (title, slug, category_label, excerpt, content, cover_image, author_name, related_product_id, is_published, published_at)
             VALUES (:title, :slug, :category_label, :excerpt, :content, :cover_image, :author_name, :related_product_id, :is_published, NOW())'
        );
        $stmt->execute([
            'title' => trim((string) $data['title']),
            'slug' => trim((string) $data['slug']),
            'category_label' => trim((string) ($data['category_label'] ?? 'Đánh giá')),
            'excerpt' => trim((string) $data['excerpt']),
            'content' => trim((string) $data['content']),
            'cover_image' => trim((string) ($data['cover_image'] ?: '/assets/images/products/bento-workspace.jpg')),
            'author_name' => trim((string) ($data['author_name'] ?: 'Ban biên tập Aura')),
            'related_product_id' => !empty($data['related_product_id']) ? (int) $data['related_product_id'] : null,
            'is_published' => !empty($data['is_published']) ? 1 : 0,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function togglePublish(int $id): void
    {
        $stmt = $this->pdo->prepare('UPDATE blog_posts SET is_published = IF(is_published = 1, 0, 1) WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    public function delete(int $id): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM blog_posts WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }
}
