<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\DomainException;
use App\Core\Request;
use App\Core\Response;
use App\Services\CartService;
use App\Services\CouponService;
use App\Services\ShippingService;

final class CouponController
{
    public function __construct(
        private readonly CouponService $coupons,
        private readonly CartService $cart,
        private readonly ShippingService $shipping
    ) {}

    public function applyApi(Request $request): void
    {
        $payload = $request->json();
        $code = (string) ($payload['code'] ?? $request->post('code', ''));
        $region = (string) ($payload['shipping_region'] ?? 'inner_city');

        $cartSummary = $this->cart->getSummary();
        if ($cartSummary['items'] === []) {
            Response::json(['success' => false, 'message' => 'Giỏ hàng đang trống.'], 422);
            return;
        }

        try {
            $applied = $this->coupons->applyToSession($code, (float) $cartSummary['subtotal']);
            $shippingQuote = $this->shipping->calculate($region, (float) $cartSummary['subtotal']);
            $grandTotal = max(0.0, (float) $cartSummary['subtotal'] - $applied['discount_amount'] + $shippingQuote['fee']);

            Response::json([
                'success' => true,
                'message' => "Đã áp dụng mã {$applied['code']} (-" . format_vnd($applied['discount_amount']) . ').',
                'coupon' => $applied,
                'shipping' => $shippingQuote,
                'subtotal' => $cartSummary['subtotal'],
                'total' => $grandTotal,
            ]);
        } catch (DomainException $e) {
            Response::json(['success' => false, 'message' => $e->getMessage()], $e->getStatusCode());
        }
    }

    public function removeApi(Request $request): void
    {
        $payload = $request->json();
        $region = (string) ($payload['shipping_region'] ?? 'inner_city');

        $this->coupons->removeFromSession();
        $cartSummary = $this->cart->getSummary();
        $shippingQuote = $this->shipping->calculate($region, (float) $cartSummary['subtotal']);

        Response::json([
            'success' => true,
            'message' => 'Đã gỡ bỏ mã giảm giá.',
            'coupon' => ['code' => null, 'discount_amount' => 0.0],
            'shipping' => $shippingQuote,
            'subtotal' => $cartSummary['subtotal'],
            'total' => (float) $cartSummary['subtotal'] + $shippingQuote['fee'],
        ]);
    }

    public function shippingQuoteApi(Request $request): void
    {
        $region = (string) $request->query('region', 'inner_city');
        $cartSummary = $this->cart->getSummary();
        $subtotal = (float) $cartSummary['subtotal'];
        $coupon = $this->coupons->evaluateSessionCoupon($subtotal);
        $shippingQuote = $this->shipping->calculate($region, $subtotal);
        $total = max(0.0, $subtotal - $coupon['discount_amount'] + $shippingQuote['fee']);

        Response::json([
            'success' => true,
            'subtotal' => $subtotal,
            'coupon' => $coupon,
            'shipping' => $shippingQuote,
            'total' => $total,
        ]);
    }
}
