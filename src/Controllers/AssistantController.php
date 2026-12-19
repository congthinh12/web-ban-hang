<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Repositories\CategoryRepository;
use App\Repositories\CouponRepository;
use App\Repositories\FlashSaleRepository;
use App\Repositories\OrderRepository;
use App\Repositories\ProductRepository;

final class AssistantController
{
    public function __construct(
        private readonly ProductRepository $products,
        private readonly CategoryRepository $categories,
        private readonly CouponRepository $coupons,
        private readonly FlashSaleRepository $flashSales,
        private readonly OrderRepository $orders
    ) {}

    public function bootstrapApi(Request $request): void
    {
        $categories = $this->categories->allWithProductCount();
        $activeCoupons = $this->coupons->getActiveCoupons();
        $flashSale = $this->flashSales->getActiveCampaign();
        $user = current_user();

        Response::json([
            'success' => true,
            'categories' => array_map(static fn (array $c): array => [
                'id' => (int) $c['id'],
                'name' => (string) $c['name'],
                'slug' => (string) $c['slug'],
                'product_count' => (int) ($c['product_count'] ?? 0),
            ], $categories),
            'active_coupon_count' => count($activeCoupons),
            'has_flash_sale' => $flashSale !== null && !empty($flashSale['items']),
            'flash_sale_name' => $flashSale !== null ? (string) $flashSale['name'] : null,
            'user_name' => $user !== null ? (string) ($user['name'] ?? '') : null,
        ]);
    }

    public function recommendApi(Request $request): void
    {
        $payload = $request->json();
        $mode = (string) ($payload['mode'] ?? $request->post('mode', 'chat'));

        if ($mode === 'finder') {
            $this->handleQuickFinder($payload);
            return;
        }

        $rawMessage = trim((string) ($payload['message'] ?? $request->post('message', '')));
        $currentProductSlug = trim((string) ($payload['current_product_slug'] ?? ''));

        if ($rawMessage === '') {
            $user = current_user();
            $greeting = $user !== null
                ? 'Xin chào **' . (string) $user['name'] . '**! '
                : 'Xin chào! ';

            Response::json([
                'success' => true,
                'reply' => $greeting . 'Mình là **Aura Advisor**. Bạn đang tìm thiết bị nào, tầm giá bao nhiêu, hay cần kiểm tra mã giảm giá / đơn hàng?',
                'products' => [],
                'coupons' => [],
                'actions' => [],
                'suggestions' => ['Flash Sale hôm nay', 'Tai nghe dưới 5 triệu', 'Mã giảm giá', 'Tư vấn góc làm việc'],
            ]);
            return;
        }

        $msg = mb_strtolower($rawMessage, 'UTF-8');
        $norm = $this->normalizeText($rawMessage);

        // 1. Greeting intent
        if (preg_match('/^(xin chao|chao|hello|hi|hey|alo|chao shop|chao ban)\b/u', $norm) === 1 && str_word_count($norm) <= 4) {
            Response::json([
                'success' => true,
                'reply' => "Chào bạn! Mình là **Aura Advisor** — trợ lý mua sắm của Aura Store.\nBạn có thể hỏi tự nhiên như:\n• \"Tai nghe chống ồn dưới 5 triệu\"\n• \"Combo làm việc từ 1 đến 3 triệu\"\n• \"Mã giảm giá hôm nay\" hoặc \"Kiểm tra đơn hàng\"",
                'products' => [],
                'coupons' => [],
                'actions' => [],
                'suggestions' => ['Flash Sale hôm nay', 'Mã giảm giá', 'Tai nghe dưới 5 triệu', 'Laptop làm việc'],
            ]);
            return;
        }

        // 2. Context-aware current product intent
        if ($currentProductSlug !== '' && $this->containsAny($norm, ['san pham nay', 'cai nay', 'mau nay', 'tuong tu', 'con hang khong', 'may nay', 'em nay'])) {
            $current = $this->products->findBySlug($currentProductSlug);
            if ($current !== null) {
                $effective = $current['discount_price'] !== null ? (float) $current['discount_price'] : (float) $current['price'];
                $stock = (int) $current['stock_quantity'];
                $stockText = $stock > 0 ? "hiện **còn {$stock} sản phẩm** sẵn sàng giao ngay" : 'hiện đang **tạm hết hàng**';

                $siblings = $this->products->paginate([
                    'status' => 'active',
                    'category_id' => (int) $current['category_id'],
                    'in_stock' => true,
                    'sort' => 'discount',
                ], 1, 4)['items'];

                $alternatives = array_values(array_filter(
                    $siblings,
                    static fn (array $item): bool => (int) $item['id'] !== (int) $current['id']
                ));
                $alternatives = array_slice($alternatives, 0, 3);

                $reply = "**{$current['name']}** có giá **" . format_vnd($effective) . "**, {$stockText} và được bảo hành điện tử **24 tháng** (1 đổi 1 trong 30 ngày).";
                if ($alternatives !== []) {
                    $reply .= "\n\nBạn cũng có thể tham khảo thêm các mẫu cùng danh mục:";
                }

                Response::json([
                    'success' => true,
                    'reply' => $reply,
                    'products' => $this->formatProducts($alternatives),
                    'coupons' => [],
                    'actions' => [
                        ['label' => 'So sánh sản phẩm', 'url' => '/compare'],
                        ['label' => 'Chính sách bảo hành', 'url' => '/warranty'],
                    ],
                    'suggestions' => ['Mã giảm giá áp dụng được?', 'Chính sách giao hàng', 'Sản phẩm bán chạy'],
                ]);
                return;
            }
        }

        // 3. Flash Sale intent
        if ($this->containsAny($norm, ['flash sale', 'gia soc', 'san deal', 'deal hot', 'giam sau'])) {
            $campaign = $this->flashSales->getActiveCampaign();
            if ($campaign !== null && !empty($campaign['items'])) {
                $flashProducts = array_slice($campaign['items'], 0, 4);
                $formatted = array_map(static function (array $p): array {
                    $orig = (float) $p['price'];
                    $sale = (float) ($p['sale_price'] ?? $p['discount_price'] ?? $orig);
                    $pct = $orig > 0 && $sale < $orig ? (int) round((($orig - $sale) / $orig) * 100) : 0;

                    return [
                        'id' => (int) $p['id'],
                        'name' => (string) $p['name'],
                        'slug' => (string) $p['slug'],
                        'category_name' => (string) ($p['category_name'] ?? 'Flash Sale'),
                        'image_url' => (string) ($p['image_url'] ?: '/assets/images/products/placeholder.svg'),
                        'price_formatted' => format_vnd($sale),
                        'original_price_formatted' => $pct > 0 ? format_vnd($orig) : null,
                        'discount_percent' => $pct,
                        'stock_quantity' => (int) ($p['stock_quantity'] ?? 0),
                        'url' => '/products/' . $p['slug'],
                    ];
                }, $flashProducts);

                Response::json([
                    'success' => true,
                    'reply' => "Chương trình **{$campaign['name']}** đang diễn ra cực hot (kết thúc lúc **{$campaign['ends_at']}**)! Dưới đây là các deal nổi bật nhất:",
                    'products' => $formatted,
                    'coupons' => [],
                    'actions' => [
                        ['label' => 'Xem tất cả ưu đãi', 'url' => '/products?on_sale=1&sort=discount'],
                    ],
                    'suggestions' => ['Mã giảm giá hôm nay', 'Tai nghe dưới 5 triệu', 'Phụ kiện dưới 2 triệu'],
                ]);
                return;
            }

            $sale = $this->products->paginate(['status' => 'active', 'on_sale' => true, 'in_stock' => true, 'sort' => 'discount'], 1, 3);
            Response::json([
                'success' => true,
                'reply' => 'Dưới đây là những sản phẩm đang có **mức giảm giá sâu nhất** tại Aura Store hôm nay:',
                'products' => $this->formatProducts($sale['items']),
                'coupons' => [],
                'actions' => [
                    ['label' => 'Xem toàn bộ ưu đãi', 'url' => '/products?on_sale=1&sort=discount'],
                ],
                'suggestions' => ['Mã giảm giá hôm nay', 'Chính sách giao hàng', 'Sản phẩm bán chạy'],
            ]);
            return;
        }

        // 4. Coupons / Vouchers intent (live from DB)
        if ($this->containsAny($norm, ['ma giam', 'voucher', 'khuyen mai', 'uu dai', 'coupon'])) {
            $activeCoupons = $this->coupons->getActiveCoupons();
            $sale = $this->products->paginate(['status' => 'active', 'on_sale' => true, 'in_stock' => true, 'sort' => 'discount'], 1, 3);

            $formattedCoupons = array_map(static function (array $c): array {
                $isPercent = ($c['type'] ?? '') === 'percent';
                $valueLabel = $isPercent
                    ? 'Giảm ' . rtrim(rtrim(number_format((float) $c['value'], 2, '.', ''), '0'), '.') . '%'
                    : 'Giảm ' . format_vnd((float) $c['value']);

                $conditions = [];
                if ((float) ($c['min_order_amount'] ?? 0) > 0) {
                    $conditions[] = 'Đơn từ ' . format_vnd((float) $c['min_order_amount']);
                } else {
                    $conditions[] = 'Mọi đơn hàng';
                }
                if ($isPercent && $c['max_discount_amount'] !== null) {
                    $conditions[] = 'Tối đa ' . format_vnd((float) $c['max_discount_amount']);
                }

                return [
                    'code' => (string) $c['code'],
                    'value_label' => $valueLabel,
                    'condition' => implode(' • ', $conditions),
                    'description' => (string) ($c['description'] ?? ''),
                ];
            }, $activeCoupons);

            $reply = $formattedCoupons !== []
                ? 'Hiện tại Aura Store có **' . count($formattedCoupons) . ' mã ưu đãi đang hoạt động**. Bấm **Sao chép** để dùng ngay ở bước thanh toán, kèm một số sản phẩm đang giảm sâu:'
                : 'Hiện tại chưa có mã giảm giá mới, nhưng bạn vẫn có thể săn các sản phẩm đang giảm trực tiếp dưới đây:';

            Response::json([
                'success' => true,
                'reply' => $reply,
                'products' => $this->formatProducts($sale['items']),
                'coupons' => $formattedCoupons,
                'actions' => [
                    ['label' => 'Xem tất cả sản phẩm giảm giá', 'url' => '/products?on_sale=1&sort=discount'],
                ],
                'suggestions' => ['Flash Sale hôm nay', 'Chính sách giao hàng', 'Tai nghe dưới 5 triệu'],
            ]);
            return;
        }

        // 5. Order tracking & Logged-in User Orders
        if ($this->containsAny($norm, ['don hang', 'tra cuu', 'kiem tra don', 'tinh trang don', 'don cua toi'])) {
            $user = current_user();
            if ($user !== null) {
                $recentOrders = array_slice($this->orders->findByUserId((int) $user['id']), 0, 3);
                if ($recentOrders !== []) {
                    $lines = ['Đây là các đơn hàng gần nhất của bạn:'];
                    $actions = [];
                    foreach ($recentOrders as $ord) {
                        $statusLabel = order_status_label((string) $ord['status']);
                        $lines[] = "• Đơn **#{$ord['id']}** — **{$statusLabel}** (" . format_vnd((float) $ord['total_amount']) . ')';
                        $actions[] = ['label' => "Chi tiết đơn #{$ord['id']}", 'url' => '/account/orders/' . (int) $ord['id']];
                    }
                    $actions[] = ['label' => 'Tất cả đơn của tôi', 'url' => '/account/orders'];

                    Response::json([
                        'success' => true,
                        'reply' => implode("\n", $lines),
                        'products' => [],
                        'coupons' => [],
                        'actions' => $actions,
                        'suggestions' => ['Chính sách bảo hành', 'Chính sách giao hàng', 'Mã giảm giá'],
                    ]);
                    return;
                }
            }

            Response::json([
                'success' => true,
                'reply' => 'Bạn có thể kiểm tra trạng thái đơn hàng nhanh bằng **Mã đơn hàng** và **Số điện thoại đặt hàng** tại trang Tra cứu đơn hàng.',
                'products' => [],
                'coupons' => [],
                'actions' => [
                    ['label' => 'Mở trang tra cứu đơn hàng', 'url' => '/track-order'],
                ],
                'suggestions' => ['Chính sách giao hàng', 'Chính sách bảo hành', 'Liên hệ hỗ trợ'],
            ]);
            return;
        }

        // 6. Warranty & Return policy
        if ($this->containsAny($norm, ['bao hanh', 'doi tra', 'serial', 'sua chua', 'loi san pham'])) {
            Response::json([
                'success' => true,
                'reply' => "Chính sách bảo hành chính hãng tại **Aura Store**:\n• **Bảo hành điện tử 24 tháng** theo số Serial\n• **1 đổi 1 trong 30 ngày** đầu nếu có lỗi nhà sản xuất\n• Kích hoạt và gửi yêu cầu bảo hành trực tuyến chỉ mất 30 giây.",
                'products' => [],
                'coupons' => [],
                'actions' => [
                    ['label' => 'Mở trang Bảo hành điện tử', 'url' => '/warranty'],
                    ['label' => 'Tra cứu đơn hàng', 'url' => '/track-order'],
                ],
                'suggestions' => ['Chính sách giao hàng', 'Liên hệ hỗ trợ', 'Sản phẩm bán chạy'],
            ]);
            return;
        }

        // 7. Shipping & Payment policy
        if ($this->containsAny($norm, ['giao hang', 'ship', 'van chuyen', 'vietqr', 'thanh toan', 'cod', 'freeship'])) {
            Response::json([
                'success' => true,
                'reply' => "Thông tin giao hàng & thanh toán tại **Aura Store**:\n• **Miễn phí giao hàng nội thành** cho đơn từ **2.000.000 ₫** (dưới 2 triệu: 25.000 ₫)\n• Ngoại thành: **35.000 ₫** • Liên tỉnh toàn quốc: **45.000 ₫**\n• Hỗ trợ **COD**, **Ví điện tử** và **chuyển khoản quét mã VietQR** tự động.",
                'products' => [],
                'coupons' => [],
                'actions' => [
                    ['label' => 'Xem giỏ hàng', 'url' => '/cart'],
                ],
                'suggestions' => ['Mã giảm giá hôm nay', 'Flash Sale hôm nay', 'Chính sách bảo hành'],
            ]);
            return;
        }

        // 8. Contact / Support info
        if ($this->containsAny($norm, ['lien he', 'hotline', 'dia chi', 'ho tro', 'cua hang', 'nhan vien', 'tu van vien'])) {
            Response::json([
                'success' => true,
                'reply' => "Đội ngũ CSKH **Aura Store** luôn sẵn sàng hỗ trợ bạn:\n• Hotline: **1900 6868** (8:00 - 22:00 mỗi ngày)\n• Email: **support@aurastore.vn**\n• Showroom: **Quận 1, TP.HCM & Cầu Giấy, Hà Nội**\nBạn cũng có thể đặt câu hỏi trực tiếp trong mục Hỏi & Đáp của từng sản phẩm.",
                'products' => [],
                'coupons' => [],
                'actions' => [
                    ['label' => 'Xem cửa hàng sản phẩm', 'url' => '/products'],
                    ['label' => 'Tra cứu bảo hành', 'url' => '/warranty'],
                ],
                'suggestions' => ['Sản phẩm bán chạy', 'Mã giảm giá', 'Chính sách giao hàng'],
            ]);
            return;
        }

        // 9. Parse budget, category, sort, and use-case intents
        [$minPrice, $maxPrice] = $this->parseBudget($norm);
        [$categoryId, $categoryLabel, $categorySlug] = $this->detectCategory($norm);
        $sort = $this->detectSort($norm);

        // Use-case / Persona detection when no explicit category
        $useCaseText = '';
        if ($categoryId === null) {
            if ($this->containsAny($norm, ['goc lam viec', 'van phong', 'hoc tap', 'sinh vien', 'setup', 'ban lam viec'])) {
                $useCaseText = ' cho **học tập & làm việc hiệu quả**';
                $matched = $this->findBySlugsOrFallback([
                    'laptop-aurabook-air-14-m3',
                    'man-hinh-auraview-27-4k',
                    'ban-phim-co-aurakey-75-wireless',
                    'chuot-khong-day-auramouse-ergo',
                    'gia-do-laptop-nhom-ergostand',
                ], $minPrice, $maxPrice, 3);

                Response::json([
                    'success' => true,
                    'reply' => $matched !== []
                        ? "Mình gợi ý các thiết bị lý tưởng{$useCaseText}" . $this->formatBudgetPhrase($minPrice, $maxPrice) . ':'
                        : 'Chưa có thiết bị góc làm việc trong mức ngân sách này. Bạn thử điều chỉnh nhẹ ngân sách ở tab **Chọn theo nhu cầu** nhé!',
                    'products' => $this->formatProducts($matched),
                    'coupons' => [],
                    'actions' => [
                        ['label' => 'Xem danh mục Laptop', 'url' => '/products?category=laptop-may-tinh'],
                        ['label' => 'Xem Phụ kiện công nghệ', 'url' => '/products?category=phu-kien-cong-nghe'],
                    ],
                    'suggestions' => ['Phụ kiện dưới 2 triệu', 'Mã giảm giá', 'So sánh sản phẩm'],
                ]);
                return;
            }

            if ($this->containsAny($norm, ['the thao', 'chay bo', 'tap gym', 'suc khoe', 'theo doi nhip tim'])) {
                $cat = $this->categories->findBySlug('dong-ho-thong-minh');
                if ($cat !== null) {
                    $categoryId = (int) $cat['id'];
                    $categoryLabel = (string) $cat['name'];
                    $categorySlug = (string) $cat['slug'];
                    $useCaseText = ' phù hợp **thể thao & theo dõi sức khỏe**';
                }
            } elseif ($this->containsAny($norm, ['qua tang', 'tang ban', 'tang nguoi yeu', 'sinh nhat'])) {
                $useCaseText = ' rất được ưa chuộng để làm **quà tặng công nghệ**';
                if ($maxPrice === null && $minPrice === null) {
                    $maxPrice = 2_500_000;
                }
                $sort = 'discount';
            }
        }

        // Comparison intent
        if ($this->containsAny($norm, ['so sanh', 'nen mua', 'chon cai nao', 'khac nhau'])) {
            $filters = [
                'status' => 'active',
                'category_id' => $categoryId,
                'min_price' => $minPrice,
                'max_price' => $maxPrice,
                'in_stock' => true,
                'sort' => 'discount',
            ];
            $items = $this->products->paginate($filters, 1, 3)['items'];
            if (count($items) >= 2) {
                $lines = ['Mình tóm tắt nhanh điểm nổi bật để bạn dễ so sánh:'];
                foreach ($items as $p) {
                    $eff = $p['discount_price'] !== null ? (float) $p['discount_price'] : (float) $p['price'];
                    $lines[] = "• **{$p['name']}**: **" . format_vnd($eff) . "** (còn {$p['stock_quantity']} sp)";
                }
                $lines[] = "\nBạn có thể mở trang **So sánh chi tiết** để xem đầy đủ thông số cạnh nhau!";

                Response::json([
                    'success' => true,
                    'reply' => implode("\n", $lines),
                    'products' => $this->formatProducts($items),
                    'coupons' => [],
                    'actions' => [
                        ['label' => 'Mở bảng so sánh sản phẩm', 'url' => '/compare'],
                    ],
                    'suggestions' => ['Mã giảm giá hôm nay', 'Tai nghe dưới 5 triệu', 'Flash Sale hôm nay'],
                ]);
                return;
            }
        }

        // Determine keyword only when query isn't purely category/budget/sort/generic
        $isGenericQuery = $this->containsAny($norm, [
            'ban chay', 'goi y', 'noi bat', 'hot', 'tu van', 'san pham', 'tat ca', 're nhat', 'cao cap', 'moi nhat',
        ]);
        $keyword = ($categoryId === null && $minPrice === null && $maxPrice === null && !$isGenericQuery)
            ? $rawMessage
            : '';

        $filters = [
            'status' => 'active',
            'category_id' => $categoryId,
            'search' => $keyword !== '' ? $keyword : null,
            'min_price' => $minPrice,
            'max_price' => $maxPrice,
            'in_stock' => true,
            'sort' => $sort,
        ];

        $result = $this->products->paginate($filters, 1, 4);
        $items = $result['items'];
        $total = $result['total'];

        // Smart fallback if keyword search returned empty
        if ($items === [] && $keyword !== '') {
            $fallback = $this->products->paginate(['status' => 'active', 'in_stock' => true, 'sort' => 'discount'], 1, 3);
            Response::json([
                'success' => true,
                'reply' => "Mình chưa tìm thấy sản phẩm khớp chính xác với **\"{$rawMessage}\"**. Bạn có thể thử tìm theo danh mục/ngân sách ở tab **Chọn theo nhu cầu**, hoặc tham khảo các mẫu đang có ưu đãi tốt nhất:",
                'products' => $this->formatProducts($fallback['items']),
                'coupons' => [],
                'actions' => [
                    ['label' => 'Khám phá toàn bộ cửa hàng', 'url' => '/products'],
                ],
                'suggestions' => ['Tai nghe dưới 5 triệu', 'Laptop làm việc', 'Phụ kiện dưới 2 triệu', 'Flash Sale hôm nay'],
            ]);
            return;
        }

        $budgetPhrase = $this->formatBudgetPhrase($minPrice, $maxPrice);
        $catPhrase = $categoryLabel !== '' ? " thuộc nhóm **{$categoryLabel}**" : '';

        if ($items !== []) {
            $reply = "Mình đã tìm thấy **{$total} sản phẩm** phù hợp{$catPhrase}{$useCaseText}{$budgetPhrase}. Dưới đây là " . count($items) . ' lựa chọn nổi bật nhất đang sẵn hàng:';
        } else {
            $reply = "Hiện chưa có sản phẩm{$catPhrase}{$budgetPhrase} trong kho. Bạn thử mở rộng ngân sách hoặc xem toàn bộ danh mục nhé!";
        }

        $catalogParams = array_filter([
            'category' => $categorySlug !== '' ? $categorySlug : null,
            'min_price' => $minPrice !== null ? (int) $minPrice : null,
            'max_price' => $maxPrice !== null ? (int) $maxPrice : null,
            'sort' => $sort,
        ], static fn (mixed $v): bool => $v !== null);

        $actions = [];
        if ($total > count($items) || $items === []) {
            $queryStr = $catalogParams !== [] ? '?' . http_build_query($catalogParams) : '';
            $actions[] = ['label' => 'Xem tất cả kết quả trong cửa hàng', 'url' => '/products' . $queryStr];
        }

        Response::json([
            'success' => true,
            'reply' => $reply,
            'products' => $this->formatProducts($items),
            'coupons' => [],
            'actions' => $actions,
            'suggestions' => ['Mã giảm giá hôm nay', 'Flash Sale hôm nay', 'Chính sách bảo hành'],
        ]);
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function handleQuickFinder(array $payload): void
    {
        $categoryId = isset($payload['category_id']) && (int) $payload['category_id'] > 0
            ? (int) $payload['category_id']
            : null;
        $budgetKey = (string) ($payload['budget'] ?? 'all');
        $sort = (string) ($payload['sort'] ?? 'discount');
        if (!in_array($sort, ['discount', 'newest', 'price_asc', 'price_desc'], true)) {
            $sort = 'discount';
        }

        [$minPrice, $maxPrice, $budgetLabel] = match ($budgetKey) {
            'under_1m' => [null, 1_000_000.0, 'dưới 1 triệu'],
            '1m_3m' => [1_000_000.0, 3_000_000.0, 'từ 1 - 3 triệu'],
            '3m_7m' => [3_000_000.0, 7_000_000.0, 'từ 3 - 7 triệu'],
            '7m_15m' => [7_000_000.0, 15_000_000.0, 'từ 7 - 15 triệu'],
            'over_15m' => [15_000_000.0, null, 'trên 15 triệu'],
            default => [null, null, 'mọi mức ngân sách'],
        };

        $categoryLabel = 'tất cả danh mục';
        $categorySlug = '';
        if ($categoryId !== null) {
            $cat = $this->categories->findById($categoryId);
            if ($cat !== null) {
                $categoryLabel = (string) $cat['name'];
                $categorySlug = (string) $cat['slug'];
            } else {
                $categoryId = null;
            }
        }

        $filters = [
            'status' => 'active',
            'category_id' => $categoryId,
            'min_price' => $minPrice,
            'max_price' => $maxPrice,
            'in_stock' => true,
            'sort' => $sort,
        ];

        $result = $this->products->paginate($filters, 1, 4);
        $items = $result['items'];
        $total = $result['total'];

        $catalogParams = array_filter([
            'category' => $categorySlug !== '' ? $categorySlug : null,
            'min_price' => $minPrice !== null ? (int) $minPrice : null,
            'max_price' => $maxPrice !== null ? (int) $maxPrice : null,
            'sort' => $sort,
        ], static fn (mixed $v): bool => $v !== null);
        $catalogUrl = '/products' . ($catalogParams !== [] ? '?' . http_build_query($catalogParams) : '');

        if ($items !== []) {
            $reply = "Kết quả lọc nhanh cho **{$categoryLabel}** ({$budgetLabel}): tìm thấy **{$total} sản phẩm** đang sẵn hàng. Bạn có thể bấm **+ Thêm giỏ** ngay bên dưới!";
        } else {
            $reply = "Không có sản phẩm nào khớp **{$categoryLabel}** trong khoảng **{$budgetLabel}**. Bạn thử mở rộng mức giá hoặc xem danh mục khác nhé!";
        }

        Response::json([
            'success' => true,
            'reply' => $reply,
            'products' => $this->formatProducts($items),
            'coupons' => [],
            'actions' => [
                ['label' => 'Xem tất cả kết quả phù hợp', 'url' => $catalogUrl],
            ],
            'suggestions' => ['Mã giảm giá hôm nay', 'So sánh sản phẩm', 'Chính sách bảo hành'],
        ]);
    }

    /**
     * @param array<int, string> $slugs
     * @return array<int, array<string, mixed>>
     */
    private function findBySlugsOrFallback(array $slugs, ?float $minPrice, ?float $maxPrice, int $limit): array
    {
        $matched = [];
        foreach ($slugs as $slug) {
            $product = $this->products->findBySlug($slug);
            if ($product === null || ($product['status'] ?? '') !== 'active' || (int) $product['stock_quantity'] <= 0) {
                continue;
            }
            $effective = $product['discount_price'] !== null ? (float) $product['discount_price'] : (float) $product['price'];
            if ($minPrice !== null && $effective < $minPrice) {
                continue;
            }
            if ($maxPrice !== null && $effective > $maxPrice) {
                continue;
            }
            $matched[] = $product;
            if (count($matched) >= $limit) {
                break;
            }
        }

        return $matched;
    }

    /**
     * @return array{0: ?float, 1: ?float}
     */
    private function parseBudget(string $norm): array
    {
        $minPrice = null;
        $maxPrice = null;

        if (preg_match('/(?:tu)\s*(\d+(?:[.,]\d+)?)\s*(?:den|-|toi)\s*(\d+(?:[.,]\d+)?)\s*(trieu|tr)\b/u', $norm, $m) === 1) {
            $minPrice = (float) str_replace(',', '.', $m[1]) * 1_000_000;
            $maxPrice = (float) str_replace(',', '.', $m[2]) * 1_000_000;
        } elseif (preg_match('/(?:tu)\s*(\d+)\s*(?:den|-|toi)\s*(\d+)\s*k\b/u', $norm, $m) === 1) {
            $minPrice = (float) $m[1] * 1_000;
            $maxPrice = (float) $m[2] * 1_000;
        } elseif (preg_match('/(?:khoang|tam)\s*(\d+(?:[.,]\d+)?)\s*(trieu|tr)\b/u', $norm, $m) === 1) {
            $target = (float) str_replace(',', '.', $m[1]) * 1_000_000;
            $minPrice = max(0.0, $target * 0.75);
            $maxPrice = $target * 1.25;
        } elseif (preg_match('/(?:tren|tu)\s*(\d+(?:[.,]\d+)?)\s*(trieu|tr)\b/u', $norm, $m) === 1) {
            $minPrice = (float) str_replace(',', '.', $m[1]) * 1_000_000;
        } elseif (preg_match('/(\d+(?:[.,]\d+)?)\s*(trieu|tr)\b/u', $norm, $m) === 1) {
            $maxPrice = (float) str_replace(',', '.', $m[1]) * 1_000_000;
        } elseif (preg_match('/(\d+)\s*k\b/u', $norm, $m) === 1) {
            $maxPrice = (float) $m[1] * 1_000;
        }

        if ($minPrice !== null && $maxPrice !== null && $minPrice > $maxPrice) {
            [$minPrice, $maxPrice] = [$maxPrice, $minPrice];
        }

        return [$minPrice, $maxPrice];
    }

    /**
     * @return array{0: ?int, 1: string, 2: string}
     */
    private function detectCategory(string $norm): array
    {
        $slugMap = [
            'am-thanh-tai-nghe' => ['tai nghe', 'loa', 'am thanh', 'anc', 'pods', 'bluetooth', 'nghe nhac'],
            'laptop-may-tinh' => ['laptop', 'may tinh', 'man hinh', 'aurabook', 'auraview', 'gia do', 'stand'],
            'dong-ho-thong-minh' => ['dong ho', 'watch', 'vong deo', 'fit band', 'smartwatch'],
            'phu-kien-cong-nghe' => ['ban phim', 'chuot', 'cu sac', 'sac nhanh', 'gan', 'phu kien', 'keyboard', 'mouse'],
            'nha-thong-minh' => ['den ban', 'den thong minh', 'nha thong minh', 'auralamp', 'smart home'],
        ];

        $matchedSlug = '';
        foreach ($slugMap as $slug => $keywords) {
            if ($this->containsAny($norm, $keywords)) {
                $matchedSlug = $slug;
                break;
            }
        }

        if ($matchedSlug !== '') {
            $cat = $this->categories->findBySlug($matchedSlug);
            if ($cat !== null) {
                return [(int) $cat['id'], (string) $cat['name'], (string) $cat['slug']];
            }
        }

        // Dynamic fallback against any newly added DB categories
        foreach ($this->categories->all() as $cat) {
            $catNorm = $this->normalizeText((string) $cat['name']);
            if ($catNorm !== '' && str_contains($norm, $catNorm)) {
                return [(int) $cat['id'], (string) $cat['name'], (string) $cat['slug']];
            }
        }

        return [null, '', ''];
    }

    private function detectSort(string $norm): string
    {
        if ($this->containsAny($norm, ['re nhat', 'gia re', 'gia thap', 'tiet kiem'])) {
            return 'price_asc';
        }
        if ($this->containsAny($norm, ['cao cap', 'xin nhat', 'dat nhat', 'flagship'])) {
            return 'price_desc';
        }
        if ($this->containsAny($norm, ['ban chay', 'noi bat', 'giam gia', 'tot nhat', 'hot'])) {
            return 'discount';
        }

        return 'newest';
    }

    private function formatBudgetPhrase(?float $minPrice, ?float $maxPrice): string
    {
        if ($minPrice !== null && $maxPrice !== null) {
            return ' từ **' . format_vnd($minPrice) . '** đến **' . format_vnd($maxPrice) . '**';
        }
        if ($maxPrice !== null) {
            return ' dưới **' . format_vnd($maxPrice) . '**';
        }
        if ($minPrice !== null) {
            return ' từ **' . format_vnd($minPrice) . '** trở lên';
        }

        return '';
    }

    /**
     * @param array<int, string> $needles
     */
    private function containsAny(string $haystack, array $needles): bool
    {
        foreach ($needles as $needle) {
            if ($needle !== '' && str_contains($haystack, $needle)) {
                return true;
            }
        }

        return false;
    }

    private function normalizeText(string $text): string
    {
        $map = [
            'à'=>'a','á'=>'a','ạ'=>'a','ả'=>'a','ã'=>'a','â'=>'a','ầ'=>'a','ấ'=>'a','ậ'=>'a','ẩ'=>'a','ẫ'=>'a','ă'=>'a','ằ'=>'a','ắ'=>'a','ặ'=>'a','ẳ'=>'a','ẵ'=>'a',
            'è'=>'e','é'=>'e','ẹ'=>'e','ẻ'=>'e','ẽ'=>'e','ê'=>'e','ề'=>'e','ế'=>'e','ệ'=>'e','ể'=>'e','ễ'=>'e',
            'ì'=>'i','í'=>'i','ị'=>'i','ỉ'=>'i','ĩ'=>'i',
            'ò'=>'o','ó'=>'o','ọ'=>'o','ỏ'=>'o','õ'=>'o','ô'=>'o','ồ'=>'o','ố'=>'o','ộ'=>'o','ổ'=>'o','ỗ'=>'o','ơ'=>'o','ờ'=>'o','ớ'=>'o','ợ'=>'o','ở'=>'o','ỡ'=>'o',
            'ù'=>'u','ú'=>'u','ụ'=>'u','ủ'=>'u','ũ'=>'u','ư'=>'u','ừ'=>'u','ứ'=>'u','ự'=>'u','ử'=>'u','ữ'=>'u',
            'ỳ'=>'y','ý'=>'y','ỵ'=>'y','ỷ'=>'y','ỹ'=>'y',
            'đ'=>'d',
        ];
        $lower = mb_strtolower(trim($text), 'UTF-8');
        $ascii = strtr($lower, $map);
        $clean = preg_replace('/\s+/', ' ', $ascii);

        return trim((string) $clean);
    }

    /**
     * @param array<int, array<string, mixed>> $items
     * @return array<int, array<string, mixed>>
     */
    private function formatProducts(array $items): array
    {
        return array_map(static function (array $p): array {
            $orig = (float) $p['price'];
            $hasDiscount = $p['discount_price'] !== null && (float) $p['discount_price'] < $orig;
            $effective = $hasDiscount ? (float) $p['discount_price'] : $orig;
            $discountPct = $hasDiscount && $orig > 0
                ? (int) round((($orig - $effective) / $orig) * 100)
                : 0;

            return [
                'id' => (int) $p['id'],
                'name' => (string) $p['name'],
                'slug' => (string) $p['slug'],
                'category_name' => (string) ($p['category_name'] ?? ''),
                'image_url' => (string) ($p['image_url'] ?: '/assets/images/products/placeholder.svg'),
                'price_formatted' => format_vnd($effective),
                'original_price_formatted' => $hasDiscount ? format_vnd($orig) : null,
                'discount_percent' => $discountPct,
                'stock_quantity' => (int) ($p['stock_quantity'] ?? 0),
                'url' => '/products/' . $p['slug'],
            ];
        }, $items);
    }
}
