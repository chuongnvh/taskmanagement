# TaskManagement – Web quản lý công việc và dự án

Hướng dẫn cho Claude Code khi làm việc trong kho mã này. Trả lời và viết chú thích bằng **tiếng Việt**.

## Dự án là gì
Web quản lý dự án theo từng quá trình (giai đoạn): giao việc, cập nhật tiến độ, hỏi đáp, tài liệu,
tính chi phí nhân sự theo giờ làm. Mỗi bản cài đặt phục vụ **một công ty**; công ty khác dùng thì cài một bản riêng.

## Tài liệu bắt buộc đọc (thư mục `docs/`)
- `docs/dac-ta-chuc-nang.md` – Đặc tả chức năng. Mỗi chức năng có mã (F-AUTH-01, F-TSK-02…) và tiêu chí chấp nhận.
- `docs/database.md` – Thiết kế cơ sở dữ liệu (22 bảng, quy tắc).
- `docs/quyet-dinh-ky-thuat.md` – Quyết định kỹ thuật (KT-01…KT-15).
- `docs/ke-hoach.md` – Kế hoạch theo giai đoạn 0–6 và tiêu chí "Xong khi".
- `docs/design/` – Bản thiết kế giao diện (HTML). Làm theo bố cục, màu, chữ ở đây.

Trước khi làm một chức năng: đọc đúng mục của nó trong đặc tả và các bảng liên quan trong database.
Nếu tài liệu mâu thuẫn hoặc thiếu, **hỏi lại**, không tự đoán. Không tự thêm chức năng ngoài đặc tả.

## Công nghệ
- PHP 8.x + Laravel (bản ổn định mới nhất), MySQL/MariaDB, bảng mã `utf8mb4_unicode_ci`.
- Giao diện: Blade + Livewire + Alpine.js + Tailwind CSS. Màu chính `#2563EB`, phông Be Vietnam Pro.
- Đăng nhập: Laravel Fortify (email + mật khẩu, xác minh 2 bước cho Quản lý).
- Kiểm thử: Pest.
- Môi trường máy: Windows + XAMPP (Apache, MariaDB, phpMyAdmin).
- Giao diện co giãn, không có thanh cuộn ngang ở màn hình từ 1280px; bảng dùng cột theo tỷ lệ (`minmax(0, Nfr)`), không đặt chiều rộng cố định lớn.

## Quy tắc bắt buộc
1. **Một công ty:** không có `organization_id`. Cài đặt chung (tên công ty, giờ chuẩn, hệ số) nằm trong bảng
   `company_settings` (một dòng). Không viết cứng tên công ty, logo trong code.
2. **Vai trò** (mã → tên hiển thị): `admin` → **Quản lý** (toàn quyền: tạo dự án, thành viên dự án, mở quá trình và chọn trưởng nhóm, nhân viên, ngày lễ, đơn giá, xem mọi dự án),
   `pm` → **Trưởng nhóm**, `member` → **Nhân viên**, `guest` → **Khách**.
   **Trưởng nhóm gắn với từng quá trình, không gắn với dự án:** mỗi quá trình có đúng một trưởng nhóm (`processes.lead_id`), chỉ chọn từ người có vai trò `pm` hoặc `admin`.
   Trưởng nhóm quản trị **chỉ quá trình đó** (giao việc, xác nhận việc, duyệt giờ, tài liệu, đóng và nghiệm thu).
   **Duyệt giờ:** `admin` duyệt được giờ của mọi quá trình; trưởng nhóm chỉ duyệt giờ thuộc quá trình mình phụ trách (tự duyệt được, có ghi nhật ký `time.self_approve`). **Phân quyền kiểm tra ở máy chủ** bằng Policy/Gate; ẩn nút trên giao diện chỉ để gọn.
3. **Tiền** lưu `BIGINT`; **giờ** lưu `DECIMAL(5,2)`. Không dùng số thực cho tiền. Cả hệ thống **một loại tiền** (`company_settings.currency`: VND hoặc JPY), chỉ đổi được khi chưa có dữ liệu tiền; không quy đổi tỷ giá; không viết cứng ký hiệu `₫`.
4. Toàn bộ quy tắc tính giờ thường / làm thêm nằm trong **một lớp** (`TimeCostCalculator`), có kiểm thử đầy đủ:
   ngày thường quá 8 giờ ×1,5 · Thứ Bảy, Chủ nhật, ngày nghỉ bù ×2 · ngày lễ ×3.
   "8 giờ" tính trên tổng giờ của người đó trong ngày, cộng mọi dự án. Chỉ tính lại dòng **chưa duyệt**.
5. Dữ liệu chỉ thêm: `task_progress_logs`, `answers`, `activity_logs`, `time_entries` đã duyệt – không sửa, không xóa.
6. Xóa mềm (`SoftDeletes`), tự xóa hẳn sau 90 ngày.
7. Thời điểm lưu UTC, hiển thị `Asia/Ho_Chi_Minh`; ngày làm, hạn chót, ngày lễ lưu kiểu `DATE`.
8. Mọi chữ trên giao diện qua `__()`; điền đủ tệp ngôn ngữ `vi`.
9. Tệp tải lên tối đa 50MB; chặn tệp mã và tệp chạy (`.php`, `.js`, `.exe`, `.sh`, `.bat`…), kiểm tra cả nội dung thật.
10. Không đưa `.env`, mật khẩu, khóa bí mật lên GitHub.

## Cách làm việc
- Mỗi lần chỉ làm **một chức năng** (theo mã trong đặc tả). Lập kế hoạch ngắn trước, chờ đồng ý rồi mới viết code.
- Tạo bảng bằng migration; có seeder dữ liệu mẫu (đủ 4 vai trò, vài người mỗi vai trò, một tài khoản bị khóa).
- Viết kiểm thử cho tiêu chí chấp nhận của chức năng. Chạy toàn bộ kiểm thử trước khi báo xong.
- Báo xong bằng: đã làm gì, cách thử trên trình duyệt, kiểm thử nào đã chạy.
- Commit nhỏ, thông điệp tiếng Việt rõ ràng, ví dụ `F-PRJ-00: tạo dự án và chọn trưởng nhóm`.

## Lệnh thường dùng
- Chạy web: `php artisan serve` rồi mở http://127.0.0.1:8000
- Biên dịch giao diện: `npm run dev`
- Tạo lại cơ sở dữ liệu kèm dữ liệu mẫu: `php artisan migrate:fresh --seed`
- Chạy kiểm thử: `php artisan test`
