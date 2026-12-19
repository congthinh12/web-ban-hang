<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class FlashSaleRepository
{
    public function __construct(
        private readonly PDO $pdo
    ) {}

    /**
     * @return array<string, mixed>|null
     */
    public function getActiveCampaign(): ?array
    {
        $stmt = $this->pdo->query(
            'SELECT * FROM flash_sales
             WHERE is_active = 1 AND starts_at <= NOW() AND ends_at > NOW()
             ORDER BY ends_at ASC, id DESC
             LIMIT 1'
        );
        $campaign = $stmt->fetch();
        if (!is_array($campaign)) {
            return null;
        }

        $itemsStmt = $this->pdo->prepare(
            'SELECT fsi.id AS flash_item_id, fsi.sale_price, fsi.stock_limit, fsi.sold_count,
                    p.id, p.name, p.slug, p.price, p.discount_price, p.stock_quantity, p.image_url,
                    c.name AS category_name, c.slug AS category_slug
             FROM flash_sale_items fsi
             INNER JOIN products p ON p.id = fsi.product_id AND p.status = "active"
             INNER JOIN categories c ON c.id = p.category_id
             WHERE fsi.flash_sale_id = :campaign_id
             ORDER BY fsi.id ASC'
        );
        $itemsStmt->execute(['campaign_id' => (int) $campaign['id']]);
        $campaign['items'] = $itemsStmt->fetchAll();

        return $campaign;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listAllForAdmin(): array
    {
        $campaigns = $this->pdo->query('SELECT * FROM flash_sales ORDER BY id DESC')->fetchAll();
        $itemsStmt = $this->pdo->prepare(
            'SELECT fsi.*, p.name AS product_name, p.price AS original_price
             FROM flash_sale_items fsi
             INNER JOIN products p ON p.id = fsi.product_id
             WHERE fsi.flash_sale_id = :id
             ORDER BY fsi.id ASC'
        );

        foreach ($campaigns as &$c) {
            $itemsStmt->execute(['id' => (int) $c['id']]);
            $c['items'] = $itemsStmt->fetchAll();
        }
        unset($c);

        return $campaigns;
    }

    public function createCampaign(string $name, string $startsAt, string $endsAt): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO flash_sales (name, starts_at, ends_at, is_active) VALUES (:name, :starts_at, :ends_at, 1)'
        );
        $stmt->execute([
            'name' => $name,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function addItem(int $flashSaleId, int $productId, float $salePrice, int $stockLimit): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO flash_sale_items (flash_sale_id, product_id, sale_price, stock_limit, sold_count)
             VALUES (:fs_id, :p_id, :price, :limit, 0)
             ON DUPLICATE KEY UPDATE sale_price = VALUES(sale_price), stock_limit = VALUES(stock_limit)'
        );
        $stmt->execute([
            'fs_id' => $flashSaleId,
            'p_id' => $productId,
            'price' => $salePrice,
            'limit' => max(1, $stockLimit),
        ]);
    }

    public function removeItem(int $itemId): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM flash_sale_items WHERE id = :id');
        $stmt->execute(['id' => $itemId]);
    }

    public function toggleCampaign(int $id): void
    {
        $stmt = $this->pdo->prepare('UPDATE flash_sales SET is_active = IF(is_active = 1, 0, 1) WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    public function deleteCampaign(int $id): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM flash_sales WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }
}
