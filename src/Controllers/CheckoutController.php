<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\DomainException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\AccountService;
use App\Services\CartService;
use App\Services\CouponService;
use App\Services\OrderService;
use App\Services\ShippingService;

final class CheckoutController
{
    public function __construct(
        private readonly CartService $cart,
        private readonly OrderService $orders,
        private readonly CouponService $coupons,
        private readonly ShippingService $shipping,
        private readonly AccountService $account
    ) {}

    public function show(Request $request): void
    {
        $summary = $this->cart->getSummary();
        if ($summary['items'] === []) {
            Session::flash('error', 'Giỏ hàng của bạn đang trống.');
            Response::redirect('/products');
        }

        $user = current_user();
        $userId = $user !== null ? (int) $user['id'] : null;
        $savedAddresses = $userId !== null ? $this->account->getAddresses($userId) : [];
        $loyaltyPoints = $userId !== null ? $this->account->getLoyaltyPoints($userId) : 0;

        $subtotal = (float) $summary['subtotal'];
        $maxPointsByCap = (int) floor(($subtotal * 0.20) / OrderService::POINT_VALUE_VND);
        $usablePoints = min($loyaltyPoints, $maxPointsByCap);

        $defaultRegion = $this->shipping->normalizeRegion(old('shipping_region', 'inner_city'));
        $shippingQuote = $this->shipping->calculate($defaultRegion, $subtotal);
        $appliedCoupon = $this->coupons->evaluateSessionCoupon($subtotal);
        $grandTotal = max(0.0, $subtotal - $appliedCoupon['discount_amount'] + $shippingQuote['fee']);

        Response::view('checkout/index', [
            'pageTitle' => 'Thanh toán — Aura Store',
            'cart' => $summary,
            'user' => $user,
            'savedAddresses' => $savedAddresses,
            'loyaltyPoints' => $loyaltyPoints,
            'usablePoints' => $usablePoints,
            'usablePointsVnd' => $usablePoints * OrderService::POINT_VALUE_VND,
            'regions' => $this->shipping->getRegions(),
            'selectedRegion' => $defaultRegion,
            'shippingQuote' => $shippingQuote,
            'appliedCoupon' => $appliedCoupon,
            'activeCoupons' => $this->coupons->getActiveCoupons(),
            'grandTotal' => $grandTotal,
            'errors' => Session::flash('errors') ?? [],
        ]);
    }

    public function store(Request $request): void
    {
        $post = $request->allPost();
        $user = current_user();
        $userId = $user !== null ? (int) $user['id'] : null;

        try {
            $orderId = $this->orders->placeOrder($post, $userId);
            clear_old_input();
            Session::flash('success', "Đặt hàng thành công! Mã đơn hàng của bạn là #{$orderId}.");
            Response::redirect('/checkout/success?order_id=' . $orderId);
        } catch (DomainException $e) {
            Session::set('_old', $post);
            Session::flash('errors', $e->getErrors());
            Session::flash('error', $e->getMessage());
            Response::redirect('/checkout');
        }
    }

    public function success(Request $request): void
    {
        $orderId = (int) $request->query('order_id', 0);
        $orderBundle = $this->orders->getOrderForSuccessPage($orderId);

        Response::view('checkout/success', [
            'pageTitle' => 'Đặt hàng thành công — Aura Store',
            'orderId' => $orderId,
            'order' => $orderBundle['order'] ?? null,
            'items' => $orderBundle['items'] ?? [],
            'vietqr' => $orderBundle['vietqr'] ?? null,
        ]);
    }
}
