<?php

declare(strict_types=1);

namespace App\Middlewares;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

final class AdminMiddleware implements MiddlewareInterface
{
    public function handle(Request $request, callable $next): void
    {
        $user = current_user();
        if ($user === null) {
            if ($request->isAjax()) {
                Response::json(['success' => false, 'message' => 'Chưa đăng nhập.'], 401);
                return;
            }

            Session::flash('error', 'Vui lòng đăng nhập bằng tài khoản quản trị.');
            Response::redirect('/login?redirect=' . urlencode($request->path()));
        }

        if (($user['role'] ?? '') !== 'admin') {
            if ($request->isAjax()) {
                Response::json(['success' => false, 'message' => 'Bạn không có quyền truy cập.'], 403);
                return;
            }

            Response::view('errors/403', ['pageTitle' => 'Không có quyền truy cập'], 403);
            return;
        }

        $next($request);
    }
}
