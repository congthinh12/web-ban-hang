<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\DomainException;
use App\Core\Session;
use App\Repositories\AddressRepository;
use App\Repositories\UserRepository;

final class AccountService
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly AddressRepository $addresses,
        private readonly ShippingService $shipping
    ) {}

    /**
     * @return array{user: array<string, mixed>, addresses: array<int, array<string, mixed>>}
     */
    public function getProfileData(int $userId): array
    {
        $user = $this->users->findById($userId);
        if ($user === null) {
            throw new DomainException('Không tìm thấy tài khoản.', 404);
        }

        return [
            'user' => $user,
            'addresses' => $this->addresses->getByUserId($userId),
        ];
    }

    /**
     * @param array<string, mixed> $input
     */
    public function updateProfile(int $userId, array $input): void
    {
        $fullName = trim((string) ($input['full_name'] ?? ''));
        $phone = trim((string) ($input['phone'] ?? ''));
        $address = trim((string) ($input['address'] ?? ''));

        if ($fullName === '' || mb_strlen($fullName) < 2) {
            throw new DomainException('Họ và tên phải có ít nhất 2 ký tự.', 422);
        }

        $this->users->updateProfile($userId, $fullName, $phone !== '' ? $phone : null, $address !== '' ? $address : null);

        $sessionUser = current_user();
        if ($sessionUser !== null && (int) $sessionUser['id'] === $userId) {
            $sessionUser['full_name'] = $fullName;
            $sessionUser['phone'] = $phone;
            $sessionUser['address'] = $address;
            Session::set('user', $sessionUser);
        }
    }

    /**
     * @param array<string, mixed> $input
     */
    public function changePassword(int $userId, array $input): void
    {
        $currentPassword = (string) ($input['current_password'] ?? '');
        $newPassword = (string) ($input['new_password'] ?? '');
        $confirmPassword = (string) ($input['new_password_confirmation'] ?? '');

        $user = $this->users->findWithPasswordById($userId);
        if ($user === null || !password_verify($currentPassword, (string) $user['password_hash'])) {
            throw new DomainException('Mật khẩu hiện tại không chính xác.', 422);
        }

        if (strlen($newPassword) < 6) {
            throw new DomainException('Mật khẩu mới phải có ít nhất 6 ký tự.', 422);
        }

        if ($newPassword !== $confirmPassword) {
            throw new DomainException('Mật khẩu xác nhận không khớp.', 422);
        }

        $this->users->updatePassword($userId, password_hash($newPassword, PASSWORD_DEFAULT));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getAddresses(int $userId): array
    {
        return $this->addresses->getByUserId($userId);
    }

    /**
     * @param array<string, mixed> $input
     */
    public function addAddress(int $userId, array $input): int
    {
        $label = trim((string) ($input['label'] ?? 'Nhà riêng'));
        $recipientName = trim((string) ($input['recipient_name'] ?? ''));
        $phone = trim((string) ($input['phone'] ?? ''));
        $address = trim((string) ($input['address'] ?? ''));
        $region = $this->shipping->normalizeRegion((string) ($input['region'] ?? 'inner_city'));
        $isDefault = !empty($input['is_default']) ? 1 : 0;

        if ($recipientName === '' || mb_strlen($recipientName) < 2) {
            throw new DomainException('Vui lòng nhập tên người nhận.', 422);
        }
        if (!preg_match('/^[0-9+\s.-]{8,20}$/', $phone)) {
            throw new DomainException('Số điện thoại không hợp lệ.', 422);
        }
        if ($address === '' || mb_strlen($address) < 5) {
            throw new DomainException('Vui lòng nhập địa chỉ chi tiết.', 422);
        }

        return $this->addresses->create([
            'user_id' => $userId,
            'label' => $label !== '' ? $label : 'Nhà riêng',
            'recipient_name' => $recipientName,
            'phone' => $phone,
            'address' => $address,
            'region' => $region,
            'is_default' => $isDefault,
        ]);
    }

    public function setDefaultAddress(int $addressId, int $userId): void
    {
        $this->addresses->setDefault($addressId, $userId);
    }

    public function deleteAddress(int $addressId, int $userId): void
    {
        $this->addresses->delete($addressId, $userId);
    }

    public function getLoyaltyPoints(int $userId): int
    {
        return $this->users->getLoyaltyPoints($userId);
    }
}
