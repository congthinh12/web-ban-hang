<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\DomainException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Repositories\ProductRepository;
use App\Services\WarrantyService;

final class WarrantyController
{
    public function __construct(
        private readonly WarrantyService $warranties,
        private readonly ProductRepository $products
    ) {}

    public function index(Request $request): void
    {
        $query = trim((string) $request->query('q', ''));
        $results = $query !== '' ? $this->warranties->search($query) : [];

        Response::view('warranty/index', [
            'pageTitle' => 'Bảo hành điện tử Aura Care — Aura Store',
            'query' => $query,
            'results' => $results,
            'products' => $this->products->findAllForAdmin(),
        ]);
    }

    public function activate(Request $request): void
    {
        $user = current_user();
        $userId = $user !== null ? (int) $user['id'] : null;

        try {
            $serial = strtoupper(trim((string) $request->post('serial_code', '')));
            $this->warranties->register($request->allPost(), $userId);
            Session::flash('success', "Kích hoạt bảo hành điện tử thành công cho Serial {$serial}.");
            Response::redirect('/warranty?q=' . urlencode($serial));
        } catch (DomainException $e) {
            Session::flash('error', $e->getMessage());
            Response::redirect('/warranty');
        }
    }

    public function claim(Request $request): void
    {
        $serial = strtoupper(trim((string) $request->post('serial_code', '')));
        $phone = trim((string) $request->post('customer_phone', ''));
        $note = trim((string) $request->post('claim_note', ''));

        try {
            $this->warranties->submitClaim($serial, $phone, $note);
            Session::flash('success', 'Đã tiếp nhận yêu cầu bảo hành! Kỹ thuật viên Aura Care sẽ liên hệ trong vòng 2 giờ.');
            Response::redirect('/warranty?q=' . urlencode($serial));
        } catch (DomainException $e) {
            Session::flash('error', $e->getMessage());
            Response::redirect('/warranty?q=' . urlencode($serial));
        }
    }
}
