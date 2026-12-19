# Aura Store — Website Bán Hàng Công Nghệ (PHP PDO + MySQL)

Website thương mại điện tử hoàn chỉnh xây dựng bằng **HTML5 ngữ nghĩa, CSS3 thuần, JavaScript (ES6+) thuần và PHP 8.3 (PDO)** kết nối **MySQL 8.0 (`utf8mb4`)** theo kiến trúc phân tầng chuẩn.

---

## 1. Kiến trúc & Công nghệ

- **Backend:** PHP 8.3 (`declare(strict_types=1)`), PDO Prepared Statements chống SQL Injection, phân tầng rõ ràng:
  - `config/` — Cấu hình ứng dụng & kết nối Database qua `.env`
  - `src/Core/` — Router, Request, Response, Session, Csrf, Env, Helpers
  - `src/Middlewares/` — `CsrfMiddleware`, `AuthMiddleware`, `AdminMiddleware`
  - `src/Repositories/` — Toàn bộ truy vấn SQL nằm tại đây
  - `src/Services/` — Nghiệp vụ (đặt hàng dùng `beginTransaction()` + `SELECT ... FOR UPDATE`, tính phí vận chuyển, kiểm tra voucher, hoàn kho khi hủy đơn)
  - `src/Controllers/` — Điều phối Request/Response (HTML & JSON API)
- **Frontend:**
  - `public/assets/css/` — CSS3 thuần (`variables.css`, `base.css`, `layout.css`, `components.css`, `pages.css`, `admin.css`), hỗ trợ **Light Mode / Dark Mode** lưu trong `localStorage`.
  - `public/assets/js/` — ES6+ thuần (`api.js`, `ui.js`, `cart-drawer.js`, `live-search.js`, `shop.js`, `admin-chart.js`).
- **Database:** `database/migrations/` & `database/seeds/` (7 bảng: `users`, `categories`, `products`, `orders`, `order_items`, `coupons`, `wishlists`, `reviews`).

---

## 2. Tính năng chính

### Phía Khách hàng (Storefront)
- **Trang chủ:** Hero Banner, thanh cam kết dịch vụ, danh mục nổi bật, sản phẩm ưu đãi & mới nhất.
- **Tìm kiếm & Lọc thông minh:** Live Search Dropdown tức thì qua `fetch`; trang Cửa hàng lọc đa tiêu chí (danh mục, khoảng giá, còn hàng, khuyến mãi, sắp xếp) + chuyển đổi Grid/List + phân trang không tải lại trang.
- **Chi tiết sản phẩm:** Gallery nhiều góc ảnh, chọn số lượng, tab *Mô tả / Thông số / Đánh giá* (gửi đánh giá xếp hạng sao qua AJAX).
- **Giỏ hàng & Yêu thích:** Slide-over Cart Drawer trượt từ cạnh phải, Wishlist đồng bộ DB/Session, thông báo Toast mượt mà.
- **Thanh toán & Vận chuyển:** Tính phí ship theo khu vực (`inner_city`, `suburban`, `province`), áp dụng mã giảm giá (Voucher), hỗ trợ COD, Ví điện tử và **Chuyển khoản ngân hàng tạo mã QR VietQR tự động** theo đúng số tiền và mã đơn.
- **Tra cứu đơn hàng:** Tra cứu công khai tại `/track-order` bằng Mã đơn hàng + Số điện thoại.

### Phía Quản trị (Admin Dashboard — `/admin`)
- **4 thẻ KPI:** Tổng doanh thu, Tổng đơn hàng, Tổng sản phẩm, Tổng khách hàng.
- **Biểu đồ & Thống kê:** Biểu đồ doanh thu 7 ngày / 6 tháng vẽ bằng HTML5 Canvas thuần, Top sản phẩm bán chạy.
- **Quản lý Sản phẩm & Đơn hàng:** Thêm/Sửa/Xóa sản phẩm (Modal nhanh), lọc đơn hàng theo trạng thái, cập nhật trạng thái (hủy đơn tự động hoàn tồn kho), **xuất báo cáo đơn hàng ra file CSV** (hỗ trợ UTF-8 BOM cho Excel).

---

## 3. Hướng dẫn cài đặt & Chạy website

### Cách 1: Chạy bằng Docker Desktop (Khuyên dùng)

**Yêu cầu:** Đã cài đặt **Docker Desktop** (trên Windows cần bật WSL 2) và ứng dụng đang ở trạng thái *Engine running*.

1. Mở terminal tại thư mục gốc dự án và khởi chạy container:
   ```bash
   docker compose up -d --build
   ```
2. Tạo mật khẩu bcrypt cho các tài khoản mẫu:
   ```bash
   docker compose exec -T web php database/seeds/seed_users.php
   ```
3. Mở trình duyệt và truy cập:
   - **Trang cửa hàng:** http://localhost:8000
   - **Trang quản trị:** http://localhost:8000/admin

*(Docker đã tự động cấu hình Apache `mod_rewrite`, PHP `pdo_mysql`, tạo database `aura_store` và import đầy đủ migration + dữ liệu mẫu.)*

---

### Cách 2: Chạy thủ công bằng Laragon hoặc XAMPP

**Yêu cầu:** PHP 8.2+ (bật extension `pdo_mysql`) và MySQL 8.0+.

1. Sao chép file `.env.example` thành `.env` (nếu chưa có) và cập nhật thông tin MySQL:
   ```env
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=aura_store
   DB_USERNAME=root
   DB_PASSWORD=
   ```
2. Mở phpMyAdmin hoặc MySQL CLI, import lần lượt 4 file SQL sau:
   ```sql
   SOURCE database/migrations/001_init.sql;
   SOURCE database/seeds/sample_data.sql;
   SOURCE database/migrations/002_ecommerce_upgrades.sql;
   SOURCE database/seeds/sample_upgrades.sql;
   ```
3. Chạy script tạo mật khẩu cho tài khoản mẫu:
   ```bash
   php database/seeds/seed_users.php
   ```
4. Khởi chạy server PHP tích hợp tại thư mục gốc dự án:
   ```bash
   php -S localhost:8000 -t public
   ```
5. Truy cập `http://localhost:8000` trên trình duyệt.

---

## 4. Tài khoản & Mã giảm giá dùng thử

| Loại | Thông tin |
| :--- | :--- |
| **Tài khoản Admin** | `admin@aurastore.vn` / `Admin@123` |
| **Tài khoản Khách hàng** | `customer@aurastore.vn` / `Customer@123` |
| **Mã giảm giá (Voucher)** | `AURA10` (Giảm 10% tối đa 500k), `GIAM200K` (Giảm 200k đơn từ 2tr), `WELCOME50` (Giảm 50k) |
| **Tra cứu đơn mẫu** | Mã đơn `3` — SĐT `0938111222` |
