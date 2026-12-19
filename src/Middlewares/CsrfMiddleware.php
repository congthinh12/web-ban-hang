<?php

declare(strict_types=1);

namespace App\Middlewares;

use App\Core\Csrf;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

final class CsrfMiddleware implements MiddlewareInterface
{
    public function handle(Request $request, callable $next): void
    {
        if (!in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            $next($request);
            return;
        }

        $token = $request->post('_csrf_token');
        if (!is_string($token) || $token === '') {
            $token = $request->header('X-CSRF-TOKEN');
        }
        if ((!is_string($token) || $token === '') && $request->isAjax()) {
            $json = $request->json();
            $token = isset($json['_csrf_token']) && is_string($json['_csrf_token']) ? $json['_csrf_token'] : null;
        }

        if (!Csrf::verify(is_string($token) ? $token : null)) {
            if ($request->isAjax()) {
                Response::json([
                    'success' => false,
                    'message' => 'Phiên làm việc đã hết hạn hoặc token bảo mật không hợp lệ. Vui lòng tải lại trang.',
                ], 403);
                return;
            }

            Session::flash('error', 'Phiên làm việc đã hết hạn. Vui lòng thử lại.');
            Response::redirect($_SERVER['HTTP_REFERER'] ?? '/');
        }

        $next($request);
    }
}
