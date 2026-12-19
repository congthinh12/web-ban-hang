<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\DomainException;
use App\Repositories\CategoryRepository;

final class CategoryService
{
    public function __construct(
        private readonly CategoryRepository $categories
    ) {}

    /**
     * @return array<int, array<string, mixed>>
     */
    public function allWithCounts(): array
    {
        return $this->categories->allWithProductCount();
    }

    /**
     * @param array<string, mixed> $input
     */
    public function create(array $input): int
    {
        $name = trim((string) ($input['name'] ?? ''));
        $description = trim((string) ($input['description'] ?? ''));

        if ($name === '' || mb_strlen($name) < 2) {
            throw new DomainException('Tên danh mục phải có ít nhất 2 ký tự.', 422);
        }

        $slug = $this->uniqueSlug($name);
        return $this->categories->create([
            'name' => $name,
            'slug' => $slug,
            'description' => $description,
        ]);
    }

    /**
     * @param array<string, mixed> $input
     */
    public function update(int $id, array $input): void
    {
        $existing = $this->categories->findById($id);
        if ($existing === null) {
            throw new DomainException('Danh mục không tồn tại.', 404);
        }

        $name = trim((string) ($input['name'] ?? ''));
        $description = trim((string) ($input['description'] ?? ''));
        if ($name === '' || mb_strlen($name) < 2) {
            throw new DomainException('Tên danh mục phải có ít nhất 2 ký tự.', 422);
        }

        $slug = $existing['name'] === $name ? (string) $existing['slug'] : $this->uniqueSlug($name, $id);
        $this->categories->update($id, [
            'name' => $name,
            'slug' => $slug,
            'description' => $description,
        ]);
    }

    public function delete(int $id): void
    {
        if ($this->categories->findById($id) === null) {
            throw new DomainException('Danh mục không tồn tại.', 404);
        }
        if ($this->categories->hasProducts($id)) {
            throw new DomainException('Không thể xóa danh mục đang chứa sản phẩm.', 409);
        }
        $this->categories->delete($id);
    }

    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = slugify($name) ?: 'danh-muc';
        $slug = $base;
        $i = 1;
        while (true) {
            $found = $this->categories->findBySlug($slug);
            if ($found === null || ($ignoreId !== null && (int) $found['id'] === $ignoreId)) {
                return $slug;
            }
            $slug = $base . '-' . $i;
            $i++;
        }
    }
}
