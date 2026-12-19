<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\DomainException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\AccountService;
use App\Services\OrderService;
use App\Services\ShippingService;

final class AccountController
{
    public function __construct(
        private readonly OrderService $orders,
        private readonly AccountService $account,
        private readonly ShippingService $shipping
    ) {}

    public function profile(Request $request): void
    {
        $user = current_user();
        $userId = (int) ($user['id'] ?? 0);
        $profile = $this->account->getProfileData($userId);

        Response::view('account/profile', [
            'pageTitle' => 'Tài khoản & Sổ địa chỉ — Aura Store',
            'profileUser' => $profile['user'],
            'addresses' => $profile['addresses'],
            'regions' => $this->shipping->getRegions(),
        ]);
    }

    public function updateProfile(Request $request): void
    {
        $userId = (int) (current_user()['id'] ?? 0);
        try {
            $this->account->updateProfile($userId, $request->allPost());
            Session::flash('success', 'Đã cập nhật thông tin tài khoản.');
        } catch (DomainException $e) {
            Session::flash('error', $e->getMessage());
        }
        Response::redirect('/account/profile');
    }

    public function updatePassword(Request $request): void
    {
        $userId = (int) (current_user()['id'] ?? 0);
        try {
            $this->account->changePassword($userId, $request->allPost());
            Session::flash('success', 'Đổi mật khẩu thành công.');
        } catch (DomainException $e) {
            Session::flash('error', $e->getMessage());
        }
        Response::redirect('/account/profile');
    }

    public function storeAddress(Request $request): void
    {
        $userId = (int) (current_user()['id'] ?? 0);
        try {
            $this->account->addAddress($userId, $request->allPost());
            Session::flash('success', 'Đã thêm địa chỉ giao hàng mới.');
        } catch (DomainException $e) {
            Session::flash('error', $e->getMessage());
        }
        Response::redirect('/account/profile');
    }

    /**
     * @param array<string, string> $params
     */
    public function setDefaultAddress(Request $request, array $params): void
    {
        $userId = (int) (current_user()['id'] ?? 0);
        $this->account->setDefaultAddress((int) ($params['id'] ?? 0), $userId);
        Session::flash('success', 'Đã đặt địa chỉ mặc định.');
        Response::redirect('/account/profile');
    }

    /**
     * @param array<string, string> $params
     */
    public function deleteAddress(Request $request, array $params): void
    {
        $userId = (int) (current_user()['id'] ?? 0);
        $this->account->deleteAddress((int) ($params['id'] ?? 0), $userId);
        Session::flash('success', 'Đã xóa địa chỉ.');
        Response::redirect('/account/profile');
    }

    public function orders(Request $request): void
    {
        $user = current_user();
        $userId = (int) ($user['id'] ?? 0);

        Response::view('account/orders', [
            'pageTitle' => 'Lịch sử đơn hàng — Aura Store',
            'user' => $user,
            'loyaltyPoints' => $this->account->getLoyaltyPoints($userId),
            'orders' => $this->orders->getUserOrders($userId),
        ]);
    }

    /**
     * @param array<string, string> $params
     */
    public function orderDetail(Request $request, array $params): void
    {
        $user = current_user();
        $userId = (int) ($user['id'] ?? 0);
        $orderId = (int) ($params['id'] ?? 0);

        try {
            $detail = $this->orders->getUserOrderDetail($orderId, $userId);
        } catch (DomainException $e) {
            Response::view('errors/404', [
                'pageTitle' => 'Không tìm thấy đơn hàng',
                'message' => $e->getMessage(),
            ], 404);
            return;
        }

        Response::view('account/order_detail', [
            'pageTitle' => "Đơn hàng #{$orderId} — Aura Store",
            'order' => $detail['order'],
            'items' => $detail['items'],
            'vietqr' => $detail['vietqr'],
        ]);
    }

    /**
     * @param array<string, string> $params
     */
    public function cancelOrder(Request $request, array $params): void
    {
        $userId = (int) (current_user()['id'] ?? 0);
        $orderId = (int) ($params['id'] ?? 0);

        try {
            $this->orders->cancelByCustomer($orderId, $userId);
            Session::flash('success', "Đã hủy đơn hàng #{$orderId} và hoàn lại tồn kho / điểm tích lũy.");
        } catch (DomainException $e) {
            Session::flash('error', $e->getMessage());
        }

        Response::redirect("/account/orders/{$orderId}");
    }

    /**
     * Clean standalone printable invoice view (Print / Save as PDF).
     *
     * @param array<string, string> $params
     */
    public function invoice(Request $request, array $params): void
    {
        $user = current_user();
        $userId = (int) ($user['id'] ?? 0);
        $orderId = (int) ($params['id'] ?? 0);

        try {
            $detail = is_admin()
                ? $this->orders->getOrderDetailForAdmin($orderId)
                : $this->orders->getUserOrderDetail($orderId, $userId);
        } catch (DomainException $e) {
            Response::view('errors/404', ['pageTitle' => 'Không tìm thấy hóa đơn', 'message' => $e->getMessage()], 404);
            return;
        }

        Response::view('account/invoice', [
            'pageTitle' => "Hóa đơn #{$orderId} — Aura Store",
            'order' => $detail['order'],
            'items' => $detail['items'],
        ], 200, '');
    }
}
