<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Core\Response;
use App\Services\OrderService;

final class DashboardController
{
    public function __construct(
        private readonly OrderService $orders
    ) {}

    public function index(Request $request): void
    {
        $stats = $this->orders->getAdminDashboardStats();

        Response::view('admin/dashboard', [
            'pageTitle' => 'Tổng quan quản trị — Aura Store',
            'stats' => $stats,
        ], 200, 'layouts/admin');
    }
}
