# Hệ thống quản lý hoạt động đầu giờ – Tin học 6

PHP 8 (MVC tự xây) · MySQL · Bootstrap 5 · chạy trên XAMPP. Tài liệu kế hoạch đầy đủ nằm trong bản "Kế hoạch phát triển".

## Cài đặt trên XAMPP (Windows)

1. Giải nén thư mục `hoatdongdaugio` vào `C:\xampp\htdocs\`.
2. Mở XAMPP Control Panel, bật **Apache** và **MySQL**.
3. Mở http://localhost/phpmyadmin, vào tab **Import**, chọn lần lượt:
   `database/schema.sql`, rồi `database/seed.sql`.
4. Tạo tài khoản mẫu. Mở Command Prompt tại thư mục dự án và chạy:
   `C:\xampp\php\php.exe scripts\seed_users.php`
5. Mở http://localhost/hoatdongdaugio/ rồi đăng nhập.

Nếu MySQL của bạn có mật khẩu root, sửa `config/database.php`. Cần PHP 8.0 trở lên (`C:\xampp\php\php.exe -v`).

## Tài khoản mẫu (chỉ để phát triển)

| Vai trò | Tên đăng nhập | Mật khẩu |
| --- | --- | --- |
| Admin | admin | Admin@123456 |
| Phó Hiệu trưởng | phohieutruong | Pht@123456 |
| Tổ trưởng chuyên môn | totruong | Totruong@123456 |
| Giáo viên | giaovien | Giaovien@123456 |

## Quên mật khẩu khi chưa có SMTP

Hệ thống ghi nội dung email (có liên kết đặt lại) vào `storage/logs/mail.log`. Mở file đó để lấy liên kết.

## Chạy offline

Giao diện tải Bootstrap và phông chữ từ CDN. Muốn chạy không cần Internet, tải Bootstrap 5.3 và đặt:
`public/assets/vendor/bootstrap/css/bootstrap.min.css` và `public/assets/vendor/bootstrap/js/bootstrap.bundle.min.js`
(hệ thống tự dùng bản local nếu có). Phông chữ sẽ tự chuyển sang phông hệ thống.

## Khi gặp lỗi

- Trang trắng hoặc lỗi 500: xem `storage/logs/app.log`.
- Lỗi kết nối CSDL: kiểm tra MySQL đã bật và `config/database.php`.
- Mọi link ngoài trang đăng nhập bị 404: bật `mod_rewrite` của Apache và `AllowOverride All` cho `htdocs`.

## Cấu trúc và quy ước thêm module

Mỗi module nằm trong `app/modules/module-<tên>/` gồm `controllers/ models/ services/ views/ assets/ routes.php`.
Thêm thư mục module mới là đủ: route, class và menu (theo `config/menu.php`) tự nhận. Chỉ sửa trong thư mục module của mình.
Kiểm tra quyền bằng middleware ở route, ví dụ `['auth', 'permission:7,T']` (mã chức năng 7, mức tối thiểu T).

## Tiến độ

| Hạng mục | Trạng thái |
| --- | --- |
| core (Router, Auth, Permission, CSRF, Logger...), schema.sql, seed.sql, layout | Xong (giai đoạn 0) |
| module-auth (đăng nhập, đăng xuất, quên và đặt lại mật khẩu) | Xong |
| module-profile (hồ sơ, đổi mật khẩu, ảnh đại diện) | Xong |
| module-log (nhật ký hệ thống, nhật ký sao lưu/phục hồi) | Xong |
| module-category (lớp học, chủ đề, bài học, hình thức hoạt động) | Xong |
| module-student (danh sách học sinh, nhập CSV) | Xong |
| module-user (tài khoản, vai trò, lớp dạy, khóa/mở khóa, ma trận quyền) | Xong |
| module-activity (thêm, sửa, xóa hoạt động, câu hỏi/đáp án, tệp đính kèm) | Xong |
| module-search (danh sách, tìm kiếm, lọc, phân loại) | Xong |
| module-approval (hàng chờ duyệt, tiếp nhận / từ chối / yêu cầu sửa, lịch sử duyệt) | Xong |
| module-notification (thông báo kết quả duyệt, chuông trên thanh trên) | Xong |
| module-session (chọn, xem trước, thiết lập, điều khiển, trình chiếu) | Xong |
| module-result (ghi điểm/đánh giá, lưu nháp và chính thức, lịch sử) | Xong |
| module-report (thống kê kết quả, báo cáo hoạt động, báo cáo quản trị, trang in) | Xong |
| module-backup (sao lưu thủ công/tự động, danh sách, phục hồi, bảo trì, hoàn tác) | Xong |
| module-dashboard (tổng quan theo 4 vai trò: thẻ số liệu, danh sách, lối tắt) | Xong |

Toàn bộ 15 module trong kế hoạch đã có mã nguồn. Xem `docs/HUONG_DAN_KIEM_THU.md` để kiểm thử theo từng vai trò.
