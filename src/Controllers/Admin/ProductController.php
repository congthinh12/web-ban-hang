<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\DomainException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\ProductService;
use App\Services\UploadService;

final class ProductController
{
    public function __construct(
        private readonly ProductService $products,
        private readonly UploadService $uploads
    ) {}

    public function index(Request $request): void
    {
        $catalog = $this->products->listForAdmin($request->allQuery(), 12);

        Response::view('admin/products/index', [
            'pageTitle' => 'Quản lý sản phẩm — Admin',
            'catalog' => $catalog,
            'categories' => $this->products->getAllCategories(),
            'search' => (string) $request->query('q', ''),
        ], 200, 'layouts/admin');
    }

    public function create(Request $request): void
    {
        Response::view('admin/products/form', [
            'pageTitle' => 'Thêm sản phẩm mới — Admin',
            'product' => null,
            'galleryImages' => [],
            'categories' => $this->products->getAllCategories(),
            'errors' => Session::flash('errors') ?? [],
        ], 200, 'layouts/admin');
    }

    public function store(Request $request): void
    {
        $post = $request->allPost();

        try {
            if (isset($_FILES['image_file'])) {
                $uploadedUrl = $this->uploads->uploadProductImage($_FILES['image_file']);
                if ($uploadedUrl !== null) {
                    $post['image_url'] = $uploadedUrl;
                }
            }

            $productId = $this->products->create($post);

            if (isset($_FILES['gallery_files'])) {
                $galleryUrls = $this->uploads->uploadMultipleProductImages($_FILES['gallery_files']);
                if ($galleryUrls !== []) {
                    $this->products->addGalleryImages($productId, $galleryUrls, (string) ($post['name'] ?? ''));
                }
            }

            clear_old_input();
            Session::flash('success', 'Đã thêm sản phẩm mới thành công.');
            Response::redirect('/admin/products');
        } catch (DomainException $e) {
            Session::set('_old', $post);
            Session::flash('errors', $e->getErrors());
            Session::flash('error', $e->getMessage());
            Response::redirect('/admin/products/create');
        }
    }

    /**
     * @param array<string, string> $params
     */
    public function edit(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);

        try {
            $product = $this->products->findOrFail($id);
        } catch (DomainException $e) {
            Session::flash('error', $e->getMessage());
            Response::redirect('/admin/products');
        }

        Response::view('admin/products/form', [
            'pageTitle' => 'Chỉnh sửa sản phẩm — Admin',
            'product' => $product,
            'galleryImages' => $this->products->getGalleryImages($id),
            'categories' => $this->products->getAllCategories(),
            'errors' => Session::flash('errors') ?? [],
        ], 200, 'layouts/admin');
    }

    /**
     * @param array<string, string> $params
     */
    public function update(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $post = $request->allPost();

        try {
            if (isset($_FILES['image_file'])) {
                $uploadedUrl = $this->uploads->uploadProductImage($_FILES['image_file']);
                if ($uploadedUrl !== null) {
                    $post['image_url'] = $uploadedUrl;
                }
            }

            $this->products->update($id, $post);

            if (isset($_FILES['gallery_files'])) {
                $galleryUrls = $this->uploads->uploadMultipleProductImages($_FILES['gallery_files']);
                if ($galleryUrls !== []) {
                    $this->products->addGalleryImages($id, $galleryUrls, (string) ($post['name'] ?? ''));
                }
            }

            clear_old_input();
            Session::flash('success', 'Đã cập nhật sản phẩm thành công.');
            Response::redirect('/admin/products');
        } catch (DomainException $e) {
            Session::set('_old', $post);
            Session::flash('errors', $e->getErrors());
            Session::flash('error', $e->getMessage());
            Response::redirect("/admin/products/{$id}/edit");
        }
    }

    /**
     * Inline quick-update stock & discount price via AJAX.
     *
     * @param array<string, string> $params
     */
    public function quickUpdateApi(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $payload = $request->json();
        $stock = (int) ($payload['stock_quantity'] ?? 0);
        $discountRaw = trim((string) ($payload['discount_price'] ?? ''));
        $discountPrice = $discountRaw !== '' ? (float) $discountRaw : null;

        try {
            $this->products->quickUpdateStockAndPrice($id, $stock, $discountPrice);
            Response::json([
                'success' => true,
                'message' => "Đã cập nhật kho & giá sản phẩm #{$id}.",
            ]);
        } catch (DomainException $e) {
            Response::json([
                'success' => false,
                'message' => $e->getMessage(),
            ], $e->getStatusCode());
        }
    }

    /**
     * @param array<string, string> $params
     */
    public function delete(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);

        try {
            $message = $this->products->delete($id);
            Session::flash('success', $message);
        } catch (DomainException $e) {
            Session::flash('error', $e->getMessage());
        }

        Response::redirect('/admin/products');
    }
}
