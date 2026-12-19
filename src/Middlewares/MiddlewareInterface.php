<?php

declare(strict_types=1);

namespace App\Middlewares;

use App\Core\Request;

interface MiddlewareInterface
{
    public function handle(Request $request, callable $next): void;
}
