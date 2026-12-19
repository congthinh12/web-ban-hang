<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\DomainException;
use App\Repositories\ProductRepository;
use App\Repositories\WarrantyRepository;
use DateTimeImmutable;

final class WarrantyService
{
    public function __construct(
        private readonly WarrantyRepository $warranties,
        private readonly ProductRepository $products,
        private readonly NotificationService $notifications
    ) {}

    /**
     * @return array<int, array<string, mixed>>
     */
    public function search(string $query): array
    {
        return $this->warranties->search($query);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listAllForAdmin(): array
    {
        return $this->warranties->listAllForAdmin();
    }

    /**
     * @param array<string, mixed> $input
     */
    public function register(array $input, ?int $userId = null): int
    {
        $serial = strtoupper(trim((string) ($input['serial_code'] ?? '')));
        $productId = (int) ($input['product_id'] ?? 0);
        $customerName = trim((string) ($input['customer_name'] ?? ''));
        $customerPhone = trim((string) ($input['customer_phone'] ?? ''));
        $orderIdRaw = trim((string) ($input['order_id'] ?? ''));
        $orderId = $orderIdRaw !== '' && ctype_digit($orderIdRaw) ? (int) $orderIdRaw : null;
        $months = max(3, min(60, (int) ($input['warranty_months'] ?? 24)));

        if (!preg_match('/^[A-Z0-9-]{6,40}$/', $serial)) {
            throw new DomainException('Số Serial phải dài 6–40 ký tự (chỉ gồm chữ in hoa, số và dấu gạch ngang).', 422);
        }
        if ($this->warranties->findBySerial($serial) !== null) {
            throw new DomainException('Số Serial này đã được kích hoạt bảo hành trước đó.', 422);
        }
        $product = $this->products->findById($productId);
        if ($product === null) {
            throw new DomainException('Vui lòng chọn sản phẩm hợp lệ.', 422);
        }
        if (mb_strlen($customerName) < 2) {
            throw new DomainException('Vui lòng nhập họ tên khách hàng.', 422);
        }
        if (!preg_match('/^[0-9+\s.-]{8,20}$/', $customerPhone)) {
            throw new DomainException('Số điện thoại không hợp lệ.', 422);
        }

        $now = new DateTimeImmutable('today');
        $expires = $now->modify("+{$months} months");

        $id = $this->warranties->create([
            'serial_code' => $serial,
            'order_id' => $orderId,
            'product_id' => $productId,
            'user_id' => $userId,
            'customer_name' => $customerName,
            'customer_phone' => $customerPhone,
            'warranty_months' => $months,
            'activated_at' => $now->format('Y-m-d'),
            'expires_at' => $expires->format('Y-m-d'),
            'status' => 'active',
        ]);

        if ($userId !== null) {
            $this->notifications->notify(
                $userId,
                'Kích hoạt bảo hành thành công',
                "Sản phẩm {$product['name']} (Serial: {$serial}) đã được kích hoạt bảo hành {$months} tháng đến {$expires->format('d/m/Y')}.",
                '/warranty?q=' . urlencode($serial),
                'warranty'
            );
        }

        return $id;
    }

    public function submitClaim(string $serialCode, string $phone, string $note): void
    {
        $warranty = $this->warranties->findBySerial($serialCode);
        if ($warranty === null) {
            throw new DomainException('Không tìm thấy số Serial trong hệ thống bảo hành.', 404);
        }
        if (trim((string) $warranty['customer_phone']) !== trim($phone)) {
            throw new DomainException('Số điện thoại không khớp với thông tin đăng ký bảo hành.', 422);
        }
        $cleanNote = trim($note);
        if (mb_strlen($cleanNote) < 6) {
            throw new DomainException('Vui lòng mô tả tình trạng lỗi tối thiểu 6 ký tự.', 422);
        }
        if ((string) $warranty['expires_at'] < date('Y-m-d')) {
            throw new DomainException('Thiết bị này đã hết thời hạn bảo hành.', 422);
        }

        $this->warranties->updateStatus((int) $warranty['id'], 'claim_pending', $cleanNote);

        if (!empty($warranty['user_id'])) {
            $this->notifications->notify(
                (int) $warranty['user_id'],
                'Đã tiếp nhận yêu cầu bảo hành',
                "Yêu cầu bảo hành cho Serial {$warranty['serial_code']} đang được kỹ thuật viên Aura Care kiểm tra.",
                '/warranty?q=' . urlencode((string) $warranty['serial_code']),
                'warranty'
            );
        }
    }

    public function updateStatusByAdmin(int $id, string $status, ?string $note): void
    {
        if (!in_array($status, ['active', 'claim_pending', 'repaired', 'expired'], true)) {
            throw new DomainException('Trạng thái bảo hành không hợp lệ.', 422);
        }
        $warranty = $this->warranties->findById($id);
        if ($warranty === null) {
            throw new DomainException('Không tìm thấy hồ sơ bảo hành.', 404);
        }

        $cleanNote = $note !== null && trim($note) !== '' ? trim($note) : ($warranty['claim_note'] ?? null);
        $this->warranties->updateStatus($id, $status, is_string($cleanNote) ? $cleanNote : null);

        if (!empty($warranty['user_id'])) {
            $labelMap = [
                'active' => 'Đang hiệu lực',
                'claim_pending' => 'Đang kiểm tra bảo hành',
                'repaired' => 'Đã hoàn tất sửa chữa / đổi mới',
                'expired' => 'Đã hết hạn',
            ];
            $this->notifications->notify(
                (int) $warranty['user_id'],
                'Cập nhật hồ sơ bảo hành',
                "Serial {$warranty['serial_code']} ({$warranty['product_name']}) vừa chuyển trạng thái: " . ($labelMap[$status] ?? $status) . '.',
                '/warranty?q=' . urlencode((string) $warranty['serial_code']),
                'warranty'
            );
        }
    }

    public function delete(int $id): void
    {
        $this->warranties->delete($id);
    }
}
