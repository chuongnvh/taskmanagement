# Thiết kế cơ sở dữ liệu – Web quản lý công việc

Nov 23, 2026 · @Chuong

**Tên vai trò hiển thị:** `admin` = **Quản lý** · `pm` = **Trưởng nhóm** · `member` = **Nhân viên** · `guest` = **Khách**. "Trưởng nhóm của quá trình" là người ở `processes.lead_id`. Dự án **không có** trưởng nhóm cố định; mỗi quá trình (giai đoạn) có một trưởng nhóm riêng.

## Tổng quan

Cơ sở dữ liệu gồm **22 bảng nghiệp vụ chia 8 nhóm**, chạy trên **MySQL 8 hoặc MariaDB 10.6 trở lên** và viết bằng **Laravel**. Hệ thống chạy cho **một công ty**; công ty khác muốn dùng thì cài một bản riêng (mã nguồn và cơ sở dữ liệu riêng). Đăng nhập bằng **email và mật khẩu**. Thiết kế bám theo bản thiết kế giao diện "Web quản lý công việc".

**Nguyên tắc chung áp dụng cho mọi bảng**

- **Một công ty**: các bảng không có cột `organization_id`. Cài đặt chung của công ty (tên, giờ chuẩn, hệ số làm thêm) nằm trong bảng `company_settings`, chỉ có một dòng.
- **Khóa chính** là `id` kiểu `BIGINT UNSIGNED AUTO_INCREMENT` (mặc định của Laravel). Khóa ngoại cùng kiểu, có ràng buộc `FOREIGN KEY`. Tên bảng tiếng Anh, số nhiều, chữ thường, nối bằng dấu gạch dưới.
- **Bảng mã**: `utf8mb4` và `utf8mb4_unicode_ci`, để lưu đúng tiếng Việt có dấu và tiếng Nhật.
- **Mốc thời gian**: mọi bảng có `created_at`, `updated_at` kiểu `TIMESTAMP`, lưu giờ UTC (kể cả bảng nối như `role_permissions`, `project_members`). Riêng `activity_logs` chỉ có `created_at` vì không bao giờ sửa. Hai cột này cho biết *khi nào*; *ai* sửa và sửa *gì* nằm ở `activity_logs`. Ngày không có giờ như hạn chót dùng kiểu `DATE`.
- **Giá trị cố định** (trạng thái, ưu tiên…) lưu kiểu `VARCHAR(20)` và ánh xạ sang Enum của PHP, thay cho kiểu `ENUM` của MySQL, để thêm giá trị mới không phải sửa cấu trúc bảng.
- **Xóa mềm**: dữ liệu nghiệp vụ ghi `deleted_at` thay vì xóa hẳn (tính năng SoftDeletes của Laravel). Sau **90 ngày**, một tác vụ chạy hằng đêm xóa hẳn các dòng này và file đi kèm.
- **Lịch sử không ghi đè**: tiến độ, câu trả lời, giờ làm việc đã duyệt và nhật ký hoạt động chỉ được *thêm dòng mới*.
- **Khóa quá trình**: khi quá trình đã đóng (`locked_at` có giá trị), mọi dữ liệu con của nó chỉ được đọc, trừ việc thêm câu trả lời (`answers`); `admin` mở lại thì hết khóa.
- **Phân quyền**: MySQL và MariaDB không có phân quyền theo dòng, nên mọi kiểm tra quyền nằm trong Laravel (Policy và Gate), dựa trên các bảng ở nhóm 1.
- **Đa ngôn ngữ**: chữ giao diện nằm trong file ngôn ngữ của Laravel (`lang/vi`, `lang/ja`, `lang/en`), *không* nằm trong database. Database chỉ lưu ngôn ngữ người dùng chọn và bản dịch dữ liệu khi bấm "Dịch".
- **Tiền**: kiểu `BIGINT` (số nguyên, không dùng số thực). Cả hệ thống dùng **một loại tiền** lưu ở `company_settings.currency` (`VND` hoặc `JPY`, cả hai không có số lẻ); các bảng khác không có cột tiền tệ riêng. Màn hình hiển thị theo loại tiền đó, ví dụ `1.250.000 ₫` hoặc `¥1,250,000`. Không quy đổi tỷ giá.
- **Mật khẩu** lưu dạng băm (bcrypt) trong `users.password`, không bao giờ lưu nguyên văn. Các bảng có sẵn của Laravel (`password_reset_tokens`, `sessions`, `cache`, `jobs`, `failed_jobs`) được dùng nguyên, không tính vào 22 bảng.

## Sơ đồ quan hệ

&#91;embedded content: Sơ đồ quan hệ · 22 bảng, 8 nhóm\]

**`processes`** là trung tâm: yêu cầu, công việc, giờ làm việc, tài liệu và câu hỏi đều mang `process_id`, nên khóa một quá trình là khóa toàn bộ dữ liệu của nó. Người dùng gắn với dự án qua `project_members`; `company_settings` chỉ giữ cài đặt chung, không bảng nào trỏ tới nó.

## 1. Cài đặt công ty, tài khoản và phân quyền

Mỗi người có **một tài khoản** (một email, một mật khẩu) và **một vai trò** trong công ty. Quyền trong từng dự án do bảng `project_members` quyết định.

**`company_settings` – Cài đặt công ty** (chỉ một dòng, tạo sẵn khi cài đặt; Quản lý sửa được)

| Trường | Kiểu | Ghi chú |
| --- | --- | --- |
| id | BIGINT UNSIGNED |  |
| name | VARCHAR(150) | Tên công ty |
| default\_locale | VARCHAR(5) | `vi` · `ja` · `en`; ngôn ngữ mặc định cho người mới |
| currency | CHAR(3) | Loại tiền của cả hệ thống: `VND` (mặc định) · `JPY`. Chỉ Quản lý đổi được, ở trang Quản lý chi phí, và **chỉ khi chưa có dữ liệu tiền**: chưa có dòng `employee_rates`, `time_entries` nào và chưa dự án nào có `budget_amount` > 0 (tính cả dòng đã xóa mềm). Mỗi lần đổi ghi `activity_logs` với `action = currency.change` |
| timezone | VARCHAR(40) | Ví dụ `Asia/Ho_Chi_Minh`; dùng để xác định "hôm nay" |
| standard\_daily\_hours | DECIMAL(4,2) | Số giờ chuẩn một ngày, mặc định `8.00` |
| ot\_weekday\_multiplier | DECIMAL(4,2) | Hệ số giờ vượt ngày thường, mặc định `1.50` |
| ot\_weekend\_multiplier | DECIMAL(4,2) | Hệ số Thứ Bảy, Chủ nhật, mặc định `2.00` |
| ot\_holiday\_multiplier | DECIMAL(4,2) | Hệ số ngày lễ, mặc định `3.00` |

**`users` – Tài khoản và vai trò trong công ty**

| Trường | Kiểu | Ghi chú |
| --- | --- | --- |
| id | BIGINT UNSIGNED |  |
| email | VARCHAR(191) | Duy nhất trong toàn hệ thống, lưu chữ thường |
| password | VARCHAR(255) | Bản băm bcrypt; rỗng khi chưa kích hoạt |
| remember\_token | VARCHAR(100) | "Ghi nhớ đăng nhập" |
| email\_verified\_at | TIMESTAMP | Ghi khi kích hoạt qua thư mời |
| two\_factor\_secret | TEXT | Mã hóa; dùng cho xác minh 2 bước |
| two\_factor\_recovery\_codes | TEXT | Mã hóa; danh sách mã dự phòng của xác minh 2 bước, mỗi mã dùng một lần |
| two\_factor\_confirmed\_at | TIMESTAMP | Rỗng = chưa bật 2 bước; với `admin` thì hiện thanh nhắc bật |
| full\_name | VARCHAR(100) | Bắt buộc |
| avatar\_path | VARCHAR(255) |  |
| locale | VARCHAR(5) | `vi` · `ja` · `en`; theo người, không theo công ty |
| role\_id | BIGINT → roles | Vai trò trong công ty: `admin` Quản lý · `pm` Trưởng nhóm · `member` Nhân viên · `guest` Khách |
| job\_title | VARCHAR(100) | Chức danh, ví dụ "Kế toán" |
| status | VARCHAR(20) | pending chờ kích hoạt · active · locked |
| locked\_reason | VARCHAR(255) |  |
| last\_login\_at | TIMESTAMP |  |

Số lần đăng nhập sai (tối đa 5 lần, khóa 15 phút) do bộ giới hạn tốc độ của Laravel đếm trong cache, không lưu bảng riêng.

**`roles` – Vai trò** (4 vai trò có sẵn)

| Trường | Kiểu | Ghi chú |
| --- | --- | --- |
| id | BIGINT UNSIGNED |  |
| code | VARCHAR(20) | `admin` Quản lý (toàn quyền) · `pm` Trưởng nhóm · `member` Nhân viên · `guest` Khách; duy nhất |
| name\_key | VARCHAR(60) | Mã chữ để dịch, ví dụ `role.pm` |
| is\_system | TINYINT(1) | Vai trò có sẵn, không xóa được |

**`permissions` – Danh sách quyền**

| Trường | Kiểu | Ghi chú |
| --- | --- | --- |
| id | BIGINT UNSIGNED |  |
| code | VARCHAR(60) | Duy nhất, ví dụ `process.close`, `task.assign`, `cost.view`, `time.approve`, `holiday.manage` |
| group\_code | VARCHAR(20) | overview, process, task, document, qa, cost, admin |
| name\_key | VARCHAR(60) | Mã chữ để dịch |

**`role_permissions` – Vai trò nào có quyền nào** (hiển thị ở tab "Bảng quyền theo vai trò")

Bản đầu quyền **cố định**: seeder nạp đúng bảng quyền ở đặc tả F-USR-01, không có màn hình chỉnh. Mọi kiểm tra quyền đi qua một chỗ duy nhất (vai trò có quyền trong bảng này **và** đúng phạm vi: dự án tham gia, quá trình mình là trưởng nhóm), nên sau này mở chức năng bật/tắt từng ô chỉ cần thêm màn hình chỉnh.

| Trường | Kiểu | Ghi chú |
| --- | --- | --- |
| role\_id | BIGINT → roles | Khóa chính gồm 2 trường |
| permission\_id | BIGINT → permissions | Vai trò `admin` luôn đủ mọi quyền, không gỡ được |

**`project_members` – Quyền theo từng dự án**

| Trường | Kiểu | Ghi chú |
| --- | --- | --- |
| project\_id | BIGINT → projects | Khóa chính gồm 2 trường |
| user\_id | BIGINT → users | Người dùng phải đang `active` |
| project\_role | VARCHAR(20) | `view` chỉ xem · `member` thành viên |

Không có dòng = "Không tham gia". Quyền của vai trò `pm` và `member` chỉ có hiệu lực trong dự án người đó có dòng ở bảng này. Bảng này **không** chứa trưởng nhóm; trưởng nhóm gắn với từng quá trình (`processes.lead_id`).

**Tạo dự án và trưởng nhóm theo quá trình:** chỉ `admin` (Quản lý) tạo dự án (`projects.created_by`), sửa thiết lập và thành viên dự án, mở quá trình mới. Khi mở quá trình phải chọn đúng một trưởng nhóm (`processes.lead_id`, bắt buộc): người được chọn **phải có vai trò `pm` hoặc `admin`** và đang `active`; nếu chưa có dòng `project_members` thì hệ thống tự thêm với `project_role = member`. Trưởng nhóm của quá trình có quyền quản trị **chỉ quá trình đó**: giao/sửa việc, xác nhận/trả lại việc, duyệt giờ, quản lý tài liệu, đóng và nghiệm thu. Đổi trưởng nhóm (chỉ `admin`, khi quá trình chưa khóa): trong một giao dịch ghi `lead_id` mới, người mới được thêm vào `project_members` nếu chưa có, người cũ vẫn ở lại dự án; giờ đang chờ duyệt của quá trình tự chuyển cho người mới (vì quyền xét theo `lead_id` hiện tại); ghi `activity_logs` với `action = process.lead_change`.

**`invitations` – Lời mời**

| Trường | Kiểu | Ghi chú |
| --- | --- | --- |
| id | BIGINT UNSIGNED |  |
| email | VARCHAR(191) | Người được mời |
| role\_id | BIGINT → roles | Vai trò sẽ có khi kích hoạt |
| project\_roles | JSON | Ví dụ `{"12":"member"}` (mã dự án → quyền) |
| token\_hash | CHAR(64) | Bản băm của mã trong liên kết mời |
| invited\_by | BIGINT → users |  |
| expires\_at | TIMESTAMP | 7 ngày sau khi mời |
| accepted\_at | TIMESTAMP | Rỗng = chưa kích hoạt |

Không mời được email đã có tài khoản; nếu tài khoản đang bị khóa thì Quản lý mở khóa thay vì mời lại.

## 2. Dự án và quá trình

Một dự án gồm nhiều **quá trình** (v0.1, v1.0, v1.1…). Mọi công việc, tài liệu, câu hỏi và giờ làm việc đều gắn với một quá trình. Phục vụ Tổng quan, Lịch sử dự án và form Mở quá trình mới.

**`projects` – Dự án**

| Trường | Kiểu | Ghi chú |
| --- | --- | --- |
| id | BIGINT UNSIGNED |  |
| name | VARCHAR(150) | Ví dụ "Ra mắt website" |
| code | VARCHAR(10) | Mã viết tắt, duy nhất, chữ in hoa không dấu, ví dụ WEB |
| description | TEXT | Mô tả ngắn |
| client\_name | VARCHAR(150) | Khách hàng / bộ phận yêu cầu |
| created\_by | BIGINT → users | Quản lý đã tạo dự án |
| color | CHAR(7) | Màu nhận diện trên menu, ví dụ `#3B82F6` |
| status | VARCHAR(20) | `active` đang làm · `done` đã hoàn thành · `archived` |
| start\_date | DATE |  |
| target\_date | DATE | Hạn ra mắt theo kế hoạch |
| forecast\_date | DATE | Ngày dự kiến xong, quản lý cập nhật |
| budget\_amount | BIGINT | Ngân sách, theo loại tiền ở `company_settings.currency` |
| status\_note | VARCHAR(255) | Một dòng nhận xét hiện ở Tổng quan |

**`processes` – Quá trình**

| Trường | Kiểu | Ghi chú |
| --- | --- | --- |
| id | BIGINT UNSIGNED |  |
| project\_id | BIGINT → projects |  |
| code | VARCHAR(20) | Ví dụ `v1.0`; duy nhất trong một dự án |
| name | VARCHAR(150) | Tên giai đoạn |
| type | VARCHAR(20) | `build` chế tạo · `edit` chỉnh sửa · `request` thay đổi theo yêu cầu · `other` |
| type\_other | VARCHAR(100) | Chữ tự nhập khi chọn `other` |
| change\_level | VARCHAR(20) | `minor` nhỏ · `major` lớn · `hotfix` vá lỗi khẩn · `other` |
| change\_level\_other | VARCHAR(100) | Chữ tự nhập khi chọn `other` |
| source | VARCHAR(20) | `customer` · `management` · `partner` · `defect` · `regulation` · `other` |
| source\_other | VARCHAR(100) | Chữ tự nhập khi chọn `other` |
| reason | TEXT | Lý do của quá trình |
| lead\_id | BIGINT → users | Bắt buộc. Trưởng nhóm của quá trình: duyệt giờ, giao việc, đóng quá trình này. Phải có vai trò `pm` hoặc `admin` và đang `active`; chỉ `admin` chọn và đổi |
| start\_date | DATE |  |
| planned\_end\_date | DATE | Phải từ `start_date` trở đi |
| actual\_end\_date | DATE | Ghi khi đóng quá trình; xóa về rỗng khi mở lại |
| status | VARCHAR(20) | `draft` nháp · `doing` đang làm · `done` đã đóng. `admin` mở lại được: `done` → `doing` |
| locked\_at | TIMESTAMP | Có giá trị = đã khóa, chỉ được xem. Ghi khi đóng, xóa về rỗng khi mở lại |
| previous\_process\_id | BIGINT → processes | Quá trình liền trước, để mang theo việc và câu hỏi |
| created\_by | BIGINT → users |  |

## 3. Chi phí nhân sự và ngày lễ

"Ngân sách đã dùng" chỉ gồm **chi phí nhân sự** = tổng (giờ làm × đơn giá theo giờ × hệ số làm thêm), không có chi phí khác. Giờ làm phải được **trưởng nhóm của quá trình hoặc Quản lý duyệt** mới được tính. Phục vụ trang **Quản lý chi phí**, trang **Thiết lập ngày lễ** (cả hai sẽ thiết kế) và ô "Ngân sách đã dùng" ở Tổng quan.

**Hệ số đơn giá** (lưu trong `company_settings`, Quản lý chỉnh được)

| Loại ngày | Giờ được tính | Hệ số |
| --- | --- | --- |
| Ngày thường (Thứ Hai–Thứ Sáu) | 8 giờ đầu trong ngày | × 1 |
| Ngày thường | Phần vượt quá 8 giờ trong ngày | × 1,5 |
| Thứ Bảy, Chủ nhật | Mọi giờ | × 2 |
| Ngày lễ | Mọi giờ | × 3 |

"8 giờ trong ngày" tính trên **tổng giờ của người đó trong ngày**, cộng mọi dự án. Ngày lễ rơi vào Thứ Bảy, Chủ nhật: đi làm đúng ngày lễ vẫn tính × 3, và đi làm ngày nghỉ bù của nó tính × 2.

**`holidays` – Ngày lễ** (trang Thiết lập ngày lễ)

| Trường | Kiểu | Ghi chú |
| --- | --- | --- |
| id | BIGINT UNSIGNED |  |
| holiday\_date | DATE | Duy nhất |
| name | VARCHAR(100) | Ví dụ "Giỗ Tổ Hùng Vương" |
| repeats\_yearly | TINYINT(1) | 1 = lặp lại cùng ngày dương lịch mỗi năm (ví dụ 1/1, 30/4, 1/5, 2/9) |
| kind | VARCHAR(20) | holiday = ngày lễ (đi làm × 3) · compensatory = ngày nghỉ bù (đi làm × 2 như Thứ Bảy, Chủ nhật). Mặc định holiday |
| compensates\_holiday\_id | BIGINT → holidays, NULL | Chỉ dùng khi kind = compensatory: ngày lễ rơi vào cuối tuần được bù. Duy nhất (một ngày lễ chỉ có một ngày nghỉ bù). Xóa ngày lễ thì xóa luôn ngày nghỉ bù (ON DELETE CASCADE) |
| created\_by | BIGINT → users |  |

Ngày lễ theo âm lịch (Tết, Giỗ Tổ) đổi ngày mỗi năm nên nhập riêng từng năm. Ngày lễ được dùng ở hai nơi: tính **số ngày làm việc** của công việc và tính **hệ số × 3** khi nhập giờ.

**Ngày nghỉ bù**: ngày lễ rơi vào Thứ Bảy, Chủ nhật thì công ty đặt một ngày nghỉ bù (một dòng `kind = compensatory`, trỏ về ngày lễ qua `compensates_holiday_id`). Quy tắc khi lưu: ngày nghỉ bù phải là Thứ Hai đến Thứ Sáu, không trùng ngày lễ khác, và không lặp lại hằng năm (`repeats_yearly = 0`). Màn hình gợi ý ngày làm việc đầu tiên sau ngày lễ. Ngày nghỉ bù không tính vào số ngày làm việc; đi làm ngày đó tính hệ số Thứ Bảy, Chủ nhật (× 2). Khi sao chép ngày lễ lặp lại sang năm sau, ngày nghỉ bù không được chép mà hệ thống nhắc đặt lại.

**`employee_rates` – Đơn giá theo giờ của nhân viên**

| Trường | Kiểu | Ghi chú |
| --- | --- | --- |
| id | BIGINT UNSIGNED |  |
| user\_id | BIGINT → users |  |
| hourly\_rate | BIGINT | Đơn giá giờ thường, ví dụ `250000` (đồng/giờ khi dùng VND) |
| effective\_from | DATE | Bắt buộc: áp dụng từ ngày này |
| effective\_to | DATE | Rỗng = "từ thời điểm này về sau"; có giá trị = chỉ áp dụng trong khoảng |
| note | VARCHAR(255) | Ví dụ "Tăng lương từ tháng 1" |
| created\_by | BIGINT → users |  |

Các khoảng của cùng một người trong cùng công ty **không được chồng nhau**. Thêm đơn giá mới "từ ngày X về sau" thì hệ thống tự đóng đơn giá đang mở vào ngày X trừ 1. Sửa hoặc xóa (mềm) một dòng đơn giá chỉ được khi chưa có `time_entries` **đã duyệt** nào trỏ tới nó (`rate_id`); sau đó tính lại các dòng giờ chưa duyệt trong khoảng cũ và mới; ghi `activity_logs` `rate.update` / `rate.delete`. Một người thuộc hai công ty có hai bảng đơn giá riêng.

**`time_entries` – Giờ làm việc**

| Trường | Kiểu | Ghi chú |
| --- | --- | --- |
| id | BIGINT UNSIGNED |  |
| user\_id | BIGINT → users | Người làm |
| task\_id | BIGINT → tasks |  |
| process\_id | BIGINT → processes | Lấy theo công việc, lưu sẵn để cộng nhanh |
| project\_id | BIGINT → projects | Lấy theo công việc, lưu sẵn để cộng nhanh |
| work\_date | DATE | Ngày làm |
| hours | DECIMAL(5,2) | Ví dụ `3.50`; từ 0,25 đến 24 |
| note | VARCHAR(255) |  |
| day\_type | VARCHAR(20) | `weekday` · `weekend` · `holiday`; ngày nghỉ bù xếp vào weekend; tự xác định từ `work_date` |
| regular\_hours | DECIMAL(5,2) | Phần giờ tính × 1 (chỉ có ở ngày thường) |
| overtime\_hours | DECIMAL(5,2) | Phần giờ tính theo hệ số |
| multiplier | DECIMAL(4,2) | 1,5 · 2 · 3, lấy từ công ty lúc tính |
| rate\_id | BIGINT → employee\_rates | Đơn giá đang áp dụng vào `work_date`; rỗng = chưa có đơn giá (thành tiền tạm 0, không duyệt được) |
| hourly\_rate | BIGINT | Chép từ đơn giá lúc tính |
| cost\_amount | BIGINT | `hourly_rate × (regular_hours + overtime_hours × multiplier)`, làm tròn đến đơn vị tiền (đồng hoặc yên) |
| status | VARCHAR(20) | `submitted` đã gửi · `approved` đã duyệt · `rejected` bị trả lại |
| reviewed\_by | BIGINT → users | Trưởng nhóm của quá trình hoặc Quản lý (`admin`) đã duyệt hoặc trả lại; có thể là chính người làm |
| reviewed\_at | TIMESTAMP |  |
| reject\_reason | VARCHAR(255) | Bắt buộc khi trả lại |
| progress\_log\_id | BIGINT → task\_progress\_logs | Nếu giờ được nhập cùng lần cập nhật tiến độ |

**Cách tính khi có nhiều dòng trong một ngày**: mỗi khi thêm, sửa hoặc trả lại một dòng, hệ thống tính lại mọi dòng *chưa duyệt* của người đó trong ngày đó. Các dòng xếp theo thời điểm nhập: 8 giờ đầu tính giờ thường, phần sau tính hệ số 1,5. Dòng đã duyệt giữ nguyên chi phí. Nếu đổi ngày lễ hoặc đơn giá trong quá khứ, chỉ các dòng chưa duyệt được tính lại. Màn hình **Việc của tôi** cần thêm ô "Số giờ đã làm" khi cập nhật tiến độ.

## 4. Yêu cầu, kết quả và nghiệm thu

Mỗi quá trình đi theo vòng: **yêu cầu** (Y1, Y2… khai lúc mở) → **công việc** → **nghiệm thu**. Danh sách yêu cầu cũng chính là nội dung tab "Kết quả thay đổi" ở Lịch sử dự án; không có bảng kết quả riêng và form Đóng quá trình không chốt kết quả.

**`requirements` – Hạng mục yêu cầu** (nguồn của tab "Kết quả thay đổi")

| Trường | Kiểu | Ghi chú |
| --- | --- | --- |
| id | BIGINT UNSIGNED |  |
| process\_id | BIGINT → processes |  |
| seq | SMALLINT UNSIGNED | Số thứ tự để hiện Y1, Y2…; duy nhất trong quá trình |
| kind | VARCHAR(20) | `add` thêm mới · `edit` sửa · `remove` bỏ (so với quá trình trước) |
| title | VARCHAR(255) | Ví dụ "Thêm lựa chọn giao hàng hỏa tốc" |
| note | TEXT | Ghi chú giải thích; không bắt buộc |

Trưởng nhóm của quá trình hoặc `admin` thêm, sửa, xóa được khi quá trình chưa khóa; khóa rồi chỉ đọc (quy tắc 1).

**`acceptances` – Nghiệm thu** (mỗi quá trình tối đa một dòng; tạo ở lần đóng đầu tiên, các lần đóng sau cập nhật chính dòng đó. Lịch sử đóng và mở lại nằm ở `activity_logs` với `process.close`, `process.reopen`)

| Trường | Kiểu | Ghi chú |
| --- | --- | --- |
| id | BIGINT UNSIGNED |  |
| process\_id | BIGINT → processes | Duy nhất |
| result | VARCHAR(20) | `pass` đạt · `conditional` đạt có điều kiện · `fail` không đạt; không bắt buộc |
| approver\_id | BIGINT → users | Người ký duyệt trong công ty; không bắt buộc |
| approver\_label | VARCHAR(100) | Tên người duyệt bên ngoài, ví dụ "Khách hàng"; không bắt buộc |
| note | TEXT | Không bắt buộc |
| minutes\_document\_id | BIGINT → documents | Biên bản nghiệm thu; không bắt buộc |
| closed\_by | BIGINT → users | Người đóng lần gần nhất |
| closed\_at | TIMESTAMP | Lần đóng gần nhất; cùng lúc ghi `processes.locked_at` |

## 5. Công việc và tiến độ

Trưởng nhóm của quá trình (hoặc Quản lý) tạo và giao việc ở **Bảng phân công việc**; người được giao cập nhật tiến độ và số giờ ở **Việc của tôi**. Mỗi lần cập nhật là một dòng mới trong nhật ký, không ghi đè.

**`tasks` – Công việc**

| Trường | Kiểu | Ghi chú |
| --- | --- | --- |
| id | BIGINT UNSIGNED |  |
| process\_id | BIGINT → processes |  |
| requirement\_id | BIGINT → requirements | Hạng mục Y1, Y2… mà việc phục vụ; không bắt buộc |
| title | VARCHAR(255) | Bắt buộc |
| description | TEXT | Mô tả cho người làm |
| assignee\_id | BIGINT → users | Bắt buộc; phải là thành viên của dự án |
| priority | VARCHAR(20) | `urgent` ngay lập tức · `high` cao · `normal` bình thường · `low` thấp |
| start\_date | DATE |  |
| due\_date | DATE | Bắt buộc; cảnh báo nếu sau `processes.planned_end_date` |
| planned\_days | SMALLINT UNSIGNED | Tự tính: số ngày làm việc từ `start_date` đến `due_date`, bỏ Thứ Bảy, Chủ nhật và ngày lễ trong bảng holidays; tối thiểu 1 |
| weight\_override | DECIMAL(6,2) | Trưởng nhóm của quá trình hoặc Quản lý tự nhập; rỗng = dùng `planned_days` |
| progress\_pct | TINYINT UNSIGNED | 0–100; lấy từ lần cập nhật gần nhất |
| status | VARCHAR(20) | `todo` Chưa làm · `doing` Đang làm · `review` Đã làm, chờ kiểm tra · `rework` Lỗi, sửa lại · `done` Hoàn thành · `cancelled` Hủy. Cách chuyển: xem "Trạng thái công việc" bên dưới |
| needs\_help | TINYINT(1) | 1 khi người làm báo đang vướng mắc; tự về 0 khi báo hoàn thành, xác nhận hoàn thành hoặc hủy việc |
| carried\_from\_task\_id | BIGINT → tasks | Việc chuyển sang từ quá trình trước |
| completed\_at | TIMESTAMP | Ghi khi trưởng nhóm xác nhận Hoàn thành; xóa về rỗng khi mở lại |
| created\_by | BIGINT → users |  |

**Trọng số** của việc = `weight_override` nếu quản lý đã nhập, nếu không thì = `planned_days`. `planned_days` được tính lại mỗi khi đổi ngày bắt đầu hoặc hạn chót. "Quá hạn" không lưu thành trường riêng mà tính lúc hiển thị: `due_date` đã qua và `status` là `todo`, `doing` hoặc `rework`. Việc `review` qua hạn **không** tính trễ (người làm đã báo xong) nhưng hiện ở khối Rủi ro là "chờ kiểm tra đã qua hạn".

**Trạng thái công việc** (mọi lần chuyển đều ghi một dòng `task_progress_logs`):

| Từ | Sang | Ai làm | Điều kiện |
| --- | --- | --- | --- |
| (tạo mới) | `todo` | Trưởng nhóm của quá trình, Quản lý | Tiến độ 0% |
| `todo` · `doing` | `todo` · `doing` | Người được giao | Cập nhật %: 0% là `todo`, 1–99% là `doing` |
| `todo` · `doing` · `rework` | `review` | Người được giao | Tiến độ 100% và bấm "Báo hoàn thành"; trưởng nhóm nhận thông báo |
| `review` | `done` | Trưởng nhóm của quá trình, Quản lý | "Xác nhận hoàn thành"; ghi `completed_at` |
| `review` | `rework` | Trưởng nhóm của quá trình, Quản lý | "Trả lại", **bắt buộc lý do**; người làm nhận thông báo. % giữ nguyên, người làm tự hạ % ở Việc của tôi |
| `rework` | `rework` | Người được giao | Cập nhật % (0–100) vẫn giữ `rework` cho đến khi báo hoàn thành lại |
| mọi trạng thái trừ `done` | `cancelled` | Trưởng nhóm của quá trình, Quản lý | "Hủy", **bắt buộc lý do** |
| `done` | `rework` | Trưởng nhóm của quá trình, Quản lý | "Mở lại", **bắt buộc lý do**; xóa `completed_at` |
| `cancelled` | theo % hiện tại | Trưởng nhóm của quá trình, Quản lý | "Mở lại", **bắt buộc lý do**: 0% → `todo`, 1–99% → `doing`, 100% → `review` |

Quá trình đã khóa thì không chuyển trạng thái được. Việc `cancelled` không tính vào tiến độ quá trình.

**`task_progress_logs` – Nhật ký cập nhật tiến độ** (chỉ thêm, không sửa)

| Trường | Kiểu | Ghi chú |
| --- | --- | --- |
| id | BIGINT UNSIGNED |  |
| task\_id | BIGINT → tasks |  |
| user\_id | BIGINT → users | Người thực hiện (người làm, hoặc trưởng nhóm/Quản lý khi xác nhận, trả lại, hủy, mở lại) |
| action | VARCHAR(20) | `progress` cập nhật % · `submit` báo hoàn thành · `confirm` xác nhận · `return` trả lại · `cancel` hủy · `reopen` mở lại |
| pct\_before | TINYINT UNSIGNED |  |
| pct\_after | TINYINT UNSIGNED | 0–100 |
| status\_before | VARCHAR(20) | Trạng thái trước |
| status\_after | VARCHAR(20) | Trạng thái sau |
| note | TEXT | "Đã làm được gì?" hoặc lý do; bắt buộc khi tiến độ giảm và khi `return`, `cancel`, `reopen` |
| needs\_help | TINYINT(1) |  |
| created\_at | TIMESTAMP |  |

Mỗi dòng mới tự cập nhật `tasks.progress_pct` và `tasks.status` theo bảng "Trạng thái công việc" ở trên. Nếu người làm nhập số giờ cùng lúc, hệ thống tạo thêm một dòng `time_entries`.

## 6. Tài liệu

File thật nằm trong **kho lưu trữ file** của Laravel (ổ đĩa máy chủ, hoặc kho tương thích S3); database chỉ lưu thông tin về file. Mỗi tài liệu thuộc một quá trình, có thể gắn thêm vào một công việc hoặc một câu hỏi. Câu trả lời không có tệp đính kèm.

**Phiên bản:** mỗi phiên bản là một dòng `documents`. Bản đầu có `version_no = 1`, `root_document_id` rỗng. Bấm "Tải phiên bản mới" tạo dòng mới với `root_document_id` = id bản đầu, `version_no` tăng 1, chép `process_id`, `task_id`, `question_id`, `kind` từ bản đầu. Bản mới nhất là dòng có `version_no` lớn nhất trong nhóm. Xóa mềm tài liệu là xóa mềm mọi dòng trong nhóm.

**`documents` – Tài liệu**

| Trường | Kiểu | Ghi chú |
| --- | --- | --- |
| id | BIGINT UNSIGNED |  |
| project\_id | BIGINT → projects |  |
| process\_id | BIGINT → processes | Bắt buộc |
| task\_id | BIGINT → tasks | Không bắt buộc |
| question\_id | BIGINT → questions | Tệp đính kèm câu hỏi; không bắt buộc |
| root\_document\_id | BIGINT → documents | Bản đầu của tài liệu; rỗng = chính dòng này là bản đầu |
| version\_no | SMALLINT UNSIGNED | 1, 2, 3…; duy nhất trong nhóm (`root_document_id` hoặc `id`) |
| name | VARCHAR(255) | Tên hiển thị |
| kind | VARCHAR(20) | `requirement` yêu cầu · `design` thiết kế · `change` chỉnh sửa · `minutes` biên bản · `other` khác |
| disk | VARCHAR(20) | Ổ lưu, ví dụ `local` hoặc `s3` |
| storage\_path | VARCHAR(500) | Ví dụ `project-12/v1.0/<tên ngẫu nhiên>` |
| original\_name | VARCHAR(255) | Tên file lúc tải lên |
| extension | VARCHAR(20) | Viết thường, ví dụ `pdf` |
| mime\_type | VARCHAR(100) | Do máy chủ tự nhận diện, không tin theo trình duyệt |
| size\_bytes | BIGINT UNSIGNED | Tối đa 52 428 800 (50 MB) |
| uploaded\_by | BIGINT → users |  |
| deleted\_at | TIMESTAMP | Xóa mềm; không xóa được khi quá trình đã khóa |

**Quy tắc tải file**

- Dung lượng **tối đa 50 MB mỗi file**.
- **Cho phép mọi loại file, trừ file chứa mã chạy được**. Danh sách chặn (kiểm tra cả đuôi file lẫn nội dung thật): `php` `phtml` `js` `mjs` `ts` `html` `htm` `svg` `xml` `py` `rb` `pl` `sh` `bash` `bat` `cmd` `ps1` `vbs` `exe` `msi` `dll` `com` `scr` `jar` `apk` `app`.
- File được lưu với **tên ngẫu nhiên**, ở chỗ không truy cập trực tiếp được từ web; người dùng tải về qua đường dẫn có kiểm tra quyền.
- File nén (`zip`, `rar`, `7z`) được phép nhưng không tự giải nén trên máy chủ.

## 7. Hỏi và đáp

Câu hỏi và câu trả lời tách hai bảng để **giữ được mọi câu trả lời cũ** qua các quá trình (khung tím "Đã thay đổi so với v1.0" trên giao diện).

**`questions` – Câu hỏi**

| Trường | Kiểu | Ghi chú |
| --- | --- | --- |
| id | BIGINT UNSIGNED |  |
| process\_id | BIGINT → processes | Quá trình mà câu hỏi đang thuộc về |
| task\_id | BIGINT → tasks | Không bắt buộc |
| title | VARCHAR(255) | Tiêu đề câu hỏi; bắt buộc |
| body | TEXT | Nội dung câu hỏi |
| asked\_by | BIGINT → users |  |
| asked\_by\_label | VARCHAR(100) | Nguồn không phải người dùng, ví dụ "Từ biên bản họp" |
| asked\_to | BIGINT → users | Người cần trả lời |
| urgent | TINYINT(1) | Nhãn "Gấp" |
| status | VARCHAR(20) | `open` chờ trả lời · `answered` đã trả lời. Không có trạng thái đóng. Thêm câu trả lời → `answered`; người hỏi hỏi tiếp → `open` |
| carried\_from\_question\_id | BIGINT → questions | Câu hỏi chuyển sang từ quá trình trước |

**`answers` – Câu trả lời** (chỉ thêm, không sửa)

| Trường | Kiểu | Ghi chú |
| --- | --- | --- |
| id | BIGINT UNSIGNED |  |
| question\_id | BIGINT → questions |  |
| process\_id | BIGINT → processes | Quá trình lúc trả lời, để hiện "đổi ở v1.2" |
| body | TEXT |  |
| answered\_by | BIGINT → users | Người viết dòng này (người trả lời, hoặc người hỏi khi `kind = followup`) |
| kind | VARCHAR(20) | `first` trả lời đầu · `replace` thay thế · `supplement` bổ sung · `followup` người hỏi hỏi tiếp |
| superseded\_by | BIGINT → answers | Câu trả lời đã thay nó; rỗng = còn hiệu lực |
| created\_at | TIMESTAMP |  |

Một câu trả lời `replace` mới sẽ ghi `superseded_by` cho các câu cũ; câu cũ vẫn còn và vẫn hiện trong lịch sử. Dòng `followup` chỉ người hỏi (`questions.asked_by`) viết được và đưa câu hỏi về `open`. Khi quá trình đã khóa: thêm được dòng `first`, `replace`, `supplement`; không thêm được `followup` (quy tắc 1).

## 8. Hệ thống

Ba bảng dùng chung cho mọi màn hình: thông báo, nhật ký hoạt động và bản dịch dữ liệu.

**`notifications` – Thông báo** (đúng bảng thông báo có sẵn của Laravel, thêm cột `email_sent_at`)

| Trường | Kiểu | Ghi chú |
| --- | --- | --- |
| id | CHAR(36) | Mã do Laravel sinh |
| notifiable\_type, notifiable\_id | VARCHAR, BIGINT | Người nhận (luôn là `users`); cách lưu chuẩn của Laravel |
| type | VARCHAR(60) | Ví dụ `task.assigned`, `task.due_soon`, `question.asked`, `task.needs_help` |
| data | JSON | Dữ liệu để ghép câu theo ngôn ngữ người nhận |
| read\_at | TIMESTAMP | Rỗng = chưa đọc |
| email\_sent\_at | TIMESTAMP | Rỗng = chưa gửi email |

Nội dung thông báo và email không lưu sẵn thành câu, mà ghép lúc gửi theo `users.locale` của người nhận. Email gửi qua hàng đợi (queue) của Laravel.

**`activity_logs` – Nhật ký hoạt động** (chỉ thêm, không sửa, không xóa)

| Trường | Kiểu | Ghi chú |
| --- | --- | --- |
| id | BIGINT UNSIGNED |  |
| actor\_id | BIGINT → users | Người thực hiện |
| action | VARCHAR(60) | Ví dụ `process.open`, `process.close`, `role.change`, `rate.change` |
| entity\_type | VARCHAR(40) | Ví dụ `task`, `process` |
| entity\_id | BIGINT UNSIGNED |  |
| project\_id | BIGINT → projects | Để lọc theo dự án |
| data | JSON | Giá trị trước và sau khi đổi |
| ip\_address | VARCHAR(45) |  |
| created\_at | TIMESTAMP |  |

Không bị tác vụ dọn dữ liệu 90 ngày xóa. Phục vụ "Hoạt động gần đây" ở trang Thành viên và truy vết ai đổi quyền hay đơn giá.

**`content_translations` – Bản dịch dữ liệu** (khi bấm nút "Dịch")

| Trường | Kiểu | Ghi chú |
| --- | --- | --- |
| id | BIGINT UNSIGNED |  |
| entity\_type | VARCHAR(40) | Ví dụ `task`, `question`, `answer` |
| entity\_id | BIGINT UNSIGNED |  |
| field | VARCHAR(40) | Ví dụ `title`, `body` |
| locale | VARCHAR(5) | `vi` · `ja` · `en` |
| text | TEXT | Bản dịch |
| source\_hash | CHAR(64) | Băm của bản gốc; bản gốc đổi thì dịch lại |
| translated\_by | VARCHAR(20) | `claude` · `user` |

Duy nhất theo (`entity_type`, `entity_id`, `field`, `locale`). Bản gốc vẫn nằm nguyên ở bảng của nó.

## Quy tắc toàn vẹn và chỉ số tự động

Vì MySQL và MariaDB không có phân quyền theo dòng, các quy tắc dưới đây nằm ở hai lớp: **ràng buộc trong cơ sở dữ liệu** (khóa ngoại, duy nhất) và **Laravel** (Policy, Gate, kiểm tra dữ liệu nhập, giao dịch).

**Quy tắc bắt buộc**

1. **Quá trình đã khóa chỉ được đọc.** Khi `processes.locked_at` có giá trị, mọi thao tác thêm, sửa, xóa trên `tasks`, `documents`, `requirements`, `questions`, `time_entries` của nó bị từ chối. **Ngoại lệ:** vẫn thêm được dòng `answers` (trừ `kind = followup`) cho câu hỏi của quá trình đó, và `questions.status` được cập nhật theo câu trả lời.
2. **Đóng quá trình** chạy trong một giao dịch và chỉ thành công khi: không còn dòng `time_entries` chờ duyệt của quá trình, và người đóng là trưởng nhóm của quá trình (`processes.lead_id`) hoặc `admin`. Biên bản, kết quả nghiệm thu, việc chưa xong, câu hỏi chưa trả lời **không** chặn việc đóng; việc và câu hỏi giữ nguyên trạng thái. **Mở lại** chỉ `admin`, bắt buộc lý do: `status` về `doing`, xóa `locked_at` và `actual_end_date`, ghi `activity_logs` `process.reopen`; `time_entries` đã duyệt vẫn không sửa được (quy tắc 8).
3. **Người được giao việc** phải có dòng trong `project_members` của dự án đó, với quyền `member`.
4. **Chỉ người được giao** mới cập nhật tiến độ và nhập giờ cho việc đó.
5. **Ai duyệt giờ**: người duyệt (hoặc trả lại) một dòng giờ phải là **Quản lý** (vai trò `admin`, duyệt được giờ của mọi quá trình) hoặc **trưởng nhóm của quá trình chứa dòng giờ đó** (`processes.lead_id` với `processes.id = time_entries.process_id`). Trưởng nhóm của quá trình khác, kể cả cùng dự án, không duyệt được. Người duyệt **được tự duyệt giờ của chính mình**; mỗi lần tự duyệt ghi một dòng `activity_logs` với `action = time.self_approve` để Quản lý xem lại. Quyền duyệt xét theo `lead_id` **hiện tại**, nên khi đổi trưởng nhóm thì giờ đang chờ duyệt tự chuyển cho người mới.
6. **Đơn giá không chồng nhau.** Mỗi người, mỗi ngày chỉ có đúng một đơn giá đang áp dụng. Nhập giờ vào ngày không có đơn giá vẫn được nhận (`rate_id` rỗng, thành tiền tạm 0) nhưng **không duyệt được** cho đến khi Quản lý (`admin`) thêm đơn giá; thêm đơn giá thì các dòng chưa duyệt đó tự tính lại.
7. **Không tự hạ quyền mình**: người dùng không đổi được vai trò của chính mình, và công ty luôn còn ít nhất một `admin` đang hoạt động.
8. **Dữ liệu chỉ thêm** (`task_progress_logs`, `answers`, `activity_logs`, `time_entries` đã duyệt) không có thao tác sửa hoặc xóa trong Laravel, kể cả với Quản lý.
9. **Quyền xem dự án**: người dùng chỉ thấy dự án có mình trong `project_members`; vai trò `admin` (Quản lý) thấy mọi dự án. Thành viên, ngày lễ và ngày nghỉ bù, đơn giá, hệ số làm thêm, việc tạo dự án, thành viên dự án và mở quá trình mới chỉ `admin` quản lý. Trưởng nhóm xem được chi phí của dự án có quá trình mình đang hoặc đã là trưởng nhóm.
10. **Dọn dữ liệu**: tác vụ hằng đêm (Laravel Scheduler, lệnh `gonviec:purge-trashed`) xóa hẳn các dòng có `deleted_at` quá 90 ngày và file đi kèm. Giờ làm **đã duyệt** không bao giờ bị xóa hẳn; việc còn giờ đã duyệt được giữ lại (lịch sử chi phí). Xóa hẳn việc thì xóa luôn nhật ký tiến độ và giờ chưa duyệt của việc đó; xóa hẳn câu hỏi thì xóa luôn câu trả lời. Dòng còn được dữ liệu khác tham chiếu (ví dụ dự án còn quá trình) thì bỏ qua.

**Chỉ số tính tự động, không nhập tay**

| Chỉ số | Cách tính | Hiện ở |
| --- | --- | --- |
| Trọng số việc | `weight_override`, nếu rỗng thì `planned_days` | Bảng phân công (quản lý sửa được) |
| Tiến độ quá trình | Σ(`progress_pct` × trọng số) ÷ Σ trọng số, bỏ việc `cancelled` | Lịch sử dự án, Bảng phân công |
| Tiến độ dự án | Tiến độ của quá trình đang làm (`status = doing`); có nhiều quá trình đang làm thì lấy quá trình **mở gần nhất**; không có quá trình nào đang làm thì lấy quá trình mở gần nhất (đã đóng); chưa có quá trình nào thì 0% | Tổng quan, Quản lý chi phí |
| Tiến độ kế hoạch | Số ngày đã qua ÷ tổng số ngày của quá trình | Vạch đen ở Tổng quan |
| Việc quá hạn | `due_date` < hôm nay (theo múi giờ công ty) và `status` là `todo`, `doing` hoặc `rework` | Mọi màn hình |
| Chi phí nhân sự | Σ `time_entries.cost_amount` có `status = approved` | Tổng quan, Quản lý chi phí |
| Ngân sách đã dùng (%) | Chi phí nhân sự ÷ `projects.budget_amount` | Tổng quan |
| Số ngày trễ | `forecast_date` − `target_date` | Tổng quan |
| Đèn tín hiệu | Theo bảng ngưỡng bên dưới | Tổng quan |

**Ngưỡng đèn tín hiệu** (đã chốt; cố định trong tệp cấu hình `config/gonviec.php`, không lưu trong database, không có màn hình chỉnh)

| Đèn | Điều kiện |
| --- | --- |
| Đỏ – Có rủi ro | Trễ hơn 5 ngày, hoặc % ngân sách đã dùng cao hơn % tiến độ từ 20 điểm trở lên |
| Vàng – Cần chú ý | Trễ 1–5 ngày, hoặc có việc ưu tiên `urgent`/`high` đang quá hạn |

"Trễ" là Số ngày trễ ở bảng trên; `forecast_date` rỗng thì coi là 0.
| Xanh – Đúng tiến độ | Các trường hợp còn lại |

**Chỉ mục cần tạo** để màn hình mở nhanh: `tasks(assignee_id, status)` cho Việc của tôi · `tasks(process_id)` · `tasks(due_date)` · `processes(lead_id)` · `time_entries(project_id, work_date)` · `time_entries(user_id, work_date)` · `employee_rates(user_id, effective_from)` · `holidays(holiday_date)` · `project_members(user_id)` · `questions(asked_to, status)` · `documents(process_id)` · `documents(question_id)` · `documents(root_document_id)` · `activity_logs(project_id, created_at)` · `notifications(notifiable_type, notifiable_id, read_at)`.

## Quyết định đã chốt

| Nội dung | Quyết định |
| --- | --- |
| Công nghệ | Laravel + MySQL 8 hoặc MariaDB 10.6 trở lên (máy phát triển dùng MariaDB của XAMPP) |
| Số công ty | Chỉ một công ty; công ty khác dùng thì cài bản riêng. Mỗi người một vai trò; vai trò cao nhất là Quản lý (`admin`) |
| Đăng nhập | Email và mật khẩu; xác minh 2 bước cho Quản lý (chưa bật thì hiện thanh nhắc) |
| Ngân sách đã dùng | Chỉ chi phí nhân sự: giờ làm × đơn giá theo giờ của từng nhân viên, đơn giá có thời gian áp dụng |
| Đơn giá làm thêm | Ngày thường quá 8 giờ × 1,5 · Thứ Bảy, Chủ nhật × 2 · Ngày lễ × 3 |
| Trưởng nhóm | Không có trưởng nhóm dự án; mỗi quá trình có đúng một trưởng nhóm (`processes.lead_id`) do Quản lý chọn |
| Duyệt giờ làm | Trưởng nhóm duyệt giờ của quá trình mình phụ trách; Quản lý duyệt được giờ của mọi quá trình |
| Trọng số công việc | Tự tính theo số ngày làm việc (bỏ Thứ Bảy, Chủ nhật, ngày lễ); quản lý được sửa |
| Ngày lễ | Có trang thiết lập ngày lễ và ngày nghỉ bù |
| Giới hạn file | Tối đa 50 MB; mọi loại file trừ file chứa mã chạy được |
| Dữ liệu xóa mềm | Giữ 90 ngày rồi xóa hẳn |
| Ngưỡng đèn tín hiệu | Theo bảng ở mục trên, cố định trong tệp cấu hình |
| Kết quả thay đổi | Lấy từ danh sách yêu cầu (`requirements`) khai lúc mở quá trình; không có bảng kết quả riêng |

Đã chốt thêm: ngày lễ rơi vào cuối tuần thì đặt ngày nghỉ bù (đi làm ngày lễ × 3, đi làm ngày nghỉ bù × 2); người duyệt (Trưởng nhóm hoặc Quản lý) tự duyệt được giờ của chính mình, có ghi nhật ký.
