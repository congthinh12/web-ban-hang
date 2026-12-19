<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\DomainException;
use App\Core\Session;
use App\Repositories\UserRepository;

final class AuthService
{
    public function __construct(
        private readonly UserRepository $users
    ) {}

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function register(array $input): array
    {
        $fullName = trim((string) ($input['full_name'] ?? ''));
        $email = mb_strtolower(trim((string) ($input['email'] ?? '')), 'UTF-8');
        $password = (string) ($input['password'] ?? '');
        $confirmPassword = (string) ($input['password_confirmation'] ?? '');
        $phone = trim((string) ($input['phone'] ?? ''));
        $address = trim((string) ($input['address'] ?? ''));

        $errors = [];
        if ($fullName === '' || mb_strlen($fullName) < 2) {
            $errors['full_name'] = 'Vui lòng nhập họ và tên (tối thiểu 2 ký tự).';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Địa chỉ email không hợp lệ.';
        } elseif ($this->users->findByEmail($email) !== null) {
            $errors['email'] = 'Email này đã được đăng ký.';
        }
        if (strlen($password) < 6) {
            $errors['password'] = 'Mật khẩu phải có ít nhất 6 ký tự.';
        } elseif ($password !== $confirmPassword) {
            $errors['password_confirmation'] = 'Mật khẩu xác nhận không khớp.';
        }

        if ($errors !== []) {
            throw new DomainException('Thông tin đăng ký chưa hợp lệ.', 422, $errors);
        }

        $userId = $this->users->create([
            'full_name' => $fullName,
            'email' => $email,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'phone' => $phone !== '' ? $phone : null,
            'address' => $address !== '' ? $address : null,
            'role' => 'customer',
        ]);

        $user = $this->users->findById($userId);
        if ($user === null) {
            throw new DomainException('Không thể tạo tài khoản lúc này.', 500);
        }

        $this->setAuthenticatedUser($user);
        return $user;
    }

    /**
     * @return array<string, mixed>
     */
    public function login(string $email, string $password): array
    {
        $normalizedEmail = mb_strtolower(trim($email), 'UTF-8');
        $user = $this->users->findByEmail($normalizedEmail);

        if ($user === null || !password_verify($password, (string) $user['password_hash'])) {
            throw new DomainException('Email hoặc mật khẩu không chính xác.', 401, [
                'email' => 'Email hoặc mật khẩu không chính xác.',
            ]);
        }

        if ((int) ($user['is_active'] ?? 1) === 0) {
            throw new DomainException('Tài khoản của bạn đang bị tạm khóa. Vui lòng liên hệ bộ phận CSKH.', 403, [
                'email' => 'Tài khoản này đã bị tạm khóa.',
            ]);
        }

        unset($user['password_hash']);
        $this->setAuthenticatedUser($user);

        return $user;
    }

    public function logout(): void
    {
        Session::remove('user');
        Session::regenerate();
    }

    /**
     * @param array<string, mixed> $user
     */
    private function setAuthenticatedUser(array $user): void
    {
        Session::regenerate();
        Session::set('user', [
            'id' => (int) $user['id'],
            'full_name' => (string) $user['full_name'],
            'email' => (string) $user['email'],
            'phone' => $user['phone'] ?? '',
            'address' => $user['address'] ?? '',
            'role' => (string) $user['role'],
        ]);
    }
}
