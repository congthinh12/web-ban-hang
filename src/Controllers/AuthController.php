<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\DomainException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\AuthService;

final class AuthController
{
    public function __construct(
        private readonly AuthService $auth
    ) {}

    public function showLogin(Request $request): void
    {
        if (current_user() !== null) {
            Response::redirect('/');
        }

        Response::view('auth/login', [
            'pageTitle' => 'Đăng nhập — Aura Store',
            'redirect' => (string) $request->query('redirect', '/'),
            'errors' => Session::flash('errors') ?? [],
        ]);
    }

    public function login(Request $request): void
    {
        $email = (string) $request->post('email', '');
        $password = (string) $request->post('password', '');
        $redirect = (string) $request->post('redirect', '/');

        try {
            $user = $this->auth->login($email, $password);
            clear_old_input();
            Session::flash('success', 'Chào mừng trở lại, ' . $user['full_name'] . '!');

            if (!str_starts_with($redirect, '/') || str_starts_with($redirect, '//')) {
                $redirect = '/';
            }
            if (($user['role'] ?? '') === 'admin' && $redirect === '/') {
                $redirect = '/admin';
            }

            Response::redirect($redirect);
        } catch (DomainException $e) {
            Session::set('_old', ['email' => $email]);
            Session::flash('errors', $e->getErrors());
            Session::flash('error', $e->getMessage());
            Response::redirect('/login' . ($redirect !== '/' ? '?redirect=' . urlencode($redirect) : ''));
        }
    }

    public function showRegister(Request $request): void
    {
        if (current_user() !== null) {
            Response::redirect('/');
        }

        Response::view('auth/register', [
            'pageTitle' => 'Đăng ký tài khoản — Aura Store',
            'errors' => Session::flash('errors') ?? [],
        ]);
    }

    public function register(Request $request): void
    {
        $post = $request->allPost();

        try {
            $user = $this->auth->register($post);
            clear_old_input();
            Session::flash('success', 'Đăng ký thành công! Chào mừng ' . $user['full_name'] . '.');
            Response::redirect('/');
        } catch (DomainException $e) {
            Session::set('_old', [
                'full_name' => $post['full_name'] ?? '',
                'email' => $post['email'] ?? '',
                'phone' => $post['phone'] ?? '',
                'address' => $post['address'] ?? '',
            ]);
            Session::flash('errors', $e->getErrors());
            Session::flash('error', $e->getMessage());
            Response::redirect('/register');
        }
    }

    public function logout(Request $request): void
    {
        $this->auth->logout();
        Session::flash('success', 'Bạn đã đăng xuất.');
        Response::redirect('/');
    }
}
