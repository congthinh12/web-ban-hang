<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Repositories\BlogRepository;

final class BlogController
{
    public function __construct(
        private readonly BlogRepository $posts
    ) {}

    public function index(Request $request): void
    {
        $category = trim((string) $request->query('category', ''));
        $posts = $this->posts->listPublished($category !== '' ? $category : null, 18);

        Response::view('blog/index', [
            'pageTitle' => 'Aura Journal — Tin tức & Đánh giá công nghệ',
            'posts' => $posts,
            'activeCategory' => $category,
        ]);
    }

    /**
     * @param array<string, string> $params
     */
    public function show(Request $request, array $params): void
    {
        $slug = trim((string) ($params['slug'] ?? ''));
        $post = $this->posts->findPublishedBySlug($slug);
        if ($post === null) {
            Response::view('errors/404', [
                'pageTitle' => 'Không tìm thấy bài viết',
                'message' => 'Bài viết bạn đang tìm không tồn tại hoặc đã bị gỡ.',
            ], 404);
            return;
        }

        $this->posts->incrementViews((int) $post['id']);
        $post['views_count'] = (int) $post['views_count'] + 1;
        $recentPosts = array_values(array_filter(
            $this->posts->listPublished(null, 4),
            static fn(array $p): bool => (int) $p['id'] !== (int) $post['id']
        ));

        Response::view('blog/show', [
            'pageTitle' => $post['title'] . ' — Aura Journal',
            'post' => $post,
            'recentPosts' => array_slice($recentPosts, 0, 3),
        ]);
    }
}
