<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\DomainException;
use App\Repositories\OrderRepository;
use App\Repositories\ProductRepository;
use App\Repositories\ProductVariantRepository;
use App\Repositories\UserRepository;
use Throwable;

final class OrderService
{
    public const POINT_VALUE_VND = 1000.0;

    public function __construct(
        private readonly OrderRepository $orders,
        private readonly ProductRepository $products,
        private readonly ProductVariantRepository $variants,
        private readonly UserRepository $users,
        private readonly CartService $cart,
        private readonly CouponService $coupons,
        private readonly ShippingService $shipping,
        private readonly ?NotificationService $notifications = null
    ) {}

    /**
     * Atomic checkout transaction with product + variant row locking,
     * server-side shipping calculation, coupon validation, and loyalty points redemption.
     *
     * @param array<string, mixed> $input
     */
    public function placeOrder(array $input, ?int $userId): int
    {
        $customerName = trim((string) ($input['customer_name'] ?? ''));
        $customerPhone = trim((string) ($input['customer_phone'] ?? ''));
        $shippingAddress = trim((string) ($input['shipping_address'] ?? ''));
        $shippingRegion = $this->shipping->normalizeRegion((string) ($input['shipping_region'] ?? 'inner_city'));
        $paymentMethod = (string) ($input['payment_method'] ?? 'cod');
        $submittedCoupon = trim((string) ($input['coupon_code'] ?? ($this->coupons->getAppliedCode() ?? '')));
        $usePoints = !empty($input['use_loyalty_points']);

        $errors = [];
        if ($customerName === '' || mb_strlen($customerName) < 2) {
            $errors['customer_name'] = 'Vui lòng nhập tên người nhận.';
        }
        if (!preg_match('/^[0-9+\s.-]{8,20}$/', $customerPhone)) {
            $errors['customer_phone'] = 'Số điện thoại không hợp lệ.';
        }
        if ($shippingAddress === '' || mb_strlen($shippingAddress) < 5) {
            $errors['shipping_address'] = 'Vui lòng nhập địa chỉ giao hàng chi tiết.';
        }
        if (!in_array($paymentMethod, ['cod', 'bank_transfer', 'e_wallet'], true)) {
            $errors['payment_method'] = 'Phương thức thanh toán không hợp lệ.';
        }

        if ($errors !== []) {
            throw new DomainException('Vui lòng kiểm tra lại thông tin giao hàng.', 422, $errors);
        }

        $cartSummary = $this->cart->getSummary();
        if ($cartSummary['items'] === []) {
            throw new DomainException('Giỏ hàng của bạn đang trống.', 422);
        }

        $this->orders->beginTransaction();

        try {
            $subtotalAmount = 0.0;
            $verifiedItems = [];

            foreach ($cartSummary['items'] as $item) {
                $productId = (int) $item['product_id'];
                $variantId = isset($item['variant_id']) && $item['variant_id'] !== null ? (int) $item['variant_id'] : null;
                $quantity = (int) $item['quantity'];

                $lockedProduct = $this->products->findForUpdate($productId);
                if ($lockedProduct === null || ($lockedProduct['status'] ?? '') !== 'active') {
                    throw new DomainException("Sản phẩm \"{$item['name']}\" không còn khả dụng.", 409);
                }

                $availableStock = (int) $lockedProduct['stock_quantity'];
                $priceDelta = 0.0;
                $variantLabel = null;

                if ($variantId !== null && $variantId > 0) {
                    $lockedVariant = $this->variants->findForUpdate($variantId);
                    if ($lockedVariant === null || (int) $lockedVariant['product_id'] !== $productId) {
                        throw new DomainException("Phiên bản của \"{$item['name']}\" không hợp lệ.", 409);
                    }
                    $availableStock = min($availableStock, (int) $lockedVariant['stock_quantity']);
                    $priceDelta = (float) $lockedVariant['price_delta'];
                    $variantLabel = trim((string) $lockedVariant['color_name'] . ' • ' . (string) $lockedVariant['option_label']);

                    if ($availableStock < $quantity || !$this->variants->decrementStock($variantId, $quantity)) {
                        throw new DomainException(
                            "Phiên bản \"{$variantLabel}\" chỉ còn {$availableStock} sản phẩm trong kho.",
                            409
                        );
                    }
                }

                if ($availableStock < $quantity || !$this->products->decrementStock($productId, $quantity)) {
                    throw new DomainException(
                        "Sản phẩm \"{$lockedProduct['name']}\" chỉ còn {$availableStock} sản phẩm trong kho.",
                        409
                    );
                }

                $baseUnit = $lockedProduct['discount_price'] !== null
                    ? (float) $lockedProduct['discount_price']
                    : (float) $lockedProduct['price'];
                $unitPrice = max(0.0, $baseUnit + $priceDelta);

                $subtotalAmount += $unitPrice * $quantity;
                $verifiedItems[] = [
                    'product_id' => $productId,
                    'variant_id' => $variantId,
                    'variant_label' => $variantLabel,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                ];
            }

            $couponCode = null;
            $discountAmount = 0.0;
            if ($submittedCoupon !== '') {
                $couponResult = $this->coupons->validateAndCalculate($submittedCoupon, $subtotalAmount, true);
                $couponCode = $couponResult['code'];
                $discountAmount = $couponResult['discount_amount'];
                $this->coupons->markUsed($couponResult['id']);
            }

            $pointsUsed = 0;
            $pointsDiscount = 0.0;
            if ($usePoints && $userId !== null) {
                $availablePoints = $this->users->getLoyaltyPoints($userId);
                $maxRedeemableVnd = floor($subtotalAmount * 0.20);
                $maxPointsByCap = (int) floor($maxRedeemableVnd / self::POINT_VALUE_VND);
                $pointsUsed = min($availablePoints, $maxPointsByCap);
                if ($pointsUsed > 0) {
                    $pointsDiscount = $pointsUsed * self::POINT_VALUE_VND;
                    $this->users->adjustLoyaltyPoints($userId, -$pointsUsed);
                }
            }

            $shippingQuote = $this->shipping->calculate($shippingRegion, $subtotalAmount);
            $shippingFee = $shippingQuote['fee'];
            $totalAmount = max(0.0, $subtotalAmount - $discountAmount - $pointsDiscount + $shippingFee);

            $orderId = $this->orders->createOrder([
                'user_id' => $userId,
                'customer_name' => $customerName,
                'customer_phone' => $customerPhone,
                'shipping_address' => $shippingAddress,
                'subtotal_amount' => $subtotalAmount,
                'shipping_region' => $shippingRegion,
                'shipping_fee' => $shippingFee,
                'coupon_code' => $couponCode,
                'discount_amount' => $discountAmount,
                'points_used' => $pointsUsed,
                'points_discount' => $pointsDiscount,
                'points_earned' => 0,
                'total_amount' => $totalAmount,
                'payment_method' => $paymentMethod,
                'status' => 'pending',
            ]);

            foreach ($verifiedItems as $verifiedItem) {
                $this->orders->addOrderItem(
                    $orderId,
                    $verifiedItem['product_id'],
                    $verifiedItem['quantity'],
                    $verifiedItem['unit_price'],
                    $verifiedItem['variant_id'],
                    $verifiedItem['variant_label']
                );
            }

            $this->orders->commit();
        } catch (Throwable $e) {
            $this->orders->rollBack();
            throw $e;
        }

        $this->cart->clear();
        $this->coupons->removeFromSession();

        if ($this->notifications !== null && $userId !== null) {
            $this->notifications->notify(
                $userId,
                "Đặt hàng thành công #{$orderId}",
                'Đơn hàng của bạn đã được tiếp nhận và đang chờ xác nhận. Tổng thanh toán: ' . format_vnd($totalAmount) . '.',
                "/account/orders/{$orderId}",
                'order'
            );
        }

        return $orderId;
    }

    /**
     * Customer self-cancellation for pending orders with atomic stock & points restoration.
     */
    public function cancelByCustomer(int $orderId, int $userId): void
    {
        $order = $this->orders->findById($orderId);
        if ($order === null || (int) ($order['user_id'] ?? 0) !== $userId) {
            throw new DomainException('Không tìm thấy đơn hàng.', 404);
        }

        if ((string) $order['status'] !== 'pending') {
            throw new DomainException('Chỉ có thể hủy đơn hàng khi đang ở trạng thái Chờ xác nhận.', 422);
        }

        $this->cancelOrderAtomically($order);
    }

    /**
     * @return array{order: array<string, mixed>, items: array<int, array<string, mixed>>, vietqr: ?array<string, string>}
     */
    public function trackOrder(int $orderId, string $phone): array
    {
        if ($orderId <= 0) {
            throw new DomainException('Vui lòng nhập mã đơn hàng hợp lệ.', 422);
        }

        $cleanInputPhone = preg_replace('/\D+/', '', $phone) ?? '';
        if (strlen($cleanInputPhone) < 8) {
            throw new DomainException('Vui lòng nhập số điện thoại đã dùng khi đặt hàng.', 422);
        }

        $order = $this->orders->findById($orderId);
        if ($order === null) {
            throw new DomainException("Không tìm thấy đơn hàng #{$orderId}.", 404);
        }

        $cleanOrderPhone = preg_replace('/\D+/', '', (string) $order['customer_phone']) ?? '';
        if ($cleanInputPhone !== $cleanOrderPhone) {
            throw new DomainException('Mã đơn hàng và số điện thoại không khớp.', 404);
        }

        return [
            'order' => $order,
            'items' => $this->orders->getItems($orderId),
            'vietqr' => $order['payment_method'] === 'bank_transfer'
                ? $this->buildVietQrInfo($order)
                : null,
        ];
    }

    /**
     * @return array{order: array<string, mixed>, items: array<int, array<string, mixed>>, vietqr: ?array<string, string>}|null
     */
    public function getOrderForSuccessPage(int $orderId): ?array
    {
        if ($orderId <= 0) {
            return null;
        }
        $order = $this->orders->findById($orderId);
        if ($order === null) {
            return null;
        }

        return [
            'order' => $order,
            'items' => $this->orders->getItems($orderId),
            'vietqr' => $order['payment_method'] === 'bank_transfer'
                ? $this->buildVietQrInfo($order)
                : null,
        ];
    }

    /**
     * @param array<string, mixed> $order
     * @return array<string, string>
     */
    public function buildVietQrInfo(array $order): array
    {
        $bankId = 'VCB';
        $bankName = 'Vietcombank (VCB)';
        $accountNo = '1029384756';
        $accountName = 'AURA STORE VIETNAM';
        $amount = (int) round((float) $order['total_amount']);
        $addInfo = 'AURASTORE DH' . (int) $order['id'];

        $qrUrl = sprintf(
            'https://img.vietqr.io/image/%s-%s-compact2.png?amount=%d&addInfo=%s&accountName=%s',
            rawurlencode($bankId),
            rawurlencode($accountNo),
            $amount,
            rawurlencode($addInfo),
            rawurlencode($accountName)
        );

        return [
            'bank_id' => $bankId,
            'bank_name' => $bankName,
            'account_no' => $accountNo,
            'account_name' => $accountName,
            'amount' => (string) $amount,
            'transfer_content' => $addInfo,
            'qr_url' => $qrUrl,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getUserOrders(int $userId): array
    {
        return $this->orders->findByUserId($userId);
    }

    /**
     * @return array{order: array<string, mixed>, items: array<int, array<string, mixed>>, vietqr: ?array<string, string>}
     */
    public function getUserOrderDetail(int $orderId, int $userId): array
    {
        $order = $this->orders->findById($orderId);
        if ($order === null || (int) ($order['user_id'] ?? 0) !== $userId) {
            throw new DomainException('Không tìm thấy đơn hàng.', 404);
        }

        return [
            'order' => $order,
            'items' => $this->orders->getItems($orderId),
            'vietqr' => $order['payment_method'] === 'bank_transfer'
                ? $this->buildVietQrInfo($order)
                : null,
        ];
    }

    /**
     * @return array{items: array<int, array<string, mixed>>, total: int, page: int, total_pages: int}
     */
    public function listAllForAdmin(?string $status, int $page = 1, int $perPage = 12): array
    {
        $allowedStatuses = ['pending', 'confirmed', 'shipping', 'completed', 'cancelled'];
        $cleanStatus = ($status !== null && in_array($status, $allowedStatuses, true)) ? $status : null;

        $result = $this->orders->paginateAll($cleanStatus, max(1, $page), $perPage);
        return [
            'items' => $result['items'],
            'total' => $result['total'],
            'page' => max(1, $page),
            'total_pages' => max(1, (int) ceil($result['total'] / $perPage)),
        ];
    }

    /**
     * @return array{order: array<string, mixed>, items: array<int, array<string, mixed>>}
     */
    public function getOrderDetailForAdmin(int $orderId): array
    {
        $order = $this->orders->findById($orderId);
        if ($order === null) {
            throw new DomainException('Đơn hàng không tồn tại.', 404);
        }

        return [
            'order' => $order,
            'items' => $this->orders->getItems($orderId),
        ];
    }

    public function updateStatus(int $orderId, string $newStatus): void
    {
        $allowedStatuses = ['pending', 'confirmed', 'shipping', 'completed', 'cancelled'];
        if (!in_array($newStatus, $allowedStatuses, true)) {
            throw new DomainException('Trạng thái đơn hàng không hợp lệ.', 422);
        }

        $order = $this->orders->findById($orderId);
        if ($order === null) {
            throw new DomainException('Đơn hàng không tồn tại.', 404);
        }

        $currentStatus = (string) $order['status'];
        if ($currentStatus === $newStatus) {
            return;
        }
        if ($currentStatus === 'cancelled') {
            throw new DomainException('Không thể thay đổi trạng thái của đơn hàng đã hủy.', 422);
        }

        if ($newStatus === 'cancelled') {
            $this->cancelOrderAtomically($order);
            return;
        }

        $this->orders->beginTransaction();
        try {
            $this->orders->updateStatus($orderId, $newStatus);

            // Award loyalty points once when order completes (1 point per 100.000₫)
            if ($newStatus === 'completed' && !empty($order['user_id']) && (int) ($order['points_earned'] ?? 0) === 0) {
                $earned = (int) floor((float) $order['total_amount'] / 100000.0);
                if ($earned > 0) {
                    $this->users->adjustLoyaltyPoints((int) $order['user_id'], $earned);
                    $this->orders->setPointsEarned($orderId, $earned);
                }
            }

            $this->orders->commit();
        } catch (Throwable $e) {
            $this->orders->rollBack();
            throw $e;
        }

        if ($this->notifications !== null && !empty($order['user_id'])) {
            $statusLabels = [
                'pending' => 'Chờ xác nhận',
                'processing' => 'Đang chuẩn bị hàng',
                'shipped' => 'Đang giao hàng',
                'completed' => 'Đã giao thành công',
            ];
            $label = $statusLabels[$newStatus] ?? $newStatus;
            $this->notifications->notify(
                (int) $order['user_id'],
                "Cập nhật đơn hàng #{$orderId}",
                "Đơn hàng #{$orderId} vừa chuyển sang trạng thái: {$label}.",
                "/account/orders/{$orderId}",
                'order'
            );
        }
    }

    /**
     * @param array<string, mixed> $order
     */
    private function cancelOrderAtomically(array $order): void
    {
        $orderId = (int) $order['id'];
        $this->orders->beginTransaction();
        try {
            $items = $this->orders->getItems($orderId);
            foreach ($items as $item) {
                $this->products->incrementStock((int) $item['product_id'], (int) $item['quantity']);
                if (!empty($item['variant_id'])) {
                    $this->variants->incrementStock((int) $item['variant_id'], (int) $item['quantity']);
                }
            }

            if (!empty($order['user_id']) && (int) ($order['points_used'] ?? 0) > 0) {
                $this->users->adjustLoyaltyPoints((int) $order['user_id'], (int) $order['points_used']);
            }

            $this->orders->updateStatus($orderId, 'cancelled');
            $this->orders->commit();
        } catch (Throwable $e) {
            $this->orders->rollBack();
            throw $e;
        }

        if ($this->notifications !== null && !empty($order['user_id'])) {
            $this->notifications->notify(
                (int) $order['user_id'],
                "Đơn hàng #{$orderId} đã hủy",
                "Đơn hàng #{$orderId} đã được hủy và hoàn lại tồn kho / điểm thưởng (nếu có).",
                "/account/orders/{$orderId}",
                'order'
            );
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function getAdminDashboardStats(): array
    {
        $orderStats = $this->orders->getDashboardStats();
        return [
            'total_revenue' => $orderStats['total_revenue'],
            'total_orders' => $orderStats['total_orders'],
            'pending_orders' => $orderStats['pending_orders'],
            'total_products' => $this->products->countAll(),
            'total_customers' => $this->users->countCustomers(),
            'low_stock_products' => $this->products->countLowStock(10),
            'revenue_7d' => $this->orders->getRevenueByLastDays(7),
            'revenue_6m' => $this->orders->getRevenueByLastMonths(6),
            'top_products' => $this->orders->getTopSellingProducts(5),
            'recent_orders' => $this->orders->getRecentOrders(6),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getOrdersForCsvExport(?string $status): array
    {
        $allowedStatuses = ['pending', 'confirmed', 'shipping', 'completed', 'cancelled'];
        $cleanStatus = ($status !== null && in_array($status, $allowedStatuses, true)) ? $status : null;

        return $this->orders->getAllForExport($cleanStatus);
    }
}
