<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class ProductRepository
{
    public function __construct(
        private readonly PDO $pdo
    ) {}

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getFeaturedNew(int $limit = 8): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT p.*, c.name AS category_name, c.slug AS category_slug
             FROM products p
             INNER JOIN categories c ON c.id = p.category_id
             WHERE p.status = 'active'
             ORDER BY p.created_at DESC, p.id DESC
             LIMIT :limit"
        );
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getDiscounted(int $limit = 4): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT p.*, c.name AS category_name, c.slug AS category_slug
             FROM products p
             INNER JOIN categories c ON c.id = p.category_id
             WHERE p.status = 'active'
               AND p.discount_price IS NOT NULL
               AND p.discount_price < p.price
             ORDER BY ((p.price - p.discount_price) / p.price) DESC
             LIMIT :limit"
        );
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * @param array{
     *   category_id?: ?int,
     *   search?: ?string,
     *   min_price?: ?float,
     *   max_price?: ?float,
     *   sort?: string,
     *   status?: ?string
     * } $filters
     * @return array{items: array<int, array<string, mixed>>, total: int}
     */
    public function paginate(array $filters, int $page, int $perPage): array
    {
        $where = ['1 = 1'];
        $params = [];

        if (!empty($filters['status'])) {
            $where[] = 'p.status = :status';
            $params['status'] = $filters['status'];
        }

        if (!empty($filters['category_id'])) {
            $where[] = 'p.category_id = :category_id';
            $params['category_id'] = (int) $filters['category_id'];
        }

        if (!empty($filters['search'])) {
            $where[] = '(p.name LIKE :search_name OR p.description LIKE :search_desc)';
            $term = '%' . $filters['search'] . '%';
            $params['search_name'] = $term;
            $params['search_desc'] = $term;
        }

        if (isset($filters['min_price']) && $filters['min_price'] !== null) {
            $where[] = 'COALESCE(p.discount_price, p.price) >= :min_price';
            $params['min_price'] = (float) $filters['min_price'];
        }

        if (isset($filters['max_price']) && $filters['max_price'] !== null) {
            $where[] = 'COALESCE(p.discount_price, p.price) <= :max_price';
            $params['max_price'] = (float) $filters['max_price'];
        }

        if (!empty($filters['in_stock'])) {
            $where[] = 'p.stock_quantity > 0';
        }

        if (!empty($filters['on_sale'])) {
            $where[] = 'p.discount_price IS NOT NULL AND p.discount_price < p.price';
        }

        $whereSql = implode(' AND ', $where);

        $orderSql = match ($filters['sort'] ?? 'newest') {
            'price_asc' => 'COALESCE(p.discount_price, p.price) ASC, p.id DESC',
            'price_desc' => 'COALESCE(p.discount_price, p.price) DESC, p.id DESC',
            'discount' => 'CASE WHEN p.discount_price IS NOT NULL AND p.discount_price < p.price THEN (p.price - p.discount_price) / p.price ELSE 0 END DESC, p.id DESC',
            default => 'p.created_at DESC, p.id DESC',
        };

        $countSql = "SELECT COUNT(*) FROM products p WHERE {$whereSql}";
        $countStmt = $this->pdo->prepare($countSql);
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $offset = max(0, ($page - 1) * $perPage);
        $dataSql = "SELECT p.*, c.name AS category_name, c.slug AS category_slug
                    FROM products p
                    INNER JOIN categories c ON c.id = p.category_id
                    WHERE {$whereSql}
                    ORDER BY {$orderSql}
                    LIMIT :limit OFFSET :offset";

        $stmt = $this->pdo->prepare($dataSql);
        foreach ($params as $key => $val) {
            $stmt->bindValue(':' . $key, $val);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items' => $stmt->fetchAll(),
            'total' => $total,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findBySlug(string $slug): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT p.*, c.name AS category_name, c.slug AS category_slug
             FROM products p
             INNER JOIN categories c ON c.id = p.category_id
             WHERE p.slug = :slug
             LIMIT 1'
        );
        $stmt->execute(['slug' => $slug]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT p.*, c.name AS category_name, c.slug AS category_slug
             FROM products p
             INNER JOIN categories c ON c.id = p.category_id
             WHERE p.id = :id
             LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    /**
     * @param array<int, int> $ids
     * @return array<int, array<string, mixed>>
     */
    public function findByIds(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $placeholders = [];
        $params = [];
        foreach (array_values($ids) as $idx => $id) {
            $key = ':id_' . $idx;
            $placeholders[] = $key;
            $params[$key] = (int) $id;
        }

        $inClause = implode(', ', $placeholders);
        $stmt = $this->pdo->prepare(
            "SELECT p.*, c.name AS category_name
             FROM products p
             INNER JOIN categories c ON c.id = p.category_id
             WHERE p.id IN ({$inClause})"
        );
        foreach ($params as $key => $val) {
            $stmt->bindValue($key, $val, PDO::PARAM_INT);
        }
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Lock product row inside an active transaction for safe stock verification & deduction.
     *
     * @return array<string, mixed>|null
     */
    public function findForUpdate(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, name, price, discount_price, stock_quantity, status
             FROM products
             WHERE id = :id
             LIMIT 1
             FOR UPDATE'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    public function decrementStock(int $id, int $quantity): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE products
             SET stock_quantity = stock_quantity - :qty_deduct
             WHERE id = :id AND stock_quantity >= :qty_check'
        );
        $stmt->execute([
            'qty_deduct' => $quantity,
            'qty_check' => $quantity,
            'id' => $id,
        ]);

        return $stmt->rowCount() > 0;
    }

    public function incrementStock(int $id, int $quantity): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE products
             SET stock_quantity = stock_quantity + :qty
             WHERE id = :id'
        );
        $stmt->execute([
            'qty' => $quantity,
            'id' => $id,
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getRelated(int $categoryId, int $excludeProductId, int $limit = 4): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT p.*, c.name AS category_name, c.slug AS category_slug
             FROM products p
             INNER JOIN categories c ON c.id = p.category_id
             WHERE p.category_id = :category_id
               AND p.id <> :exclude_id
               AND p.status = 'active'
             ORDER BY p.created_at DESC
             LIMIT :limit"
        );
        $stmt->bindValue(':category_id', $categoryId, PDO::PARAM_INT);
        $stmt->bindValue(':exclude_id', $excludeProductId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * @param array{
     *   category_id: int,
     *   name: string,
     *   slug: string,
     *   description: string,
     *   price: float,
     *   discount_price: ?float,
     *   stock_quantity: int,
     *   image_url: string,
     *   status: string
     * } $data
     */
    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO products (category_id, name, slug, description, price, discount_price, stock_quantity, image_url, status)
             VALUES (:category_id, :name, :slug, :description, :price, :discount_price, :stock_quantity, :image_url, :status)'
        );
        $stmt->execute($data);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * @param array{
     *   category_id: int,
     *   name: string,
     *   slug: string,
     *   description: string,
     *   price: float,
     *   discount_price: ?float,
     *   stock_quantity: int,
     *   image_url: string,
     *   status: string
     * } $data
     */
    public function update(int $id, array $data): void
    {
        $data['id'] = $id;
        $stmt = $this->pdo->prepare(
            'UPDATE products
             SET category_id = :category_id,
                 name = :name,
                 slug = :slug,
                 description = :description,
                 price = :price,
                 discount_price = :discount_price,
                 stock_quantity = :stock_quantity,
                 image_url = :image_url,
                 status = :status
             WHERE id = :id'
        );
        $stmt->execute($data);
    }

    public function delete(int $id): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM products WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    public function hasOrders(int $id): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM order_items WHERE product_id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        return $stmt->fetchColumn() !== false;
    }

    public function deactivate(int $id): void
    {
        $stmt = $this->pdo->prepare("UPDATE products SET status = 'inactive' WHERE id = :id");
        $stmt->execute(['id' => $id]);
    }

    public function countAll(): int
    {
        $stmt = $this->pdo->query('SELECT COUNT(*) FROM products');
        return $stmt !== false ? (int) $stmt->fetchColumn() : 0;
    }

    public function countLowStock(int $threshold = 10): int
    {
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM products WHERE status = 'active' AND stock_quantity <= :threshold"
        );
        $stmt->execute(['threshold' => $threshold]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function quickSearch(string $query, int $limit = 6): array
    {
        $term = '%' . trim($query) . '%';
        $stmt = $this->pdo->prepare(
            "SELECT p.id, p.name, p.slug, p.price, p.discount_price, p.image_url, p.stock_quantity, c.name AS category_name
             FROM products p
             INNER JOIN categories c ON c.id = p.category_id
             WHERE p.status = 'active'
               AND (p.name LIKE :term_name OR c.name LIKE :term_cat)
             ORDER BY p.created_at DESC
             LIMIT :limit"
        );
        $stmt->bindValue(':term_name', $term);
        $stmt->bindValue(':term_cat', $term);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function updateInlineStockAndPrice(int $id, int $stockQuantity, ?float $discountPrice): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE products SET stock_quantity = :stock, discount_price = :discount_price WHERE id = :id'
        );
        $stmt->execute([
            'stock' => $stockQuantity,
            'discount_price' => $discountPrice,
            'id' => $id,
        ]);
    }

    /**
     * Suggest complementary accessory products for "Frequently Bought Together" combo box.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getComboSuggestions(int $excludeProductId, int $limit = 2): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT p.*, c.name AS category_name, c.slug AS category_slug
             FROM products p
             INNER JOIN categories c ON c.id = p.category_id
             WHERE p.status = 'active'
               AND p.stock_quantity > 0
               AND p.id <> :exclude_id
             ORDER BY CASE WHEN p.category_id IN (4, 5) THEN 0 ELSE 1 END, p.price ASC
             LIMIT :limit"
        );
        $stmt->bindValue(':exclude_id', $excludeProductId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function findAllForAdmin(): array
    {
        $stmt = $this->pdo->query(
            'SELECT id, name, slug, price, discount_price, stock_quantity, status
             FROM products
             ORDER BY name ASC'
        );

        return $stmt->fetchAll();
    }
}
