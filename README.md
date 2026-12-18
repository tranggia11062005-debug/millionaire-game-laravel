# Millionaire Game — Laravel 12

Bản Laravel dùng PHP 8.2+, Blade, Eloquent và MySQL. Ứng dụng đang trỏ tới schema `millionaire_game_laravel`; schema Spring cũ `millionaire_game` được giữ nguyên để tránh xung đột cấu trúc. Giao diện cũ được thay bằng Blade, hình ảnh thương hiệu được giữ trong `public/assets`.

## Chức năng
- Trang chủ, hướng dẫn, đăng ký, đăng nhập và đăng xuất bằng phiên Laravel.
- Tạo lượt chơi 15 câu hỏi, trả lời, dừng cuộc chơi và xem kết quả.
- Đồng hồ đếm ngược 30 giây cho từng câu; thời điểm bắt đầu được lưu để tải lại trang không làm đặt lại giờ, và máy chủ tự kết thúc khi hết giờ.
- Bốn quyền trợ giúp 50:50, khán giả, gọi người thân và nhà thông thái; mỗi quyền chỉ dùng một lần trong phiên, lưu hiệu ứng theo câu hỏi.
- Admin có báo cáo theo khoảng ngày, tìm/lọc người chơi, cập nhật hồ sơ và vai trò, quản lý câu hỏi với 2–4 đáp án, chỉnh mốc thưởng, xem lịch sử cùng đáp án đã chọn.
- Import câu hỏi Excel `.xlsx`: tải mẫu, xem trước tối đa 200 dòng, lọc dòng lỗi và chỉ nhập cả lô khi mọi câu hợp lệ.
- Bảng xếp hạng; API Sanctum cho đăng nhập, danh sách câu hỏi và các thao tác phiên chơi.
- Migrations, Eloquent models, controllers, routes và 15 câu hỏi mẫu tiếng Việt.

## Cài đặt trên máy mới
1. Cài PHP 8.2+, Composer và bật `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`.
2. Trong MySQL Workbench, tạo schema `millionaire_game_laravel`.
3. Chạy `composer install`, sao chép `.env.example` thành `.env` rồi điền host, cổng, tên schema, username và password MySQL.
4. Chạy `php artisan key:generate` và `php artisan migrate --seed`. Migration cập nhật thông tin tài khoản, dữ liệu lịch sử và bộ đếm giờ cho từng câu hỏi.
5. Tạo admin bằng `php artisan admin:create` (lệnh sẽ hỏi tên, email, mật khẩu; hoặc thêm email sau lệnh để nâng tài khoản hiện có).
6. Chạy `php artisan serve`, mở `/login` và đăng nhập bằng tài khoản admin.

Tài khoản đăng ký được gán vai trò `PLAYER`. Chỉ cấp `ADMIN` cho tài khoản tin cậy.



# millionaire-game-laravel
