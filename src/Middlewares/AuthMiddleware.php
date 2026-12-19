<?php

declare(strict_types=1);

namespace App\Middlewares;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

final class AuthMiddleware implements MiddlewareInterface
{
    public function handle(Request $request, callable $next): void
    {
        if (current_user() === null) {
            if ($request->isAjax()) {
                Response::json(['success' => false, 'message' => 'Vui lòng đăng nhập để tiếp tục.'], 401);
                return;
            }

            Session::flash('error', 'Vui lòng đăng nhập để truy cập trang này.');
            Response::redirect('/login?redirect=' . urlencode($request->path()));
        }

        $next($request);
    }
}
