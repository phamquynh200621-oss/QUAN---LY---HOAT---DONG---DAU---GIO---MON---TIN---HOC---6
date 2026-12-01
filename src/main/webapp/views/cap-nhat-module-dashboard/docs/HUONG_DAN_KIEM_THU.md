# Hướng dẫn kiểm thử theo vai trò

Tài khoản mẫu (chạy `scripts/seed_users.php`): admin, phohieutruong, totruong, giaovien (mật khẩu trong README).
Đăng nhập bằng một vai trò, mở trình duyệt khác (hoặc cửa sổ ẩn danh) cho vai trò kế tiếp.

## 1. Admin: chuẩn bị dữ liệu nền
1. Danh mục > Lớp học: tạo lớp 6A1.
2. Danh mục > Chủ đề: tạo 1-2 chủ đề. Danh mục > Bài học: tạo bài học thuộc chủ đề.
3. Tài khoản: sửa `giaovien` và `totruong`, tích lớp dạy 6A1.
4. Học sinh: thêm vài học sinh vào 6A1 (hoặc nhập CSV mẫu).
5. Hoạt động: tạo một hoạt động (có câu hỏi và đáp án, đính kèm một tệp PDF). Hoạt động của Admin được duyệt ngay.

## 2. Vòng duyệt hoạt động
1. `giaovien`: tạo hoạt động mới, trạng thái «Chờ tổ trưởng duyệt».
2. `totruong`: Duyệt hoạt động > Tiếp nhận, trạng thái thành «Chờ cấp trường duyệt».
3. `phohieutruong`: Duyệt hoạt động > Tiếp nhận, trạng thái thành «Đã duyệt».
4. `giaovien`: nút Thông báo có số đỏ, mở thông báo.
5. Lặp lại với «Từ chối» (bắt buộc ghi lý do), rồi sửa hoạt động và kiểm tra nó nộp lại.

## 3. Tổ chức hoạt động và ghi kết quả (giaovien)
1. Tổ chức hoạt động > chọn hoạt động đã duyệt > Xem trước > Xác nhận chọn.
2. Thiết lập (lớp 6A1, 5 phút) > Bắt đầu > mở màn hình trình chiếu > Câu sau, Hiện đáp án > Kết thúc.
3. Ghi nhận kết quả: nhập điểm, mức đánh giá, Lưu nháp, rồi Lưu chính thức.

## 4. Xem lại, thống kê, báo cáo
1. Kết quả học sinh: lọc theo lớp, xem Lịch sử của một dòng.
2. Thống kê, báo cáo (mọi vai trò): số liệu chỉ tính kết quả đã lưu chính thức. Thử In / xuất báo cáo, lưu PDF.
3. `admin`: Báo cáo quản trị (tài khoản, hoạt động, kết quả sử dụng).

## 5. Quản trị (admin)
1. Nhật ký hệ thống: thấy các thao tác ở các bước trên.
2. Sao lưu, phục hồi: tạo bản sao lưu toàn bộ, tải về, thử phục hồi (nhập lại mật khẩu). Sau phục hồi kiểm tra dữ liệu còn đủ.
3. Cấu hình tự động: bật, chọn giờ; đặt lịch Task Scheduler theo hướng dẫn trên trang.

## 6. Kiểm tra phân quyền
- `giaovien` mở `/admin/users`, `/backups`, `/logs/system`: phải báo 403.
- `giaovien` không thấy mục «Duyệt hoạt động», `phohieutruong` chỉ xem Tài khoản, không thấy nút thêm/sửa.
- `giaovien` chỉ thấy học sinh và kết quả của lớp mình dạy.
- Tài khoản bị khóa không đăng nhập được.
