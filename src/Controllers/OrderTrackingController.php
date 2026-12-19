<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\DomainException;
use App\Core\Request;
use App\Core\Response;
use App\Services\OrderService;

final class OrderTrackingController
{
    public function __construct(
        private readonly OrderService $orders
    ) {}

    public function show(Request $request): void
    {
        $orderIdRaw = trim((string) $request->query('order_id', ''));
        $phoneRaw = trim((string) $request->query('phone', ''));
        $result = null;
        $error = null;

        if ($orderIdRaw !== '' || $phoneRaw !== '') {
            try {
                $cleanId = (int) ltrim($orderIdRaw, '#');
                $result = $this->orders->trackOrder($cleanId, $phoneRaw);
            } catch (DomainException $e) {
                $error = $e->getMessage();
            }
        }

        Response::view('orders/track', [
            'pageTitle' => 'Tra cứu đơn hàng — Aura Store',
            'orderIdInput' => $orderIdRaw,
            'phoneInput' => $phoneRaw,
            'result' => $result,
            'error' => $error,
        ]);
    }
}
