<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class OrderRepository
{
    public function __construct(
        private readonly PDO $pdo
    ) {}

    public function beginTransaction(): void
    {
        if (!$this->pdo->inTransaction()) {
            $this->pdo->beginTransaction();
        }
    }

    public function commit(): void
    {
        if ($this->pdo->inTransaction()) {
            $this->pdo->commit();
        }
    }

    public function rollBack(): void
    {
        if ($this->pdo->inTransaction()) {
            $this->pdo->rollBack();
        }
    }

    /**
     * @param array{
     *   user_id: ?int,
     *   customer_name: string,
     *   customer_phone: string,
     *   shipping_address: string,
     *   subtotal_amount: float,
     *   shipping_region: string,
     *   shipping_fee: float,
     *   coupon_code: ?string,
     *   discount_amount: float,
     *   points_used: int,
     *   points_discount: float,
     *   points_earned: int,
     *   total_amount: float,
     *   payment_method: string,
     *   status: string
     * } $data
     */
    public function createOrder(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO orders (
                user_id, customer_name, customer_phone, shipping_address,
                subtotal_amount, shipping_region, shipping_fee, coupon_code, discount_amount,
                points_used, points_discount, points_earned,
                total_amount, payment_method, status
             )
             VALUES (
                :user_id, :customer_name, :customer_phone, :shipping_address,
                :subtotal_amount, :shipping_region, :shipping_fee, :coupon_code, :discount_amount,
                :points_used, :points_discount, :points_earned,
                :total_amount, :payment_method, :status
             )'
        );
        $stmt->execute($data);

        return (int) $this->pdo->lastInsertId();
    }

    public function addOrderItem(
        int $orderId,
        int $productId,
        int $quantity,
        float $unitPrice,
        ?int $variantId = null,
        ?string $variantLabel = null
    ): void {
        $stmt = $this->pdo->prepare(
            'INSERT INTO order_items (order_id, product_id, variant_id, variant_label, quantity, unit_price)
             VALUES (:order_id, :product_id, :variant_id, :variant_label, :quantity, :unit_price)'
        );
        $stmt->execute([
            'order_id' => $orderId,
            'product_id' => $productId,
            'variant_id' => $variantId,
            'variant_label' => $variantLabel,
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
        ]);
    }

    public function setPointsEarned(int $orderId, int $points): void
    {
        $stmt = $this->pdo->prepare('UPDATE orders SET points_earned = :points WHERE id = :id');
        $stmt->execute(['points' => $points, 'id' => $orderId]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function findByUserId(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT o.*, COUNT(oi.id) AS item_count
             FROM orders o
             LEFT JOIN order_items oi ON oi.order_id = o.id
             WHERE o.user_id = :user_id
             GROUP BY o.id
             ORDER BY o.created_at DESC, o.id DESC'
        );
        $stmt->execute(['user_id' => $userId]);

        return $stmt->fetchAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT o.*, u.email AS user_email
             FROM orders o
             LEFT JOIN users u ON u.id = o.user_id
             WHERE o.id = :id
             LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getItems(int $orderId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT oi.*, p.name AS product_name, p.slug AS product_slug, p.image_url AS product_image
             FROM order_items oi
             INNER JOIN products p ON p.id = oi.product_id
             WHERE oi.order_id = :order_id
             ORDER BY oi.id ASC'
        );
        $stmt->execute(['order_id' => $orderId]);

        return $stmt->fetchAll();
    }

    /**
     * @return array{items: array<int, array<string, mixed>>, total: int}
     */
    public function paginateAll(?string $status, int $page, int $perPage): array
    {
        $where = '1 = 1';
        $params = [];
        if ($status !== null && $status !== '') {
            $where = 'o.status = :status';
            $params['status'] = $status;
        }

        $countStmt = $this->pdo->prepare("SELECT COUNT(*) FROM orders o WHERE {$where}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $offset = max(0, ($page - 1) * $perPage);
        $stmt = $this->pdo->prepare(
            "SELECT o.*, COUNT(oi.id) AS item_count
             FROM orders o
             LEFT JOIN order_items oi ON oi.order_id = o.id
             WHERE {$where}
             GROUP BY o.id
             ORDER BY o.created_at DESC, o.id DESC
             LIMIT :limit OFFSET :offset"
        );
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
     * @return array<int, array<string, mixed>>
     */
    public function getAllForExport(?string $status): array
    {
        $where = '1 = 1';
        $params = [];
        if ($status !== null && $status !== '') {
            $where = 'o.status = :status';
            $params['status'] = $status;
        }

        $stmt = $this->pdo->prepare(
            "SELECT o.id, o.customer_name, o.customer_phone, o.shipping_address,
                    o.subtotal_amount, o.shipping_region, o.shipping_fee,
                    o.coupon_code, o.discount_amount, o.total_amount,
                    o.payment_method, o.status, o.created_at,
                    COUNT(oi.id) AS item_count
             FROM orders o
             LEFT JOIN order_items oi ON oi.order_id = o.id
             WHERE {$where}
             GROUP BY o.id
             ORDER BY o.created_at DESC, o.id DESC"
        );
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public function updateStatus(int $id, string $status): void
    {
        $stmt = $this->pdo->prepare('UPDATE orders SET status = :status WHERE id = :id');
        $stmt->execute([
            'status' => $status,
            'id' => $id,
        ]);
    }

    /**
     * @return array{total_revenue: float, total_orders: int, pending_orders: int}
     */
    public function getDashboardStats(): array
    {
        $stmt = $this->pdo->query(
            "SELECT
                COALESCE(SUM(CASE WHEN status <> 'cancelled' THEN total_amount ELSE 0 END), 0) AS total_revenue,
                COUNT(*) AS total_orders,
                COALESCE(SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END), 0) AS pending_orders
             FROM orders"
        );
        $row = $stmt !== false ? $stmt->fetch() : false;

        return [
            'total_revenue' => is_array($row) ? (float) $row['total_revenue'] : 0.0,
            'total_orders' => is_array($row) ? (int) $row['total_orders'] : 0,
            'pending_orders' => is_array($row) ? (int) $row['pending_orders'] : 0,
        ];
    }

    /**
     * @return array<int, array{day: string, revenue: float, orders: int}>
     */
    public function getRevenueByLastDays(int $days = 7): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT DATE(created_at) AS order_day,
                    COALESCE(SUM(total_amount), 0) AS revenue,
                    COUNT(*) AS order_count
             FROM orders
             WHERE status <> 'cancelled'
               AND created_at >= DATE_SUB(CURDATE(), INTERVAL :days DAY)
             GROUP BY DATE(created_at)
             ORDER BY order_day ASC"
        );
        $stmt->bindValue(':days', max(1, $days - 1), PDO::PARAM_INT);
        $stmt->execute();

        $byDate = [];
        foreach ($stmt->fetchAll() as $row) {
            $byDate[(string) $row['order_day']] = [
                'revenue' => (float) $row['revenue'],
                'orders' => (int) $row['order_count'],
            ];
        }

        $series = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $ts = strtotime("-{$i} days");
            $dateKey = date('Y-m-d', $ts);
            $series[] = [
                'label' => date('d/m', $ts),
                'date' => $dateKey,
                'revenue' => $byDate[$dateKey]['revenue'] ?? 0.0,
                'orders' => $byDate[$dateKey]['orders'] ?? 0,
            ];
        }

        return $series;
    }

    /**
     * @return array<int, array{label: string, month: string, revenue: float, orders: int}>
     */
    public function getRevenueByLastMonths(int $months = 6): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT DATE_FORMAT(created_at, '%Y-%m') AS order_month,
                    COALESCE(SUM(total_amount), 0) AS revenue,
                    COUNT(*) AS order_count
             FROM orders
             WHERE status <> 'cancelled'
               AND created_at >= DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL :months MONTH), '%Y-%m-01')
             GROUP BY DATE_FORMAT(created_at, '%Y-%m')
             ORDER BY order_month ASC"
        );
        $stmt->bindValue(':months', max(1, $months - 1), PDO::PARAM_INT);
        $stmt->execute();

        $byMonth = [];
        foreach ($stmt->fetchAll() as $row) {
            $byMonth[(string) $row['order_month']] = [
                'revenue' => (float) $row['revenue'],
                'orders' => (int) $row['order_count'],
            ];
        }

        $series = [];
        for ($i = $months - 1; $i >= 0; $i--) {
            $ts = strtotime("first day of -{$i} months");
            $monthKey = date('Y-m', $ts);
            $series[] = [
                'label' => 'T' . date('m/y', $ts),
                'month' => $monthKey,
                'revenue' => $byMonth[$monthKey]['revenue'] ?? 0.0,
                'orders' => $byMonth[$monthKey]['orders'] ?? 0,
            ];
        }

        return $series;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getTopSellingProducts(int $limit = 5): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT p.id, p.name, p.slug, p.image_url, p.stock_quantity,
                    SUM(oi.quantity) AS total_sold,
                    SUM(oi.quantity * oi.unit_price) AS total_revenue
             FROM order_items oi
             INNER JOIN orders o ON o.id = oi.order_id AND o.status <> 'cancelled'
             INNER JOIN products p ON p.id = oi.product_id
             GROUP BY p.id, p.name, p.slug, p.image_url, p.stock_quantity
             ORDER BY total_sold DESC, total_revenue DESC
             LIMIT :limit"
        );
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getRecentOrders(int $limit = 6): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, customer_name, customer_phone, total_amount, status, payment_method, created_at
             FROM orders
             ORDER BY created_at DESC, id DESC
             LIMIT :limit'
        );
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }
}
