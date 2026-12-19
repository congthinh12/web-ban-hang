<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\DomainException;
use App\Core\Session;
use App\Repositories\CouponRepository;

final class CouponService
{
    private const SESSION_KEY = 'applied_coupon_code';

    public function __construct(
        private readonly CouponRepository $coupons
    ) {}

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getActiveCoupons(): array
    {
        return $this->coupons->getActiveCoupons();
    }

    /**
     * Validate coupon against order subtotal and compute discount amount.
     *
     * @return array{id: int, code: string, description: string, discount_amount: float}
     */
    public function validateAndCalculate(string $code, float $subtotal, bool $forUpdate = false): array
    {
        $cleanCode = strtoupper(trim($code));
        if ($cleanCode === '') {
            throw new DomainException('Vui lòng nhập mã giảm giá.', 422);
        }

        $coupon = $forUpdate
            ? $this->coupons->findByCodeForUpdate($cleanCode)
            : $this->coupons->findByCode($cleanCode);

        if ($coupon === null || (int) $coupon['is_active'] !== 1) {
            throw new DomainException('Mã giảm giá không tồn tại hoặc đã ngừng áp dụng.', 422);
        }

        if ($coupon['expires_at'] !== null && strtotime((string) $coupon['expires_at']) < time()) {
            throw new DomainException('Mã giảm giá này đã hết hạn sử dụng.', 422);
        }

        if ($coupon['usage_limit'] !== null && (int) $coupon['used_count'] >= (int) $coupon['usage_limit']) {
            throw new DomainException('Mã giảm giá đã hết lượt sử dụng.', 422);
        }

        $minOrder = (float) $coupon['min_order_amount'];
        if ($subtotal < $minOrder) {
            throw new DomainException(
                'Đơn hàng cần tối thiểu ' . format_vnd($minOrder) . ' để áp dụng mã ' . $cleanCode . '.',
                422
            );
        }

        if ($coupon['type'] === 'percent') {
            $discount = round($subtotal * ((float) $coupon['value'] / 100.0));
            if ($coupon['max_discount_amount'] !== null) {
                $discount = min($discount, (float) $coupon['max_discount_amount']);
            }
        } else {
            $discount = (float) $coupon['value'];
        }

        $discount = max(0.0, min($discount, $subtotal));

        return [
            'id' => (int) $coupon['id'],
            'code' => (string) $coupon['code'],
            'description' => (string) ($coupon['description'] ?? ''),
            'discount_amount' => $discount,
        ];
    }

    /**
     * @return array{id: int, code: string, description: string, discount_amount: float}
     */
    public function applyToSession(string $code, float $subtotal): array
    {
        $result = $this->validateAndCalculate($code, $subtotal);
        Session::set(self::SESSION_KEY, $result['code']);
        return $result;
    }

    public function removeFromSession(): void
    {
        Session::remove(self::SESSION_KEY);
    }

    public function getAppliedCode(): ?string
    {
        $code = Session::get(self::SESSION_KEY);
        return is_string($code) && $code !== '' ? $code : null;
    }

    /**
     * Safely compute current session coupon discount (auto-clears if cart no longer qualifies).
     *
     * @return array{code: ?string, description: string, discount_amount: float}
     */
    public function evaluateSessionCoupon(float $subtotal): array
    {
        $code = $this->getAppliedCode();
        if ($code === null || $subtotal <= 0.0) {
            return ['code' => null, 'description' => '', 'discount_amount' => 0.0];
        }

        try {
            $calc = $this->validateAndCalculate($code, $subtotal);
            return [
                'code' => $calc['code'],
                'description' => $calc['description'],
                'discount_amount' => $calc['discount_amount'],
            ];
        } catch (DomainException) {
            return ['code' => null, 'description' => '', 'discount_amount' => 0.0];
        }
    }

    public function markUsed(int $couponId): void
    {
        $this->coupons->incrementUsage($couponId);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listAllForAdmin(): array
    {
        return $this->coupons->all();
    }

    /**
     * @param array<string, mixed> $input
     */
    public function create(array $input): int
    {
        $code = strtoupper(trim((string) ($input['code'] ?? '')));
        $description = trim((string) ($input['description'] ?? ''));
        $type = in_array(($input['type'] ?? 'percent'), ['percent', 'fixed'], true) ? (string) $input['type'] : 'percent';
        $value = (float) ($input['value'] ?? 0);
        $minOrder = max(0.0, (float) ($input['min_order_amount'] ?? 0));
        $maxDiscountRaw = trim((string) ($input['max_discount_amount'] ?? ''));
        $maxDiscount = $maxDiscountRaw !== '' ? (float) $maxDiscountRaw : null;
        $usageLimitRaw = trim((string) ($input['usage_limit'] ?? ''));
        $usageLimit = $usageLimitRaw !== '' ? max(1, (int) $usageLimitRaw) : null;
        $expiresRaw = trim((string) ($input['expires_at'] ?? ''));
        $expiresAt = $expiresRaw !== '' ? date('Y-m-d 23:59:59', strtotime($expiresRaw)) : null;

        if ($code === '' || !preg_match('/^[A-Z0-9_-]{3,30}$/', $code)) {
            throw new DomainException('Mã giảm giá gồm 3–30 ký tự chữ in hoa/số (VD: SALE20).', 422);
        }
        if ($this->coupons->findByCode($code) !== null) {
            throw new DomainException("Mã {$code} đã tồn tại.", 422);
        }
        if ($value <= 0 || ($type === 'percent' && $value > 90)) {
            throw new DomainException('Giá trị giảm không hợp lệ (tối đa 90% cho giảm theo phần trăm).', 422);
        }

        return $this->coupons->create([
            'code' => $code,
            'description' => $description,
            'type' => $type,
            'value' => $value,
            'min_order_amount' => $minOrder,
            'max_discount_amount' => $maxDiscount,
            'usage_limit' => $usageLimit,
            'expires_at' => $expiresAt,
            'is_active' => 1,
        ]);
    }

    public function toggleActive(int $id): void
    {
        if ($this->coupons->findById($id) === null) {
            throw new DomainException('Mã giảm giá không tồn tại.', 404);
        }
        $this->coupons->toggleActive($id);
    }

    public function delete(int $id): void
    {
        if ($this->coupons->findById($id) === null) {
            throw new DomainException('Mã giảm giá không tồn tại.', 404);
        }
        $this->coupons->delete($id);
    }
}
