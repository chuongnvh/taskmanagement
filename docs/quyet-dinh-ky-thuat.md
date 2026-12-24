# TaskManagement – Quyết định kỹ thuật

Nov 26, 2026 · @Chuong

**Tên vai trò hiển thị:** `admin` = Quản lý · `pm` = Trưởng nhóm · `member` = Nhân viên · `guest` = Khách.

**Màn hình:** thiết kế cho màn hình rộng từ 1280px (laptop 13–15 inch). Bảng dữ liệu dùng cột co giãn theo tỷ lệ; dưới khoảng 1024px bảng mới cuộn ngang bên trong khung của nó, không cuộn cả trang; dưới 780px menu trái chuyển lên trên. Chưa tối ưu cho điện thoại.

## 1. Tóm tắt quyết định

Tài liệu này ghi lại **các lựa chọn kỹ thuật và lý do**, để Claude Code (hoặc lập trình viên) làm đúng một hướng từ đầu đến cuối. Muốn đổi một quyết định thì sửa ở đây trước rồi mới sửa code.

| # | Chủ đề | Quyết định | Trạng thái |
| --- | --- | --- | --- |
| KT-01 | Ngôn ngữ và khung | PHP + Laravel (bản ổn định mới nhất lúc bắt đầu) | Đã chốt |
| KT-02 | Cơ sở dữ liệu | MySQL 8 hoặc MariaDB 10.6 trở lên, bảng mã `utf8mb4` | Đã chốt |
| KT-03 | Giao diện | Blade + Livewire + Alpine.js + Tailwind CSS | Đã chốt |
| KT-04 | Một công ty | Mỗi công ty một bản cài đặt riêng; không có `organization_id` | Đã chốt |
| KT-05 | Đăng nhập | Email + mật khẩu, Laravel Fortify, xác minh 2 bước cho `admin` (chưa bật thì hiện thanh nhắc) | Đã chốt |
| KT-06 | Phân quyền | Bảng vai trò/quyền riêng + Laravel Gate/Policy | Đã chốt |
| KT-07 | Lưu tệp | Laravel Storage; máy mình khi phát triển, kho S3 tương thích khi chạy thật | Đề xuất |
| KT-08 | Việc chạy nền | Hàng đợi Laravel dùng bảng database + lịch chạy (scheduler) | Đề xuất |
| KT-09 | Tiền và giờ | Tiền lưu `BIGINT`, một loại tiền cho cả hệ thống (VND hoặc JPY); giờ lưu `DECIMAL(5,2)` | Đã chốt |
| KT-10 | Ngày giờ | Lưu UTC, hiển thị giờ Việt Nam; ngày làm việc lưu kiểu `DATE` | Đã chốt |
| KT-11 | Ngôn ngữ giao diện | Tệp ngôn ngữ Laravel `vi`, `ja`, `en`; dịch sau | Đã chốt |
| KT-12 | Xóa dữ liệu | Xóa mềm, tự xóa hẳn sau 90 ngày | Đã chốt |
| KT-13 | Kiểm thử | Pest (kiểm thử tự động), bắt buộc cho phần tính tiền và phân quyền | Đề xuất |
| KT-14 | Quản lý mã nguồn | Git + GitHub (kho riêng tư) | Đã chốt |
| KT-15 | Máy chủ | Chưa chốt, xem mục 3 | Cần chốt |

## 2. Chi tiết và lý do

### KT-01, KT-02 Laravel + MySQL / MariaDB

Bạn đã chọn. Laravel có sẵn đăng nhập, hàng đợi, gửi thư, lưu tệp, lịch chạy, nên ít phải tự viết; tài liệu và cộng đồng lớn, Claude Code viết tốt. Máy phát triển dùng **MariaDB** của XAMPP; máy chủ thật dùng **MySQL 8 hoặc MariaDB 10.6 trở lên** đều được. Vì vậy code chỉ dùng tính năng chung của hai bên: tạo bảng qua migration, truy vấn qua Eloquent/Query Builder; không viết SQL riêng của một bên (ví dụ hàm JSON đặc thù, cú pháp chỉ MySQL 8 có). Quy ước: mọi bảng dùng InnoDB, `utf8mb4_unicode_ci` để lưu đúng tiếng Việt và tiếng Nhật; tạo bảng bằng migration, không sửa tay trên máy chủ.

### KT-03 Giao diện: Blade + Livewire

Viết giao diện bằng PHP ngay trong Laravel, không cần dựng một ứng dụng JavaScript riêng. Phù hợp với màn hình nhiều biểu mẫu, bảng, bộ lọc như TaskManagement và dễ bảo trì cho một người. Biểu đồ Gantt và biểu đồ ở Tổng quan dùng một thư viện JavaScript nhỏ gắn vào trang. Phương án khác là Inertia + Vue: mượt hơn nhưng phải viết hai ngôn ngữ, nhiều code hơn. Bản thiết kế giao diện (canvas) là mẫu để làm theo về bố cục, màu, chữ; màu chính `#2563EB`, phông Be Vietnam Pro.

### KT-04 Một công ty cho mỗi bản cài đặt

- Hệ thống phục vụ **một công ty**. Các bảng không có cột `organization_id`; cài đặt chung nằm trong bảng `company_settings` (một dòng).
- Công ty khác muốn dùng: cài một bản riêng từ cùng mã nguồn, với cơ sở dữ liệu, tệp `.env`, tên miền và kho tệp riêng. Cài lần đầu: `php artisan migrate` rồi `php artisan gonviec:install` (nhập tên công ty và tài khoản Quản lý đầu tiên; lệnh từ chối chạy nếu đã có Quản lý). Khi nâng cấp thì cập nhật code và chạy `php artisan migrate` trên từng bản.
- Không đưa tên công ty, logo, màu chính vào code: đọc từ `company_settings` hoặc `.env`, để cài cho công ty khác không phải sửa code.
- Lý do: đơn giản hơn nhiều, không có rủi ro lộ dữ liệu giữa công ty, dữ liệu mỗi công ty tách hẳn. Đánh đổi: mỗi bản cài phải cập nhật riêng.

### KT-05, KT-06 Đăng nhập và phân quyền

- Laravel Fortify lo đăng nhập, quên mật khẩu, xác minh 2 bước; giao diện tự làm theo bản thiết kế. Giới hạn 5 lần sai bằng rate limiter có sẵn.
- Quyền đọc từ các bảng `roles`, `permissions`, `role_permissions`, `project_members` (đã thiết kế). Bản đầu quyền theo vai trò **cố định** (không chỉnh trên giao diện); mọi màn hình hỏi quyền qua **một chỗ kiểm tra duy nhất** (vai trò có quyền + đúng phạm vi dự án/quá trình), để sau này mở chức năng chỉnh bảng quyền không phải sửa từng màn hình. Mỗi loại dữ liệu có một Policy (ví dụ `TaskPolicy`, `TimeEntryPolicy`). **Kiểm tra quyền ở máy chủ**, ẩn nút trên giao diện chỉ để gọn mắt.
- Không dùng gói phân quyền bên ngoài vì quy tắc có hai tầng (vai trò trong công ty + quyền theo dự án/quá trình; trưởng nhóm của một quá trình có quyền quản trị riêng quá trình đó, lưu ở `processes.lead_id`), tự viết rõ ràng hơn.

### KT-07 Lưu tệp

- Tệp lưu qua Laravel Storage với tên ngẫu nhiên, không lưu ở thư mục công khai; tải xuống qua đường dẫn có kiểm tra quyền.
- Giới hạn 50MB: cấu hình cả PHP (`upload_max_filesize`, `post_max_size`) và máy chủ web (Apache `LimitRequestBody` khi dùng XAMPP; Nginx `client_max_body_size` nếu máy chủ thật dùng Nginx).
- Chặn tệp mã và tệp chạy theo cả đuôi tên lẫn nội dung thật của tệp.
- Đổi từ máy mình sang kho S3 tương thích chỉ là đổi cấu hình, không sửa code.

### KT-08 Việc chạy nền

Gửi email, thông báo và tính lại chi phí khi đổi ngày lễ/đơn giá chạy trong hàng đợi dùng bảng database (không cần cài thêm Redis). Lịch chạy hằng ngày: nhắc việc sắp đến hạn, xóa hẳn dữ liệu đã xóa mềm quá 90 ngày, dọn thư mời hết hạn.

Bản đầu (giai đoạn 4): **tính lại chi phí chạy ngay khi lưu** (trong cùng yêu cầu), vì máy XAMPP không có chương trình chạy hàng đợi thường trực và dữ liệu chỉ vài nghìn dòng. Việc tính lại gom vào một chỗ để khi lên máy chủ (giai đoạn 6) chỉ cần chuyển sang hàng đợi tại đó.

Email thông báo (giai đoạn 5): các lớp thông báo viết theo kiểu hàng đợi (`ShouldQueue`). Trên máy phát triển `.env` đặt `QUEUE_CONNECTION=sync` nên email chạy ngay (và `MAIL_MAILER=log` chỉ ghi vào tệp log); lên máy chủ chỉ cần đổi `.env` sang `database` và chạy `queue:work`, không sửa mã. Lịch chạy hằng ngày khai báo trong `routes/console.php`; trên máy phát triển chạy tay bằng `php artisan schedule:run` hoặc từng lệnh riêng; hẹn giờ thật trên máy chủ làm ở giai đoạn 6.

### KT-09 Tiền và cách tính chi phí

- Tiền lưu `BIGINT` (số nguyên), không dùng số thực để tránh sai số. Làm tròn đến đơn vị tiền khi tính từng dòng giờ.
- Cả hệ thống một loại tiền, lưu ở `company_settings.currency`: chỉ hỗ trợ `VND` và `JPY` (đều không có số lẻ, nên số nguyên là đủ). Không quy đổi tỷ giá; vì vậy chỉ đổi được loại tiền khi chưa có dữ liệu tiền (kiểm tra ở máy chủ). Định dạng hiển thị đặt ở một chỗ (ví dụ lớp `Money`), không viết cứng ký hiệu `₫`.
- Toàn bộ quy tắc tính giờ thường / làm thêm / hệ số nằm trong **một lớp duy nhất** (ví dụ `TimeCostCalculator`), có bộ kiểm thử đầy đủ các trường hợp: nhiều dòng một ngày, nhiều dự án, cuối tuần, ngày lễ, ngày nghỉ bù, đổi đơn giá giữa kỳ.
- Dòng đã duyệt lưu lại đơn giá, hệ số, số tiền tại thời điểm duyệt và không tính lại nữa.

### KT-10 Ngày giờ

Thời điểm (tạo, sửa) lưu UTC, hiển thị `Asia/Ho_Chi_Minh`. Ngày làm, hạn chót, ngày lễ là ngày theo lịch công ty, lưu `DATE` không có giờ để không bị lệch ngày.

### KT-11 Đa ngôn ngữ

Mọi chữ trên giao diện viết qua hàm dịch của Laravel (`__()`), không viết cứng trong trang. Bản đầu điền đủ `vi`; `ja`, `en` để sau. Nội dung do người dùng nhập (tên việc, mô tả) dùng bảng `content_translations` khi cần.

Định dạng ngày theo ngôn ngữ đang chọn (vi `dd/mm/yyyy`, en `mm/dd/yyyy`, ja `yyyy/mm/dd`), qua một lớp dùng chung `App\Support\DateFormat`; không viết cứng `format('d/m/Y')` trong trang. Ô nhập ngày dùng ô chung `<x-date-input>` (thư viện flatpickr, giấy phép MIT) thay cho `type="date"` của trình duyệt, vì ô của trình duyệt hiện theo ngôn ngữ của trình duyệt chứ không theo ngôn ngữ trang. Giá trị gửi lên máy chủ luôn là `yyyy-mm-dd`.

### KT-12 Đến KT-14

- Xóa mềm bằng `SoftDeletes` của Laravel; lệnh dọn dẹp chạy hằng ngày.
- Kiểm thử bằng Pest; mỗi giai đoạn chỉ coi là xong khi toàn bộ kiểm thử chạy qua.
- Mã nguồn trên GitHub riêng tư, mỗi giai đoạn một nhánh, gộp vào nhánh chính khi xong. Không đưa mật khẩu, khóa bí mật (tệp `.env`) lên GitHub.

## 3. Việc cần chốt thêm

Những điểm dưới đây chưa cần ngay khi bắt đầu code, nhưng phải chốt trước giai đoạn được ghi.

| Việc | Các lựa chọn | Gợi ý | Chốt trước |
| --- | --- | --- | --- |
| Máy chủ chạy thật (KT-15) | VPS tự quản lý · dịch vụ quản lý máy chủ cho Laravel · hosting chia sẻ | VPS + công cụ cài đặt tự động, vì cần hàng đợi và lịch chạy mà hosting chia sẻ thường không hỗ trợ tốt | Giai đoạn 6 |
| Dịch vụ gửi email (chạy thật) | SMTP của công ty · dịch vụ gửi thư chuyên dụng | Dịch vụ chuyên dụng để thư không vào hộp thư rác. Khi phát triển dùng trình gửi thư `log` (không gửi thật), nên chưa cần chốt ở giai đoạn 1 | Giai đoạn 6 |
| Kho lưu tệp chạy thật | Ổ đĩa máy chủ · kho S3 tương thích | Kho S3 tương thích nếu tệp nhiều | Giai đoạn 6 |
| Sao lưu | Hằng ngày, giữ bao lâu, lưu ở đâu | Sao lưu cơ sở dữ liệu và tệp hằng ngày, giữ 30 ngày, ở nơi khác máy chủ | Giai đoạn 6 |
| Tên miền và tên sản phẩm | "Gọn Việc" là tên tạm | **Đã chốt tên sản phẩm: TaskManagement** (đặt ở `APP_NAME` trong `.env`, không viết cứng trong mã). Mã nội bộ giữ tên cũ: tệp `config/gonviec.php`, lệnh `gonviec:*`, email tài khoản mẫu `@gonviec.test`. Tên miền: người cài tự chọn | Giai đoạn 6 |
| Thư viện biểu đồ Gantt | Vài thư viện mã nguồn mở · tự vẽ | **Đã chốt: tự vẽ bằng HTML/CSS** (thanh theo ngày, tô theo tiến độ, vạch hôm nay, không kéo thả), không dùng thư viện: khớp thiết kế, không phụ thuộc gói ngoài | Giai đoạn 2 |
