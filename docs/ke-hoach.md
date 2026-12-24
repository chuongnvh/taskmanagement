# TaskManagement – Kế hoạch làm theo giai đoạn

Nov 26, 2026 · @Chuong

**Tên vai trò hiển thị:** `admin` = Quản lý · `pm` = Trưởng nhóm · `member` = Nhân viên · `guest` = Khách.

## 1. Lộ trình và cách làm việc

Làm theo **7 giai đoạn**, mỗi giai đoạn cho ra một phần chạy được và thử được, không làm tất cả rồi mới thử. Thứ tự đi từ nền móng (đăng nhập, thành viên, quyền) lên nghiệp vụ (dự án, công việc), rồi đến phần tính tiền và báo cáo.

| Giai đoạn | Nội dung | Ước tính |
| --- | --- | --- |
| 0 | Chuẩn bị máy, kho mã, dựng khung Laravel | 2–3 ngày |
| 1 | Đăng nhập, thành viên, phân quyền | 1–1,5 tuần |
| 2 | Dự án, quá trình, Bảng phân công việc | 2 tuần |
| 3 | Việc của tôi, hỏi đáp, tài liệu | 1,5–2 tuần |
| 4 | Giờ làm, chi phí, ngày lễ | 1,5–2 tuần |
| 5 | Tổng quan, đóng quá trình, thông báo | 1,5 tuần |
| 6 | Kiểm thử tổng thể, đưa lên máy chủ | 1 tuần |

Tổng khoảng **9–11 tuần** nếu một người làm cùng Claude Code, mỗi ngày vài giờ. Đây là ước tính thô, phụ thuộc nhiều vào thời gian bạn thử và góp ý.

### Cách làm việc với Claude Code

1. **Đưa tài liệu vào kho mã:** xuất 4 tài liệu (Đặc tả chức năng, Database, Quyết định kỹ thuật, Kế hoạch này) ra Markdown, đặt vào thư mục `docs/`. Xuất bản thiết kế giao diện ra HTML, đặt vào `docs/design/`.
2. **Tạo tệp `CLAUDE.md`** ở gốc kho mã: tóm tắt dự án, đường dẫn tới các tài liệu trong `docs/`, quy ước code và câu lệnh chạy kiểm thử. Claude Code đọc tệp này mỗi lần làm việc.
3. **Mỗi lần giao một việc nhỏ**, nêu mã chức năng. Ví dụ: "Làm F-PRJ-00 Tạo dự án theo docs/dac-ta-chuc-nang.md, giao diện theo docs/design/NewProject, viết kiểm thử cho tiêu chí chấp nhận".
4. **Bắt đầu bằng chế độ lập kế hoạch** (plan mode): đọc kế hoạch Claude đưa ra, đồng ý rồi mới cho viết code.
5. **Thử ngay trên trình duyệt** sau mỗi việc; thấy sai thì mô tả cụ thể (bấm gì, thấy gì, mong đợi gì).
6. **Lưu (commit) sau mỗi việc xong**, để có thể quay lại khi hỏng. Khi sửa đặc tả, sửa tài liệu trong `docs/` trước rồi mới bảo Claude sửa code.

## 2. Các giai đoạn

### Giai đoạn 0 – Chuẩn bị

- Cài môi trường trên máy: XAMPP (PHP 8.x, Apache, MariaDB, phpMyAdmin), Composer, Node.js, Git, Claude Code.
- Tạo kho mã riêng tư trên GitHub; dựng dự án Laravel mới; cài Livewire, Tailwind, Pest.
- Đưa tài liệu vào `docs/`, viết `CLAUDE.md` (đã xong). KT-03 đã chốt Livewire.
- Gửi thư trên máy mình: dùng trình gửi thư `log` của Laravel (thư ghi vào `storage/logs`, không gửi thật) để thử thư mời và quên mật khẩu.
- Tạo **khung giao diện chung**: menu trái, nút ngôn ngữ, màu và phông chữ theo bản thiết kế.

**Xong khi:** mở được trang trống có menu trái đúng thiết kế trên máy; lệnh kiểm thử chạy được; mã đã lên GitHub.

### Giai đoạn 1 – Nền móng: đăng nhập, thành viên, quyền

- Migration cho nhóm bảng tài khoản: `company_settings`, `users`, `roles`, `permissions`, `role_permissions`, `invitations`, `activity_logs`.
- Lệnh cài đặt `php artisan gonviec:install`: hỏi tên công ty và tạo tài khoản Quản lý đầu tiên khi cài bản mới cho một công ty; chỉ chạy được khi chưa có Quản lý nào.
- Lệnh `php artisan gonviec:reset-2fa <email>`: tắt xác minh 2 bước của một tài khoản khi Quản lý mất điện thoại và mã dự phòng.
- Migration sớm cho `projects` và `project_members` (chỉ bảng và dữ liệu mẫu, **chưa có màn hình dự án**), để form mời chọn được dự án tham gia, `activity_logs.project_id` có khóa ngoại và kiểm tra quyền theo dự án thử được ngay.
- Cơ chế kiểm tra quyền (KT-06), gồm quyền theo vai trò và quyền theo dự án.
- Chức năng F-AUTH-01 đến F-AUTH-03, F-USR-01.
- Dữ liệu mẫu (seeder): đủ 4 vai trò, vài người cho mỗi vai trò, một tài khoản bị khóa, vài dự án mẫu có thành viên (có một Khách được mời vào hai dự án).
- Trang đầu của vai trò chưa làm tới (Tổng quan, Việc của tôi, Lịch sử dự án) dùng trang tạm có tiêu đề đúng.

**Xong khi:** đăng nhập được bằng từng vai trò và vào đúng trang đầu (Khách một dự án vào thẳng, nhiều dự án thì chọn); Quản lý đã bật 2 bước phải nhập mã, chưa bật thì thấy thanh nhắc; mời (kèm dự án), khóa, đổi vai trò hoạt động; người không có quyền không mở được trang quản trị bằng cách sửa đường dẫn.

### Giai đoạn 2 – Dự án, quá trình, phân công

- Bảng: `processes`, `requirements`, `tasks`, `task_progress_logs` (cần cho xác nhận, trả lại, hủy, mở lại việc), `holidays` (chỉ phần dữ liệu, cần cho tính trọng số). `projects`, `project_members` đã có từ giai đoạn 1.
- F-PRJ-00 Tạo dự án (kèm Thiết lập dự án); chọn và đổi trưởng nhóm cho từng quá trình (trong F-PRJ-03); F-PRJ-02 Lịch sử dự án; F-PRJ-03 Mở quá trình mới; F-TSK-01 Bảng phân công việc (Gantt, bảng cột, thêm/sửa/xóa việc, trọng số).

**Xong khi:** đi được trọn luồng "tạo dự án → mở quá trình → giao việc → thấy trên Gantt"; trọng số tính đúng khi khoảng ngày có cuối tuần và ngày lễ.

### Giai đoạn 3 – Việc của tôi, hỏi đáp, tài liệu

- Bảng: `questions`, `answers`, `documents` (`task_progress_logs` đã có từ giai đoạn 2).
- F-TSK-02 Việc của tôi (chưa có ô nhập giờ), F-QA-01, F-DOC-01; tải tệp 50MB và chặn tệp mã.
- Cùng F-DOC-01: thêm phần "6. Tài liệu đầu vào" (không bắt buộc) vào biểu mẫu Mở quá trình mới (F-PRJ-03); nút "Tài liệu (n)" ở Lịch sử dự án.

**Xong khi:** thành viên cập nhật %, báo vướng mắc, báo hoàn thành; trưởng nhóm thấy ngay trên Bảng phân công việc và xác nhận, trả lại (Lỗi, sửa lại), hủy, mở lại được; hỏi đáp và tài liệu nhiều phiên bản hoạt động.

### Giai đoạn 4 – Giờ làm, chi phí, ngày lễ

- Bảng: `employee_rates`, `time_entries`; cài đặt hệ số trong `company_settings`.
- Lớp tính tiền (KT-09) **viết kiểm thử trước**, rồi mới làm màn hình.
- F-TSK-03 ô Số giờ đã làm; F-COST-01 Quản lý chi phí (4 thẻ); F-HOL-01 Thiết lập ngày lễ và nghỉ bù.

**Xong khi:** ví dụ trong tiêu chí F-COST-01 ra đúng 1.062.500 ₫; đổi ngày lễ hoặc đơn giá chỉ tính lại dòng chưa duyệt; Quản lý duyệt được giờ mọi quá trình, Trưởng nhóm chỉ duyệt được giờ của quá trình mình phụ trách; tự duyệt có trong nhật ký.

### Giai đoạn 5 – Tổng quan, nghiệm thu, thông báo

- Bảng: `acceptances`, `notifications`.
- F-PRJ-01 Tổng quan (tóm tắt, biểu đồ, đèn tình trạng, rủi ro); F-PRJ-04 Đóng quá trình và nghiệm thu; F-NTF-01 thông báo trong ứng dụng và email; lịch chạy hằng ngày (nhắc hạn, xóa hẳn sau 90 ngày).

**Xong khi:** đóng được quá trình khi không có biên bản và còn việc chưa xong, nhưng không đóng được khi còn giờ chờ duyệt; Quản lý mở lại được quá trình đã đóng (có lý do, có nhật ký); số liệu Tổng quan khớp với Bảng phân công và trang Chi phí; email thông báo đến đúng người.

### Giai đoạn 6 – Kiểm thử tổng thể và đưa lên máy chủ

- Chạy thử với dữ liệu gần thật: vài người trong công ty dùng thử 3–5 ngày, ghi lại lỗi.
- Rà soát bảo mật cơ bản: phân quyền từng trang, tải tệp, giới hạn đăng nhập sai.
- Chốt máy chủ, tên miền, email, sao lưu; cài HTTPS; chạy hàng đợi và lịch chạy trên máy chủ.

**Xong khi:** trang chạy trên tên miền thật với HTTPS; sao lưu tự động đã thử khôi phục được một lần; không còn lỗi nào ở mức nghiêm trọng.

### Sau bản đầu

Dịch giao diện sang tiếng Nhật và tiếng Anh; trang Báo cáo và Lịch (đã có trong menu nhưng chưa thiết kế); xuất báo cáo chi phí ra Excel.

## 3. Rủi ro và cách xử lý

| Rủi ro | Dấu hiệu | Cách xử lý |
| --- | --- | --- |
| Phát sinh yêu cầu giữa chừng | Mỗi giai đoạn kéo dài thêm vì "thêm chút nữa" | Ghi yêu cầu mới vào danh sách "Sau bản đầu"; chỉ đưa vào giai đoạn hiện tại nếu thiếu nó thì không dùng được |
| Code và tài liệu lệch nhau | Claude Code làm theo ý cũ | Luôn sửa `docs/` trước, rồi bảo Claude đọc lại |
| Tính sai tiền | Số ở trang Chi phí khác tính tay | Kiểm thử tự động cho lớp tính tiền; tự tính tay 5–10 trường hợp mẫu để đối chiếu |
| Sai phân quyền | Thấy dự án không phải của mình | Kiểm tra quyền ở máy chủ bằng Policy + kiểm thử cho từng vai trò từ giai đoạn 1 |
| Sửa chỗ này hỏng chỗ kia | Chức năng cũ bỗng lỗi | Chạy toàn bộ kiểm thử trước mỗi lần lưu; commit nhỏ để dễ quay lại |
| Hết lượt dùng Claude giữa chừng | Phải chờ để làm tiếp | Giao việc nhỏ, rõ mã chức năng; mỗi phiên làm một việc rồi bắt đầu phiên mới |
| Mất dữ liệu khi chạy thật | Máy chủ hỏng, xóa nhầm | Sao lưu hằng ngày ở nơi khác; thử khôi phục trước khi dùng thật |
