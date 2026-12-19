<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\DomainException;
use finfo;

final class UploadService
{
    private const MAX_BYTES = 5 * 1024 * 1024; // 5MB
    private const ALLOWED_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    /**
     * Securely validate & store a single uploaded image file.
     *
     * @param array<string, mixed> $file Entry from $_FILES
     */
    public function uploadProductImage(array $file): ?string
    {
        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if ($error !== UPLOAD_ERR_OK) {
            throw new DomainException('Tải ảnh lên thất bại (mã lỗi ' . $error . ').', 422);
        }

        $tmpPath = (string) ($file['tmp_name'] ?? '');
        $size = (int) ($file['size'] ?? 0);
        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
            throw new DomainException('Tệp tải lên không hợp lệ.', 422);
        }
        if ($size <= 0 || $size > self::MAX_BYTES) {
            throw new DomainException('Dung lượng ảnh tối đa 5MB.', 422);
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($tmpPath);
        if (!isset(self::ALLOWED_MIMES[$mime])) {
            throw new DomainException('Chỉ chấp nhận định dạng ảnh JPG, PNG hoặc WebP.', 422);
        }

        $ext = self::ALLOWED_MIMES[$mime];
        $uploadDir = __DIR__ . '/../../public/uploads/products';
        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0775, true) && !is_dir($uploadDir)) {
            throw new DomainException('Không thể tạo thư mục lưu ảnh.', 500);
        }

        $filename = 'prod_' . date('YmdHis') . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
        $targetPath = $uploadDir . '/' . $filename;

        if (!move_uploaded_file($tmpPath, $targetPath)) {
            throw new DomainException('Không thể lưu tệp ảnh đã tải lên.', 500);
        }

        return '/uploads/products/' . $filename;
    }

    /**
     * Handle multi-file input (`name="gallery_files[]"`).
     *
     * @param array<string, mixed> $files
     * @return array<int, string>
     */
    public function uploadMultipleProductImages(array $files): array
    {
        if (!isset($files['name']) || !is_array($files['name'])) {
            return [];
        }

        $urls = [];
        $count = count($files['name']);
        for ($i = 0; $i < $count; $i++) {
            $single = [
                'name' => $files['name'][$i] ?? '',
                'type' => $files['type'][$i] ?? '',
                'tmp_name' => $files['tmp_name'][$i] ?? '',
                'error' => $files['error'][$i] ?? UPLOAD_ERR_NO_FILE,
                'size' => $files['size'][$i] ?? 0,
            ];
            $uploaded = $this->uploadProductImage($single);
            if ($uploaded !== null) {
                $urls[] = $uploaded;
            }
        }

        return $urls;
    }
}
