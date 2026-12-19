<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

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
        Response::view('admin/warranties/index', [
            'pageTitle' => 'Quản lý bảo hành điện tử — Admin',
            'warranties' => $this->warranties->listAllForAdmin(),
            'products' => $this->products->findAllForAdmin(),
        ], 200, 'layouts/admin');
    }

    public function store(Request $request): void
    {
        try {
            $this->warranties->register($request->allPost(), null);
            Session::flash('success', 'Đã tạo hồ sơ bảo hành điện tử mới.');
        } catch (DomainException $e) {
            Session::flash('error', $e->getMessage());
        }
        Response::redirect('/admin/warranties');
    }

    /**
     * @param array<string, string> $params
     */
    public function updateStatus(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $status = (string) $request->post('status', 'active');
        $note = (string) $request->post('claim_note', '');

        try {
            $this->warranties->updateStatusByAdmin($id, $status, $note);
            Session::flash('success', 'Đã cập nhật trạng thái bảo hành.');
        } catch (DomainException $e) {
            Session::flash('error', $e->getMessage());
        }
        Response::redirect('/admin/warranties');
    }

    /**
     * @param array<string, string> $params
     */
    public function delete(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $this->warranties->delete($id);
        Session::flash('success', 'Đã xóa hồ sơ bảo hành.');
        Response::redirect('/admin/warranties');
    }
}
