<?php

declare(strict_types=1);

// PSR-4 Autoloader for App\ and Config\
spl_autoload_register(static function (string $class): void {
    $prefixes = [
        'App\\' => __DIR__ . '/../src/',
        'Config\\' => __DIR__ . '/../config/',
    ];

    foreach ($prefixes as $prefix => $baseDir) {
        if (!str_starts_with($class, $prefix)) {
            continue;
        }

        $relativeClass = substr($class, strlen($prefix));
        $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';
        if (is_file($file)) {
            require_once $file;
        }
        return;
    }
});

require_once __DIR__ . '/../src/Core/Helpers.php';
require_once __DIR__ . '/../config/database.php';

use App\Controllers\AccountController;
use App\Controllers\Admin\BannerController as AdminBannerController;
use App\Controllers\Admin\BlogController as AdminBlogController;
use App\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Controllers\Admin\CouponController as AdminCouponController;
use App\Controllers\Admin\CustomerController as AdminCustomerController;
use App\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Controllers\Admin\FlashSaleController as AdminFlashSaleController;
use App\Controllers\Admin\OrderController as AdminOrderController;
use App\Controllers\Admin\ProductController as AdminProductController;
use App\Controllers\Admin\QuestionController as AdminQuestionController;
use App\Controllers\Admin\ReviewController as AdminReviewController;
use App\Controllers\Admin\WarrantyController as AdminWarrantyController;
use App\Controllers\AssistantController;
use App\Controllers\AuthController;
use App\Controllers\BlogController;
use App\Controllers\CartController;
use App\Controllers\CheckoutController;
use App\Controllers\CompareController;
use App\Controllers\CouponController;
use App\Controllers\HomeController;
use App\Controllers\NotificationController;
use App\Controllers\OrderTrackingController;
use App\Controllers\ProductController;
use App\Controllers\QuestionController;
use App\Controllers\ReviewController;
use App\Controllers\WarrantyController;
use App\Controllers\WishlistController;
use App\Core\Env;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Core\Session;
use App\Middlewares\AdminMiddleware;
use App\Middlewares\AuthMiddleware;
use App\Middlewares\CsrfMiddleware;
use App\Repositories\AddressRepository;
use App\Repositories\BannerRepository;
use App\Repositories\BlogRepository;
use App\Repositories\CategoryRepository;
use App\Repositories\CouponRepository;
use App\Repositories\FlashSaleRepository;
use App\Repositories\NotificationRepository;
use App\Repositories\OrderRepository;
use App\Repositories\ProductImageRepository;
use App\Repositories\ProductRepository;
use App\Repositories\ProductVariantRepository;
use App\Repositories\QuestionRepository;
use App\Repositories\ReviewRepository;
use App\Repositories\UserRepository;
use App\Repositories\WarrantyRepository;
use App\Repositories\WishlistRepository;
use App\Services\AccountService;
use App\Services\AuthService;
use App\Services\CartService;
use App\Services\CategoryService;
use App\Services\CouponService;
use App\Services\NotificationService;
use App\Services\OrderService;
use App\Services\ProductService;
use App\Services\QuestionService;
use App\Services\ReviewService;
use App\Services\ShippingService;
use App\Services\UploadService;
use App\Services\WarrantyService;
use App\Services\WishlistService;
use Config\Database;

Env::load(__DIR__ . '/../.env');
$appConfig = require __DIR__ . '/../config/app.php';

if ($appConfig['debug']) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(0);
    ini_set('display_errors', '0');
}

Session::start($appConfig['session_name'], $appConfig['session_lifetime']);

// Security headers
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');

try {
    $pdo = Database::getConnection();

    // Repositories
    $userRepo = new UserRepository($pdo);
    $categoryRepo = new CategoryRepository($pdo);
    $productRepo = new ProductRepository($pdo);
    $variantRepo = new ProductVariantRepository($pdo);
    $imageRepo = new ProductImageRepository($pdo);
    $orderRepo = new OrderRepository($pdo);
    $couponRepo = new CouponRepository($pdo);
    $wishlistRepo = new WishlistRepository($pdo);
    $reviewRepo = new ReviewRepository($pdo);
    $addressRepo = new AddressRepository($pdo);
    $notificationRepo = new NotificationRepository($pdo);
    $warrantyRepo = new WarrantyRepository($pdo);
    $questionRepo = new QuestionRepository($pdo);
    $bannerRepo = new BannerRepository($pdo);
    $flashSaleRepo = new FlashSaleRepository($pdo);
    $blogRepo = new BlogRepository($pdo);

    // Services
    $authService = new AuthService($userRepo);
    $shippingService = new ShippingService();
    $uploadService = new UploadService();
    $notificationService = new NotificationService($notificationRepo);
    $categoryService = new CategoryService($categoryRepo);
    $couponService = new CouponService($couponRepo);
    $accountService = new AccountService($userRepo, $addressRepo, $shippingService);
    $productService = new ProductService($productRepo, $categoryRepo, $reviewRepo, $variantRepo, $imageRepo);
    $cartService = new CartService($productRepo, $variantRepo);
    $wishlistService = new WishlistService($wishlistRepo, $productRepo, $reviewRepo);
    $reviewService = new ReviewService($reviewRepo, $productRepo);
    $questionService = new QuestionService($questionRepo, $productRepo, $notificationService);
    $warrantyService = new WarrantyService($warrantyRepo, $productRepo, $notificationService);
    $orderService = new OrderService($orderRepo, $productRepo, $variantRepo, $userRepo, $cartService, $couponService, $shippingService, $notificationService);

    // Share navigation counters cleanly with all layouts
    $currentUser = current_user();
    $currentUserId = $currentUser !== null ? (int) $currentUser['id'] : null;
    Response::share('sharedWishlistCount', count($wishlistService->getProductIds($currentUserId)));
    Response::share('sharedCartCount', $cartService->getTotalQuantity());
    Response::share('sharedUnreadNotifCount', $notificationService->countUnread($currentUserId));

    // Controllers
    $homeController = new HomeController($productService, $wishlistService, $bannerRepo, $flashSaleRepo, $blogRepo);
    $productController = new ProductController($productService, $wishlistService, $questionService);
    $compareController = new CompareController($productService);
    $cartController = new CartController($cartService, $couponService);
    $couponController = new CouponController($couponService, $cartService, $shippingService);
    $wishlistController = new WishlistController($wishlistService);
    $reviewController = new ReviewController($reviewService);
    $questionController = new QuestionController($questionService);
    $warrantyController = new WarrantyController($warrantyService, $productRepo);
    $blogController = new BlogController($blogRepo);
    $assistantController = new AssistantController($productRepo, $categoryRepo, $couponRepo, $flashSaleRepo, $orderRepo);
    $notificationController = new NotificationController($notificationService);
    $orderTrackingController = new OrderTrackingController($orderService);
    $checkoutController = new CheckoutController($cartService, $orderService, $couponService, $shippingService, $accountService);
    $authController = new AuthController($authService);
    $accountController = new AccountController($orderService, $accountService, $shippingService);

    $adminDashboardController = new AdminDashboardController($orderService);
    $adminProductController = new AdminProductController($productService, $uploadService);
    $adminCategoryController = new AdminCategoryController($categoryService);
    $adminCouponController = new AdminCouponController($couponService);
    $adminReviewController = new AdminReviewController($reviewService);
    $adminOrderController = new AdminOrderController($orderService);
    $adminCustomerController = new AdminCustomerController($userRepo, $notificationService);
    $adminWarrantyController = new AdminWarrantyController($warrantyService, $productRepo);
    $adminQuestionController = new AdminQuestionController($questionService);
    $adminBannerController = new AdminBannerController($bannerRepo);
    $adminFlashSaleController = new AdminFlashSaleController($flashSaleRepo, $productRepo);
    $adminBlogController = new AdminBlogController($blogRepo, $productRepo);

    // Middlewares
    $csrf = new CsrfMiddleware();
    $auth = new AuthMiddleware();
    $admin = new AdminMiddleware();

    $router = new Router();

    // Storefront routes
    $router->get('/', [$homeController, 'index']);
    $router->get('/products', [$productController, 'index']);
    $router->get('/products/{slug}', [$productController, 'show']);
    $router->get('/compare', [$compareController, 'index']);
    $router->get('/wishlist', [$wishlistController, 'index']);
    $router->get('/track-order', [$orderTrackingController, 'show']);
    $router->get('/warranty', [$warrantyController, 'index']);
    $router->post('/warranty/activate', [$warrantyController, 'activate'], [$csrf]);
    $router->post('/warranty/claim', [$warrantyController, 'claim'], [$csrf]);
    $router->get('/blog', [$blogController, 'index']);
    $router->get('/blog/{slug}', [$blogController, 'show']);

    // AJAX / JSON API routes
    $router->get('/api/products/search', [$productController, 'liveSearchApi']);
    $router->get('/api/products/{slug}', [$productController, 'quickViewApi']);
    $router->get('/api/compare', [$compareController, 'api']);
    $router->get('/api/cart', [$cartController, 'summaryApi']);
    $router->post('/api/cart/add', [$cartController, 'addApi'], [$csrf]);
    $router->post('/api/cart/add-bundle', [$cartController, 'addBundleApi'], [$csrf]);
    $router->post('/api/cart/update', [$cartController, 'updateApi'], [$csrf]);
    $router->post('/api/cart/remove', [$cartController, 'removeApi'], [$csrf]);
    $router->post('/api/coupon/apply', [$couponController, 'applyApi'], [$csrf]);
    $router->post('/api/coupon/remove', [$couponController, 'removeApi'], [$csrf]);
    $router->get('/api/shipping/quote', [$couponController, 'shippingQuoteApi']);
    $router->post('/api/wishlist/toggle', [$wishlistController, 'toggleApi'], [$csrf]);
    $router->post('/api/products/{id}/reviews', [$reviewController, 'storeApi'], [$csrf]);
    $router->post('/api/products/{id}/questions', [$questionController, 'storeApi'], [$csrf]);
    $router->get('/api/assistant/bootstrap', [$assistantController, 'bootstrapApi']);
    $router->post('/api/assistant/recommend', [$assistantController, 'recommendApi'], [$csrf]);
    $router->get('/api/notifications', [$notificationController, 'listApi'], [$auth]);
    $router->post('/api/notifications/read-all', [$notificationController, 'markAllReadApi'], [$auth, $csrf]);

    // Cart & Checkout routes
    $router->get('/cart', [$cartController, 'index']);
    $router->get('/checkout', [$checkoutController, 'show']);
    $router->post('/checkout', [$checkoutController, 'store'], [$csrf]);
    $router->get('/checkout/success', [$checkoutController, 'success']);

    // Authentication routes
    $router->get('/login', [$authController, 'showLogin']);
    $router->post('/login', [$authController, 'login'], [$csrf]);
    $router->get('/register', [$authController, 'showRegister']);
    $router->post('/register', [$authController, 'register'], [$csrf]);
    $router->post('/logout', [$authController, 'logout'], [$csrf]);

    // Customer account routes
    $router->get('/account/profile', [$accountController, 'profile'], [$auth]);
    $router->post('/account/profile', [$accountController, 'updateProfile'], [$auth, $csrf]);
    $router->post('/account/password', [$accountController, 'updatePassword'], [$auth, $csrf]);
    $router->post('/account/addresses', [$accountController, 'storeAddress'], [$auth, $csrf]);
    $router->post('/account/addresses/{id}/default', [$accountController, 'setDefaultAddress'], [$auth, $csrf]);
    $router->post('/account/addresses/{id}/delete', [$accountController, 'deleteAddress'], [$auth, $csrf]);
    $router->get('/account/orders', [$accountController, 'orders'], [$auth]);
    $router->get('/account/orders/{id}', [$accountController, 'orderDetail'], [$auth]);
    $router->post('/account/orders/{id}/cancel', [$accountController, 'cancelOrder'], [$auth, $csrf]);
    $router->get('/account/orders/{id}/invoice', [$accountController, 'invoice'], [$auth]);

    // Admin routes
    $router->get('/admin', [$adminDashboardController, 'index'], [$admin]);
    $router->get('/admin/products', [$adminProductController, 'index'], [$admin]);
    $router->get('/admin/products/create', [$adminProductController, 'create'], [$admin]);
    $router->post('/admin/products', [$adminProductController, 'store'], [$admin, $csrf]);
    $router->get('/admin/products/{id}/edit', [$adminProductController, 'edit'], [$admin]);
    $router->post('/admin/products/{id}/update', [$adminProductController, 'update'], [$admin, $csrf]);
    $router->post('/api/admin/products/{id}/quick-update', [$adminProductController, 'quickUpdateApi'], [$admin, $csrf]);
    $router->post('/admin/products/{id}/delete', [$adminProductController, 'delete'], [$admin, $csrf]);

    $router->get('/admin/categories', [$adminCategoryController, 'index'], [$admin]);
    $router->post('/admin/categories', [$adminCategoryController, 'store'], [$admin, $csrf]);
    $router->post('/admin/categories/{id}/update', [$adminCategoryController, 'update'], [$admin, $csrf]);
    $router->post('/admin/categories/{id}/delete', [$adminCategoryController, 'delete'], [$admin, $csrf]);

    $router->get('/admin/coupons', [$adminCouponController, 'index'], [$admin]);
    $router->post('/admin/coupons', [$adminCouponController, 'store'], [$admin, $csrf]);
    $router->post('/admin/coupons/{id}/toggle', [$adminCouponController, 'toggle'], [$admin, $csrf]);
    $router->post('/admin/coupons/{id}/delete', [$adminCouponController, 'delete'], [$admin, $csrf]);

    $router->get('/admin/reviews', [$adminReviewController, 'index'], [$admin]);
    $router->post('/admin/reviews/{id}/toggle', [$adminReviewController, 'toggle'], [$admin, $csrf]);
    $router->post('/admin/reviews/{id}/reply', [$adminReviewController, 'reply'], [$admin, $csrf]);
    $router->post('/admin/reviews/{id}/delete', [$adminReviewController, 'delete'], [$admin, $csrf]);

    $router->get('/admin/orders', [$adminOrderController, 'index'], [$admin]);
    $router->get('/admin/orders/export', [$adminOrderController, 'exportCsv'], [$admin]);
    $router->get('/admin/orders/{id}', [$adminOrderController, 'show'], [$admin]);
    $router->post('/admin/orders/{id}/status', [$adminOrderController, 'updateStatus'], [$admin, $csrf]);

    $router->get('/admin/customers', [$adminCustomerController, 'index'], [$admin]);
    $router->post('/admin/customers/{id}/toggle-active', [$adminCustomerController, 'toggleActive'], [$admin, $csrf]);
    $router->post('/admin/customers/{id}/points', [$adminCustomerController, 'adjustPoints'], [$admin, $csrf]);
    $router->post('/admin/customers/{id}/role', [$adminCustomerController, 'updateRole'], [$admin, $csrf]);

    $router->get('/admin/warranties', [$adminWarrantyController, 'index'], [$admin]);
    $router->post('/admin/warranties', [$adminWarrantyController, 'store'], [$admin, $csrf]);
    $router->post('/admin/warranties/{id}/status', [$adminWarrantyController, 'updateStatus'], [$admin, $csrf]);
    $router->post('/admin/warranties/{id}/delete', [$adminWarrantyController, 'delete'], [$admin, $csrf]);

    $router->get('/admin/questions', [$adminQuestionController, 'index'], [$admin]);
    $router->post('/admin/questions/{id}/reply', [$adminQuestionController, 'reply'], [$admin, $csrf]);
    $router->post('/admin/questions/{id}/toggle', [$adminQuestionController, 'toggle'], [$admin, $csrf]);
    $router->post('/admin/questions/{id}/delete', [$adminQuestionController, 'delete'], [$admin, $csrf]);

    $router->get('/admin/banners', [$adminBannerController, 'index'], [$admin]);
    $router->post('/admin/banners', [$adminBannerController, 'store'], [$admin, $csrf]);
    $router->post('/admin/banners/{id}/toggle', [$adminBannerController, 'toggle'], [$admin, $csrf]);
    $router->post('/admin/banners/{id}/delete', [$adminBannerController, 'delete'], [$admin, $csrf]);

    $router->get('/admin/flash-sales', [$adminFlashSaleController, 'index'], [$admin]);
    $router->post('/admin/flash-sales', [$adminFlashSaleController, 'store'], [$admin, $csrf]);
    $router->post('/admin/flash-sales/{id}/items', [$adminFlashSaleController, 'addItem'], [$admin, $csrf]);
    $router->post('/admin/flash-sales/items/{itemId}/delete', [$adminFlashSaleController, 'removeItem'], [$admin, $csrf]);
    $router->post('/admin/flash-sales/{id}/toggle', [$adminFlashSaleController, 'toggle'], [$admin, $csrf]);
    $router->post('/admin/flash-sales/{id}/delete', [$adminFlashSaleController, 'delete'], [$admin, $csrf]);

    $router->get('/admin/blog', [$adminBlogController, 'index'], [$admin]);
    $router->post('/admin/blog', [$adminBlogController, 'store'], [$admin, $csrf]);
    $router->post('/admin/blog/{id}/toggle', [$adminBlogController, 'toggle'], [$admin, $csrf]);
    $router->post('/admin/blog/{id}/delete', [$adminBlogController, 'delete'], [$admin, $csrf]);

    $router->dispatch(Request::capture());
} catch (Throwable $e) {
    $request = Request::capture();
    $message = $appConfig['debug'] ? $e->getMessage() : 'Đã xảy ra lỗi hệ thống. Vui lòng thử lại sau.';

    if ($request->isAjax()) {
        Response::json(['success' => false, 'message' => $message], 500);
        exit;
    }

    Response::view('errors/500', [
        'pageTitle' => 'Lỗi hệ thống',
        'message' => $message,
    ], 500);
}
