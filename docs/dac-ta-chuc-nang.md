# TaskManagement – Đặc tả chức năng

Nov 26, 2026 · @Chuong

## 1. Phạm vi và quy ước chung

Tài liệu này mô tả **phần mềm phải làm gì**, dùng cùng với bản thiết kế giao diện (canvas "Web quản lý công việc") và tài liệu Database. Mỗi chức năng có mã (ví dụ `F-AUTH-01`) để Claude Code và người kiểm thử gọi tên. Phần "Tiêu chí chấp nhận" là điều kiện để coi một chức năng đã xong.

**Mục tiêu:** một trang web giúp công ty theo dõi dự án theo từng quá trình (giai đoạn), giao việc, cập nhật tiến độ, hỏi đáp, quản lý tài liệu và tính chi phí nhân sự theo giờ làm.

**Ngoài phạm vi bản đầu:** ứng dụng điện thoại riêng, chi phí ngoài nhân sự (mua sắm, thuê ngoài), tính lương, bản dịch nội dung (chỉ có nút chuyển ngôn ngữ, chữ giao diện dịch sau).

### Vai trò người dùng

| Vai trò | Mã | Làm được gì |
| --- | --- | --- |
| Quản lý | `admin` | Toàn quyền: tạo dự án, thành viên dự án, mở quá trình mới và chọn trưởng nhóm cho từng quá trình, thêm nhân viên, phân quyền, ngày lễ và nghỉ bù, đơn giá, hệ số làm thêm; xem mọi dự án, Tổng quan và chi phí; làm được mọi việc của trưởng nhóm ở mọi quá trình |
| Trưởng nhóm | `pm` | Trong **quá trình (giai đoạn) mình được chọn làm trưởng nhóm**: giao việc, xác nhận/trả lại việc, duyệt giờ (kể cả giờ của mình), trả lời câu hỏi, quản lý tài liệu, đóng và nghiệm thu quá trình đó |
| Nhân viên | `member` | Xem dự án mình tham gia, cập nhật tiến độ việc được giao, nhập giờ, hỏi đáp, xem và tải lên tài liệu; không xem ngân sách, chi phí |
| Khách / Đối tác | `guest` | Xem dự án được mời, đặt câu hỏi; không thấy chi phí, không xem và không tải tài liệu |

Hệ thống chạy cho **một công ty**; công ty khác muốn dùng thì cài một bản riêng. Mỗi người một tài khoản và một vai trò. Quyền `pm` và `member` chỉ có hiệu lực trong dự án người đó là thành viên.

**Trưởng nhóm theo từng quá trình:** dự án **không có** trưởng nhóm cố định. Mỗi quá trình có **đúng một trưởng nhóm**, do Quản lý chọn khi mở quá trình, chỉ chọn từ người có vai trò Trưởng nhóm hoặc Quản lý đang hoạt động. Quyền trưởng nhóm chỉ có hiệu lực trong quá trình đó; ở các quá trình khác của cùng dự án, người này là thành viên bình thường (nếu có tham gia). Một người có thể làm trưởng nhóm nhiều quá trình, ở một hay nhiều dự án. Chi tiết từng quyền nằm ở ma trận phân quyền (mục 5).

### Quy ước áp dụng cho mọi màn hình

- **Xóa mềm 90 ngày:** dự án, công việc, tài liệu, câu hỏi khi xóa chỉ bị ẩn; sau 90 ngày hệ thống xóa hẳn. Quản lý khôi phục được trong 90 ngày.
- **Không ghi đè lịch sử:** tiến độ, câu trả lời, giờ đã duyệt và nhật ký hoạt động chỉ thêm dòng mới, không sửa hoặc xóa.
- **Tệp đính kèm:** tối đa 50MB mỗi tệp; nhận mọi loại trừ tệp mã nguồn và tệp chạy được (ví dụ `.php`, `.js`, `.exe`, `.sh`, `.bat`).
- **Ngày giờ:** hiển thị theo giờ Việt Nam; định dạng ngày theo ngôn ngữ đang chọn: Tiếng Việt `dd/mm/yyyy`, English `mm/dd/yyyy`, 日本語 `yyyy/mm/dd`. Áp dụng cho cả chữ hiển thị và ô nhập ngày (ô nhập ngày không phụ thuộc ngôn ngữ của trình duyệt).
- **Tiền:** cả hệ thống dùng một loại tiền (VND hoặc JPY) do Quản lý chọn ở F-COST-01. Hiển thị theo loại tiền đó: `1.250.000 ₫` hoặc `¥1,250,000`. Không quy đổi tỷ giá.
- **Thao tác nguy hiểm** (xóa, đóng quá trình): phải bấm xác nhận lần hai.
- **Biểu mẫu:** báo lỗi ngay dưới ô sai, không xóa dữ liệu người dùng đã nhập; có "Lưu thay đổi" và "Hủy thay đổi" khi sửa nhiều mục.
- **Ghi nhật ký:** mọi thay đổi quan trọng (giao việc, đổi quyền, duyệt giờ, đổi ngày lễ, đơn giá) ghi vào nhật ký hoạt động.

## 2. Đăng nhập và ngôn ngữ

### F-AUTH-01 Đăng nhập bằng email và mật khẩu

- Nhập email, mật khẩu (có nút hiện/ẩn), ô "Ghi nhớ đăng nhập".
- Sai quá **5 lần** liên tiếp: khóa tạm 15 phút. Thông báo lỗi chung "Email hoặc mật khẩu không đúng", không tiết lộ email có tồn tại hay không.
- Tài khoản bị khóa: báo "Tài khoản đã bị khóa, liên hệ quản lý".
- **Xác minh 2 bước** (mã 6 số từ ứng dụng xác thực) dành cho Quản lý (`admin`):
  - Đã bật thì mỗi lần đăng nhập phải nhập mã (hoặc một mã dự phòng).
  - Chưa bật thì vẫn vào được hệ thống, nhưng mọi trang hiện **thanh nhắc** "Hãy bật xác minh 2 bước" kèm nút đến trang cài (quét mã QR, nhập mã 6 số, lưu mã dự phòng). Thanh nhắc không tắt được cho đến khi bật xong. Người được đổi sang vai trò Quản lý cũng vậy.
  - Vai trò khác không có xác minh 2 bước. Người bị đổi từ Quản lý sang vai trò khác thì xác minh 2 bước của họ bị xóa.
  - Trang cài đặt (mở từ thanh nhắc hoặc bấm vào tên ở cuối menu, chỉ Quản lý): bật (quét mã QR, nhập mã 6 số để xác nhận, nhận 8 mã dự phòng), tạo lại mã dự phòng, tự tắt (ví dụ khi đổi điện thoại; tắt xong thanh nhắc hiện lại). Vào trang này phải nhập lại mật khẩu.
  - Mã lấy từ ứng dụng xác thực, không gửi qua email, nên không có nút "Gửi lại mã".
  - Quản lý mất cả điện thoại lẫn mã dự phòng: người quản trị máy chủ chạy `php artisan gonviec:reset-2fa <email>` để tắt xác minh 2 bước của tài khoản đó (có ghi nhật ký).
- Sau khi đăng nhập, mỗi vai trò vào thẳng màn hình phù hợp: `admin`, `pm` → Tổng quan; `member` → Việc của tôi; `guest` → nếu được mời vào **một** dự án thì vào thẳng Lịch sử dự án đó, **nhiều** dự án thì vào trang danh sách gọn các dự án được mời để chọn, **chưa có** dự án nào thì trang báo "Bạn chưa được mời vào dự án nào".

### F-AUTH-02 Quên mật khẩu và kích hoạt tài khoản

- Quên mật khẩu: gửi email có đường dẫn đặt lại, hiệu lực 60 phút, dùng một lần. Luôn báo "Nếu email có trong hệ thống, bạn sẽ nhận được thư". Mỗi email nhận tối đa 1 thư mỗi phút; mỗi địa chỉ IP gửi tối đa 5 yêu cầu mỗi phút, quá thì báo "Vui lòng chờ một lát rồi thử lại".
- Người được mời mở đường dẫn trong thư mời để đặt mật khẩu lần đầu. Thư mời hiệu lực 7 ngày.
- Mật khẩu mới: ít nhất 8 ký tự, có chữ số, có chữ in hoa; nhập lại phải khớp. Điều kiện hiện ngay khi gõ.

### F-AUTH-03 Đăng xuất và ngôn ngữ

- Nút "Đăng xuất" ở cuối menu trái.
- Nút chuyển ngôn ngữ Tiếng Việt / 日本語 / English ở trang đăng nhập và menu trái; lựa chọn được nhớ theo người dùng. Bản đầu chỉ cần tiếng Việt đầy đủ; mọi chữ giao diện phải đặt trong tệp ngôn ngữ để dịch sau.

## 3. Dự án, quá trình và tài liệu

Luồng chính: **Tổng quan → bấm dự án → Lịch sử dự án → chọn quá trình → Bảng phân công việc.** Một dự án gồm nhiều quá trình nối tiếp (v1.0, v1.1, …); mỗi quá trình có công việc, tài liệu, hỏi đáp và biên bản nghiệm thu riêng.

### F-PRJ-00 Tạo dự án

- **Chỉ Quản lý** tạo được dự án, bằng nút "+ Tạo dự án" ở Tổng quan.
- Biểu mẫu: tên dự án, mã dự án (2–10 ký tự in hoa không dấu, duy nhất), màu nhận diện, mô tả, khách hàng / bộ phận yêu cầu, ngày bắt đầu, ngày kết thúc dự kiến, ngân sách nhân sự (theo loại tiền của hệ thống).
- Dự án **không có trưởng nhóm cố định**; trưởng nhóm được chọn cho từng quá trình ở F-PRJ-03.
- Chọn thành viên dự án, mỗi người là "Nhân viên" hoặc "Chỉ xem". Danh sách chọn gồm người **đang hoạt động** và **không phải Khách** (Quản lý vẫn có trong danh sách để chọn dự án mình trực tiếp làm việc). Mời khách/đối tác bằng **email và tên khách / đối tác** (bắt buộc) (chỉ xem và đặt câu hỏi).
- Không bỏ được thành viên đang là **trưởng nhóm của quá trình chưa đóng** hoặc đang có **việc chưa xong** trong dự án; màn hình báo rõ lý do (ví dụ "đang là trưởng nhóm v1.1", "còn 2 việc chưa xong").
- Màu nhận diện chọn trong 6 màu: Xanh dương `#3B82F6`, Cam `#F97316`, Tím `#A855F7`, Xanh lá `#22C55E`, Hồng `#EC4899`, Xám `#64748B`. Mời khách dùng chung luồng mời của F-USR-01: email chưa có tài khoản thì tạo tài khoản Khách chờ kích hoạt và gửi thư mời, khách được "Chỉ xem" dự án này khi kích hoạt; email đã có tài khoản thì thêm thẳng vào dự án, không mời lại.
- Tùy chọn "Mở luôn quá trình đầu tiên (v1.0)" để chuyển thẳng sang F-PRJ-03.
- **Thiết lập dự án** (nút ở Lịch sử dự án): chỉ Quản lý sửa thông tin, thời gian, ngân sách và thành viên dự án. Riêng khi sửa (không có khi tạo) có thêm: **ngày dự kiến xong**, **ghi chú tình trạng** (một dòng hiện ở Tổng quan) và **trạng thái dự án** (Đang làm / Đã hoàn thành / Lưu trữ). Đây là **nơi duy nhất** sửa thành viên dự án (thêm, bỏ, đổi "Nhân viên" / "Chỉ xem"); trang Nhân viên và phân quyền chỉ hiển thị. Khách chỉ được "Chỉ xem".

**Tiêu chí chấp nhận:** không lưu được dự án khi thiếu tên, mã hoặc ngày; người không phải Quản lý không mở được trang tạo dự án và trang thiết lập dự án (kể cả gõ thẳng đường dẫn).

### F-PRJ-01 Tổng quan (màn hình chính)

- Tóm tắt gọn: số dự án đang chạy, số việc trễ hạn, ngân sách đã dùng so với tổng ngân sách.
- Tóm tắt theo bản thiết kế gồm 4 ô: tình trạng dự án (số dự án theo đèn), ngân sách đã dùng / tổng ngân sách, việc quá hạn toàn công ty, dự kiến trễ nhiều nhất.
- Biểu đồ dưới phần tóm tắt chính là danh sách dự án: mỗi dự án một thanh tiến độ thực tế, có vạch kế hoạch tại hôm nay; kèm quá trình hiện tại, hạn chót và ngày dự kiến, ngân sách và **đèn tình trạng** xanh / vàng / đỏ.
- **Không làm** ở bản đầu (có trong bản thiết kế nhưng ngoài đặc tả): "Kết luận nhanh", nút "Xuất báo cáo PDF", khối "Mốc quan trọng sắp tới".
- Đèn tình trạng: **đỏ** khi dự án trễ hơn 5 ngày, hoặc % ngân sách đã dùng cao hơn % tiến độ từ 20 điểm trở lên; **vàng** khi trễ 1–5 ngày, hoặc có việc ưu tiên "Ngay lập tức" hay "Cao" đang quá hạn; còn lại **xanh**. Số ngày trễ = ngày dự kiến xong − hạn ra mắt của dự án (chưa nhập ngày dự kiến thì coi là 0). Ngưỡng cố định trong tệp cấu hình (`config/gonviec.php`), không có màn hình chỉnh; muốn đổi thì sửa tệp cấu hình.
- Khối "Rủi ro cần chú ý" liệt kê việc trễ, việc chờ kiểm tra đã qua hạn chót, câu hỏi chờ lâu (chưa trả lời quá 3 ngày; số ngày nằm trong `config/gonviec.php`), người báo vướng mắc. Mỗi rủi ro hiện mức độ, dự án, nội dung và nút "Xem lịch sử dự án" (không có dòng "Cần quyết định" như bản thiết kế, vì không có dữ liệu cho dòng đó). Bấm dự án hoặc rủi ro thì mở Lịch sử dự án đó.
- Mức độ rủi ro: **Cao** = việc ưu tiên "Ngay lập tức"/"Cao" đang trễ, hoặc người báo vướng mắc; **Trung bình** = việc trễ khác, câu hỏi chờ lâu; **Thấp** = việc chờ kiểm tra đã qua hạn chót. Hiện 8 rủi ro đầu, có nút "Hiện tất cả".
- Việc quá hạn, đèn vàng do việc quá hạn và khối Rủi ro chỉ tính trong quá trình **chưa đóng** (việc còn dở trong quá trình đã đóng là dữ liệu đã chốt, thường đã chuyển sang quá trình sau).
- Ô "Ngân sách đã dùng" và cột Ngân sách chỉ hiện với người có quyền xem chi phí (Quản lý, Trưởng nhóm); Nhân viên không thấy số tiền.
- Dự án đã hoàn thành hiện ở nhóm riêng "Đã hoàn thành" (kèm quá trình mới nhất và ngày nghiệm thu). Dự án "Lưu trữ" không hiện ở Tổng quan.
- `pm` và `member` chỉ thấy dự án mình tham gia; `guest` không vào được Tổng quan.

### F-PRJ-02 Lịch sử dự án

- Tiêu đề là tên dự án, dòng phụ "Lịch sử dự án".
- Danh sách quá trình **mới nhất ở trên**. Mỗi dòng: mã phiên bản, loại giai đoạn, trạng thái, thời gian, tiến độ, nút "Tài liệu (n)" và "Chi tiết →".
- Bấm vào dòng: chọn dòng đó và hiện chi tiết bên dưới (không chuyển trang). "Chi tiết →" mở Bảng phân công việc của quá trình.
- Chi tiết hiển thị **Phân loại** dạng nhãn viền và **Trạng thái** dạng nhãn tô nền, để không nhầm. Hai thẻ: "Kết quả thay đổi" (so với quá trình trước: thêm, bớt, sửa yêu cầu nào, kèm ghi chú giải thích) và "Hỏi & đáp".
- Mỗi dòng quá trình hiện tên **trưởng nhóm** của quá trình đó.
- Nút nhỏ "Mở quá trình mới" chỉ hiện với Quản lý.

### F-PRJ-03 Mở quá trình mới

**Chỉ Quản lý** mở được quá trình mới. Biểu mẫu nhiều phần:

1. **Thông tin chung:** mã phiên bản (gợi ý tự tăng, Quản lý sửa được), tên, loại giai đoạn, mức thay đổi, nguồn yêu cầu. Ba ô sau là danh sách chọn có mục "Khác" cho phép gõ tự do. Gợi ý mã: quá trình đầu tiên `v1.0`; mức thay đổi "Lớn" tăng số đầu (`v1.3` → `v2.0`), các mức khác tăng số sau (`v1.0` → `v1.1`).
2. **Yêu cầu:** danh sách yêu cầu (Y1, Y2…), mỗi dòng gồm loại (thêm / sửa / bỏ so với quá trình trước), nội dung và ghi chú giải thích. Đây là **nguồn duy nhất** của thẻ "Kết quả thay đổi" ở Lịch sử dự án. Trưởng nhóm của quá trình hoặc Quản lý thêm, sửa, xóa yêu cầu được khi quá trình chưa đóng; đóng rồi thì khóa. Form Đóng quá trình không có phần chốt kết quả riêng.
3. **Thời gian và trưởng nhóm:** ngày bắt đầu, ngày kết thúc dự kiến (ngân sách chỉ có ở cấp dự án, không có ngân sách riêng cho quá trình); **chọn đúng một trưởng nhóm** (bắt buộc) bằng danh sách thả xuống, chỉ gồm người có vai trò Trưởng nhóm hoặc Quản lý đang hoạt động, mặc định chọn sẵn trưởng nhóm của quá trình liền trước nếu người đó còn hợp lệ. Nếu người được chọn chưa là thành viên dự án thì hệ thống tự thêm với quyền "Nhân viên".
4. **Công việc:** tạo và giao việc ngay trong biểu mẫu (tên, người làm, hạn chót, ưu tiên); có thể chuyển việc chưa xong từ quá trình trước.

Không mở được quá trình mới khi quá trình trước chưa đóng, trừ khi Quản lý ghi lý do (lưu trong nhật ký `process.open`).

Bản đầu **không có lưu nháp**: bấm "Mở quá trình" là quá trình bắt đầu ngay (trạng thái `doing`); trạng thái `draft` giữ trong database để dùng sau. Các phần có trong bản thiết kế nhưng không có trong đặc tả không làm: "Claude gợi ý chia việc", khung "Phân công" đếm việc ở dự án khác. "Tài liệu đầu vào" làm ở giai đoạn 3 cùng F-DOC-01.

**Đổi trưởng nhóm của quá trình** (chỉ Quản lý, khi quá trình chưa đóng; nút ở chi tiết quá trình trong Lịch sử dự án): người cũ ở lại dự án với quyền "Nhân viên" và mất quyền trưởng nhóm ở quá trình này ngay; giờ đang chờ duyệt của quá trình chuyển cho người mới duyệt; hai người nhận thông báo; ghi nhật ký. Quá trình đã đóng không đổi trưởng nhóm được.

**Tiêu chí chấp nhận:** không mở được quá trình khi thiếu trưởng nhóm; danh sách chọn trưởng nhóm không có Nhân viên hoặc Khách; mỗi quá trình luôn có đúng một trưởng nhóm; người không phải Quản lý không mở được quá trình mới (kể cả gửi thẳng không qua giao diện); trưởng nhóm quá trình v1.0 không giao việc, duyệt giờ hay đóng được quá trình v1.1 nếu không phải trưởng nhóm của v1.1.

### F-PRJ-04 Đóng quá trình và nghiệm thu

- **Ai đóng:** trưởng nhóm của quá trình đó hoặc Quản lý.
- Biểu mẫu **không** có phần "Danh sách thay đổi" như bản thiết kế: kết quả thay đổi lấy từ danh sách yêu cầu của quá trình (database.md mục 4). Cuối biểu mẫu có ô "Tôi đã kiểm tra và xác nhận đóng quá trình" (xác nhận lần hai) rồi mới bấm "Đóng quá trình và khóa".
- Biểu mẫu nghiệm thu gồm: kết quả (đạt / đạt có điều kiện / không đạt), người ký duyệt (người trong công ty hoặc tên người bên ngoài), biên bản đính kèm, ghi chú. **Mọi ô đều không bắt buộc**; bỏ trống hết vẫn đóng được.
- **Việc chưa xong và câu hỏi còn mở chỉ là ghi chú:** biểu mẫu hiện danh sách việc chưa xong (mọi trạng thái trừ Hoàn thành và Hủy) và câu hỏi chưa trả lời để người đóng biết; không phải chuyển, không phải bỏ, không chặn việc đóng. Chúng giữ nguyên trạng thái trong quá trình đã đóng. Muốn làm tiếp thì Quản lý mở lại quá trình, hoặc chuyển việc sang quá trình mới khi mở quá trình mới (F-PRJ-03, không bắt buộc).
- **Điều kiện duy nhất để đóng:** mọi giờ làm của quá trình đã được duyệt (hoặc đã trả lại). Còn giờ chờ duyệt thì nút đóng báo rõ còn bao nhiêu dòng.
- Quá trình đã đóng chỉ xem, không tải tài liệu hay sửa việc được nữa. **Ngoại lệ duy nhất:** vẫn trả lời thêm được câu hỏi của quá trình (người có quyền trả lời như khi quá trình đang làm), để lưu lại nội dung cần thiết mà không phải mở lại quá trình. Không đặt câu hỏi mới được khi quá trình đã đóng.
- **Mở lại quá trình** (chỉ Quản lý, bất cứ lúc nào, **bắt buộc ghi lý do**): quá trình về trạng thái Đang làm, hết khóa, sửa và làm tiếp như trước; trưởng nhóm của quá trình nhận thông báo; ghi nhật ký `process.reopen` kèm lý do. Thông tin nghiệm thu cũ vẫn giữ; khi đóng lại thì biểu mẫu hiện sẵn thông tin cũ để sửa. Giờ đã duyệt vẫn không sửa được.

**Tiêu chí chấp nhận:** đóng được quá trình khi không có biên bản, không điền kết quả nghiệm thu, còn việc chưa xong và câu hỏi chưa trả lời; không đóng được khi còn giờ chờ duyệt; Nhân viên và trưởng nhóm của quá trình khác không đóng được (kể cả gửi thẳng không qua giao diện); chỉ Quản lý mở lại được, thiếu lý do thì không mở lại được; quá trình đã đóng vẫn thêm được câu trả lời nhưng không thêm được câu hỏi, việc, tài liệu; sau khi mở lại, trưởng nhóm giao việc và cập nhật được như trước; mỗi lần đóng, mở lại có một dòng nhật ký.

### F-DOC-01 Tài liệu theo quá trình

- Trang tài liệu của từng quá trình: lọc theo loại (**Yêu cầu · Thiết kế · Chỉnh sửa · Biên bản · Khác**), xem trước PDF và ảnh, tải xuống.
- Tài liệu có nhiều **phiên bản**: mỗi tài liệu có nút **"Tải phiên bản mới"**; tệp mới có thể khác tên. Bản cũ được giữ. Danh sách chỉ hiện bản mới nhất kèm số phiên bản (v1, v2…); bấm vào xem và tải được các bản cũ. Tải tệp trùng tên bằng nút tải lên thông thường thì tạo **tài liệu riêng**, không tự thành phiên bản mới. Phiên bản mới cùng quá trình, cùng loại và cùng chỗ gắn (công việc, câu hỏi) với bản đầu. Xóa tài liệu là xóa mọi phiên bản; không xóa riêng một bản cũ.
- **Ai tải lên, ai xóa:** mọi người có tên trong dự án (cả "Nhân viên" lẫn "Chỉ xem") tải lên được, trừ Khách. Trưởng nhóm của quá trình và Quản lý xóa được mọi tài liệu của quá trình. Người khác chỉ xóa được tài liệu do **chính mình** tải lên, và chỉ khi **mọi phiên bản** của tài liệu đó đều do mình tải lên; tài liệu có phiên bản của người khác thì nhờ trưởng nhóm hoặc Quản lý xóa.
- Tài liệu tải lên từ công việc hoặc câu hỏi cũng hiện trong trang này.
- Quá trình đã đóng: khóa tải lên.

## 4. Công việc, tiến độ và hỏi đáp

### F-TSK-01 Bảng phân công việc (màn hình của trưởng nhóm)

- **Ai thao tác:** trưởng nhóm của quá trình này hoặc Quản lý được thêm/sửa/xóa việc, sửa trọng số, xác nhận/trả lại việc. Thành viên khác của dự án chỉ xem.
- Đường dẫn vị trí: Dự án › Quá trình. Thanh tóm tắt gọn: số việc theo trạng thái, tiến độ chung, số việc trễ.
- **Biểu đồ Gantt** theo ngày: mỗi việc một thanh từ ngày bắt đầu đến hạn chót, tô theo tiến độ; có vạch "hôm nay".
- **Trạng thái công việc** (thống nhất cho mọi màn hình): **Chưa làm · Đang làm · Đã làm, chờ kiểm tra · Lỗi, sửa lại · Hoàn thành · Hủy**. Cách chuyển:
  - Người được giao cập nhật % ở Việc của tôi: 0% là Chưa làm, 1–99% là Đang làm. Lên 100% và bấm "Báo hoàn thành" → **Đã làm, chờ kiểm tra**; trưởng nhóm nhận thông báo.
  - Trưởng nhóm của quá trình (hoặc Quản lý) với việc đang chờ kiểm tra: **"Xác nhận hoàn thành"** → Hoàn thành; hoặc **"Trả lại"** (bắt buộc ghi lý do) → **Lỗi, sửa lại**, người làm nhận thông báo. Khi trả lại, % giữ nguyên; người làm tự hạ % ở Việc của tôi (giảm % bắt buộc ghi chú). Việc ở "Lỗi, sửa lại" giữ trạng thái này cho đến khi người làm báo hoàn thành lại.
  - **Hủy** (trưởng nhóm hoặc Quản lý, bắt buộc lý do): việc ở mọi trạng thái trừ Hoàn thành. Việc hủy không tính vào tiến độ quá trình.
  - **Mở lại** (trưởng nhóm hoặc Quản lý, bắt buộc lý do, chỉ khi quá trình chưa đóng): việc Hoàn thành → Lỗi, sửa lại; việc Hủy → về trạng thái theo % hiện tại (0% Chưa làm, 1–99% Đang làm, 100% Đã làm, chờ kiểm tra).
  - **Trễ hạn** = qua hạn chót và đang Chưa làm, Đang làm hoặc Lỗi, sửa lại. Việc "Đã làm, chờ kiểm tra" qua hạn không tính trễ, nhưng hiện ở khối Rủi ro để nhắc trưởng nhóm kiểm tra.
  - Mọi lần chuyển trạng thái được ghi vào nhật ký cập nhật của việc.
- **Bảng cột** theo trạng thái: Chưa làm / Đang làm / Đã làm, chờ kiểm tra / Lỗi, sửa lại / Hoàn thành. Việc Hủy không có cột riêng mà gom ở nhóm thu gọn "Đã hủy (n)" bên dưới bảng. Thẻ việc hiện tên, người làm, hạn, ưu tiên, % và nền màu theo trạng thái; có nút "Chỉnh sửa".
- Nút "+ Thêm công việc" ngay trên bảng cột. Biểu mẫu thêm/sửa: tên, giao cho, ngày bắt đầu, hạn chót (ngày đầy đủ), ưu tiên (Ngay lập tức / Cao / Bình thường / Thấp), mô tả, tài liệu đính kèm, hỏi đáp. Xóa việc phải bấm hai lần.
- **Trọng số công việc** tự tính = số ngày làm việc từ ngày bắt đầu đến hạn chót, bỏ Thứ Bảy, Chủ nhật, ngày lễ và ngày nghỉ bù (tối thiểu 1). Trưởng nhóm của quá trình hoặc Quản lý sửa tay được; khi đã sửa tay thì không tự tính lại nữa.
- Tiến độ quá trình = trung bình % các việc theo trọng số.
- **Không sửa % tiến độ trên màn hình này.** Trưởng nhóm chỉ xác nhận, trả lại, hủy hoặc mở lại việc.

**Tiêu chí chấp nhận (trạng thái):** người làm báo hoàn thành ở 100% thì việc thành "Đã làm, chờ kiểm tra", không tự thành Hoàn thành; trả lại hoặc hủy mà không có lý do thì bị từ chối; việc "Lỗi, sửa lại" hạ xuống 60% vẫn là "Lỗi, sửa lại"; Nhân viên không xác nhận, trả lại, hủy hay mở lại được (kể cả gửi thẳng không qua giao diện); việc Hủy không làm thay đổi tiến độ quá trình; việc chờ kiểm tra qua hạn không bị đếm là trễ.
- Nút "Đóng quá trình và nghiệm thu" dẫn sang F-PRJ-04.

### F-TSK-02 Việc của tôi (màn hình của người được giao)

- Danh sách việc của mình ở mọi dự án, chia nhóm: **Lỗi, sửa lại · Trễ hạn · Sắp đến hạn (≤ 3 ngày) · Đang làm · Chưa làm · Đã làm, chờ kiểm tra · Hoàn thành**. Việc "Lỗi, sửa lại" hiện lý do trả lại. Việc Hủy không hiện.
- Chọn một việc để mở khung cập nhật:
  - Thanh kéo tiến độ bước 5% và nút nhanh 0 / 25 / 50 / 75 / 100.
  - Ghi chú "Đã làm được gì?" (trưởng nhóm thấy). **Giảm %** thì bắt buộc ghi chú.
  - Ô "Cần hỗ trợ / vướng mắc": gửi thông báo cho trưởng nhóm của quá trình chứa việc đó và đưa lên khối rủi ro ở Tổng quan. Người làm bỏ dấu thì tắt. Cờ **tự tắt** khi người làm báo hoàn thành (100%), khi trưởng nhóm hoặc Quản lý xác nhận hoàn thành, hoặc khi hủy việc.
  - Kéo lên 100% thì nút đổi thành "Báo hoàn thành"; việc chuyển sang "Đã làm, chờ kiểm tra". Việc đang chờ kiểm tra, Hoàn thành hoặc Hủy thì không cập nhật % được.
- **F-TSK-03 Số giờ đã làm** (trong cùng khung, không bắt buộc): ngày làm (không được là ngày tương lai) và số giờ (0,25–24, bước 0,25). Khi nhập, hiện ngay loại ngày và cách tính, ví dụ "ngày này bạn đã nhập 6 giờ → 2 giờ thường + 1,5 giờ làm thêm × 1,5". Giờ được gửi cùng nút "Lưu cập nhật" với trạng thái Chờ duyệt; chỉ nhập giờ mà không đổi % cũng lưu được. Việc đang "Đã làm, chờ kiểm tra" hoặc "Hoàn thành" vẫn nhập giờ được (chỉ không sửa %); việc Hủy hoặc quá trình đã đóng thì không nhập giờ được.
- Danh sách "Giờ đã nhập" của việc: ngày, số giờ, cách tính, trạng thái Chờ duyệt / Đã duyệt / Trả lại (kèm lý do). Dòng chờ duyệt hoặc bị trả lại thì người nhập sửa hoặc xóa được; dòng đã duyệt thì không.
- Nhật ký cập nhật, tài liệu của việc (tải lên được), hỏi đáp của việc.
- Đây là nơi **duy nhất** cập nhật % tiến độ.

### F-QA-01 Hỏi & đáp

- Câu hỏi gắn với một quá trình, có thể gắn thêm một công việc. Trường: tiêu đề, nội dung, hỏi ai, mức cần gấp, tài liệu đính kèm. **Chỉ câu hỏi đính kèm được tệp**; câu trả lời chỉ có chữ.
- Câu hỏi có **hai trạng thái**: **Chờ trả lời · Đã trả lời**. Không có trạng thái "đóng".
- Người được hỏi nhận thông báo; trả lời xong thì câu hỏi chuyển "Đã trả lời". Người hỏi muốn **hỏi tiếp** thì viết thêm một dòng vào chính câu hỏi đó (không tạo câu hỏi mới); câu hỏi về "Chờ trả lời" và người được hỏi nhận thông báo.
- Câu trả lời và dòng hỏi tiếp không sửa được, chỉ bổ sung dòng mới.
- Quá trình đã đóng: vẫn trả lời được (xem F-PRJ-04), nhưng không đặt câu hỏi mới, không hỏi tiếp và không đính kèm tệp.
- Khách (`guest`) đặt câu hỏi được trong dự án được mời.

## 5. Quản trị: thành viên, chi phí, ngày lễ, thông báo

### F-USR-01 Nhân viên và phân quyền

- Thanh tóm tắt gọn: lọc theo vai trò, đếm theo trạng thái (Đang hoạt động / Chờ kích hoạt / Đã khóa).
- Chỉ Quản lý dùng trang này. Mời nhân viên bằng email + vai trò + dự án tham gia; hệ thống gửi thư mời. Không mời được email đã có tài khoản.
- Sửa vai trò, khóa/mở khóa: thay đổi giữ ở dạng nháp có dấu "Chưa lưu", chỉ có hiệu lực khi bấm "Lưu thay đổi". Đổi sang Khách thì các dự án người đó đang là "Nhân viên" tự chuyển thành "Chỉ xem" (có ghi nhật ký).
- **Dự án tham gia chỉ hiển thị** (tên dự án, quyền "Nhân viên" / "Chỉ xem", bấm để mở dự án); sửa ở Thiết lập dự án (F-PRJ-00). Với Quản lý, ghi chú rằng Quản lý xem và quản trị mọi dự án, danh sách chỉ là các dự án người đó trực tiếp làm việc. Người chờ kích hoạt: hiện dự án đã chọn lúc mời, "sẽ tham gia khi kích hoạt". Khi mời vẫn chọn dự án tham gia ban đầu.
- **Bảng quyền theo vai trò (chỉ để xem):** hàng là quyền, cột là vai trò. Bản đầu quyền **cố định** theo bảng dưới, không có nút chỉnh (phương án B). Mọi màn hình kiểm tra quyền qua **một chỗ duy nhất** và quyền vẫn lưu trong `permissions`, `role_permissions`, để sau này mở chức năng bật/tắt từng ô mà không phải sửa các màn hình.

  Quyền có hai lớp: vai trò có quyền (bảng dưới) **và** đúng phạm vi. "Quá trình mình" = quá trình người đó là trưởng nhóm (`processes.lead_id`). Quyền của Trưởng nhóm, Nhân viên, Khách chỉ có hiệu lực trong dự án người đó tham gia. Quản lý có mọi quyền ở mọi dự án.

  | Mã | Quyền | Quản lý | Trưởng nhóm | Nhân viên | Khách |
  | --- | --- | --- | --- | --- | --- |
  | `overview.view` | Xem Tổng quan | ✓ | ✓ | ✓ | ✗ |
  | `budget.view` | Xem ngân sách, chi phí dự án (ở Tổng quan, Lịch sử dự án, Quản lý chi phí) | ✓ | ✓ *(dự án có quá trình mình đang hoặc đã làm trưởng nhóm)* | ✗ | ✗ |
  | `process.close` | Đóng quá trình | ✓ | ✓ *(quá trình mình)* | ✗ | ✗ |
  | `task.view` | Xem Bảng phân công việc | ✓ | ✓ | ✓ | ✗ |
  | `task.manage` | Tạo, giao, sửa, xóa việc; xác nhận, trả lại, hủy, mở lại việc; sửa trọng số | ✓ | ✓ *(quá trình mình)* | ✗ | ✗ |
  | `task.update_own` | Cập nhật tiến độ việc được giao cho mình | ✓ | ✓ | ✓ | ✗ |
  | `document.view` | Xem và tải tài liệu | ✓ | ✓ | ✓ | ✗ |
  | `document.upload` | Tải lên tài liệu (kể cả đính kèm câu hỏi) | ✓ | ✓ | ✓ | ✗ |
  | `document.delete` | Xóa mọi tài liệu của quá trình | ✓ | ✓ *(quá trình mình)* | ✗ | ✗ |
  | `qa.ask` | Đặt câu hỏi | ✓ | ✓ | ✓ | ✓ |
  | `qa.answer` | Trả lời câu hỏi | ✓ | ✓ | ✓ | ✗ |
  | `qa.replace_answer` | Thay thế câu trả lời cũ | ✓ | ✓ *(quá trình mình)* | ✗ | ✗ |
  | `time.log` | Nhập giờ làm | ✓ | ✓ | ✓ | ✗ |
  | `time.approve` | Duyệt giờ | ✓ | ✓ *(quá trình mình)* | ✗ | ✗ |
  | `admin.manage` | Quản trị: mời, khóa nhân viên, đổi vai trò; tạo dự án, thành viên dự án, mở quá trình, chọn và đổi trưởng nhóm, mở lại quá trình; ngày lễ; đơn giá, hệ số, loại tiền | ✓ | ✗ | ✗ | ✗ |

  Nhân viên vào được Tổng quan nhưng không thấy các phần ngân sách. Khách không thấy danh sách tài liệu, không tải và không đính kèm tệp. Tải lên tài liệu (`document.upload`) có hiệu lực với mọi người có tên trong dự án, kể cả quyền "Chỉ xem"; ai có `document.upload` cũng xóa được tài liệu do chính mình tải lên (mọi phiên bản đều của mình), xem F-DOC-01.
- Không tự khóa hoặc tự hạ quyền của chính mình; công ty luôn phải còn ít nhất một `admin`.

### F-COST-01 Quản lý chi phí

**Ai dùng:** chỉ Quản lý và Trưởng nhóm. Quản lý dùng đủ 4 thẻ và duyệt được giờ của mọi quá trình. Trưởng nhóm chỉ thấy thẻ "Duyệt giờ làm" (giờ của các quá trình mình là trưởng nhóm) và "Chi phí theo dự án" (dự án có quá trình mình đang hoặc đã là trưởng nhóm); không xem và không sửa được đơn giá, hệ số. Nhân viên và Khách không vào được trang này.

Chi phí chỉ gồm **chi phí nhân sự = giờ đã duyệt × đơn giá theo giờ × hệ số**. Trang có 4 thẻ:

1. **Duyệt giờ làm:** lọc Chờ duyệt / Đã duyệt / Đã trả lại / Tất cả. Mỗi dòng: người làm, đơn giá, ngày và loại ngày, công việc, số giờ (tách giờ thường / làm thêm), thành tiền. Duyệt từng dòng hoặc chọn nhiều dòng duyệt một lần. **Trả lại bắt buộc ghi lý do**; người làm nhận thông báo. **Ai duyệt:** Quản lý duyệt được giờ của mọi quá trình, mọi dự án. Trưởng nhóm chỉ duyệt giờ thuộc **quá trình mình đang là trưởng nhóm** (giờ thuộc quá trình của công việc được nhập giờ). Người duyệt được duyệt **cả giờ của chính mình**; tự duyệt được ghi nhật ký. **Chưa có đơn giá:** người làm chưa có đơn giá vào ngày làm thì vẫn nhập giờ được, thành tiền tạm là 0; dòng đó hiện "Chưa có đơn giá" và **không duyệt được** cho đến khi Quản lý thêm đơn giá (thêm xong thì dòng tự tính lại).
2. **Đơn giá nhân viên:** danh sách nhân viên với đơn giá hiện tại; lịch sử đơn giá của từng người. Thêm đơn giá: số tiền/giờ, từ ngày, kiểu áp dụng "Từ ngày này về sau" hoặc "Trong một khoảng" (có ngày kết thúc), ghi chú. Chọn "về sau" thì đơn giá đang mở tự kết thúc vào ngày hôm trước. **Các khoảng không được chồng nhau.** Giờ đã duyệt giữ nguyên đơn giá lúc duyệt. **Sửa, xóa đơn giá** (để sửa nhập nhầm): chỉ được khi chưa có dòng giờ **đã duyệt** nào dùng đơn giá đó; sửa được số tiền, từ ngày, kiểu áp dụng, đến ngày, ghi chú (khoảng mới vẫn không được chồng lên đơn giá khác); xóa phải bấm hai lần và không tự mở lại đơn giá trước đó. Sau khi sửa hoặc xóa, các dòng giờ chưa duyệt trong khoảng cũ và khoảng mới được tính lại (xóa xong mà ngày đó không còn đơn giá thì dòng thành "Chưa có đơn giá"). Mỗi lần sửa, xóa ghi nhật ký.
3. **Chi phí theo dự án:** ngân sách, đã dùng (đã duyệt), đang chờ duyệt, tỷ lệ đã dùng, giờ thường / làm thêm. Thanh tô đỏ khi tỷ lệ đã dùng vượt tiến độ dự án từ 20 điểm (tiến độ dự án tính như ở `database.md`, mục "Chỉ số tính tự động"). Dự án chưa có ngân sách hiện "Chưa có ngân sách", không vẽ thanh.
4. **Hệ số và loại tiền:** số giờ chuẩn một ngày (8), hệ số giờ vượt ngày thường (1,5), Thứ Bảy, Chủ nhật và ngày nghỉ bù (2), ngày lễ (3); có ví dụ tính tiền cập nhật theo số đang sửa. Giờ chuẩn từ 1 đến 24, hệ số từ 1 đến 10 (tối đa 2 số lẻ). Lưu hệ số thì tính lại mọi dòng giờ **chưa duyệt** (giờ đã duyệt giữ nguyên) và ghi nhật ký `settings.ot_change`.
   **Loại tiền** của cả hệ thống: chọn VND (mặc định) hoặc JPY. Mọi ô nhập và hiển thị tiền (đơn giá, ngân sách, thành tiền, Tổng quan) theo loại tiền này. Chỉ đổi được khi **chưa có dữ liệu tiền** (chưa có đơn giá, giờ làm nào và chưa dự án nào có ngân sách, kể cả dữ liệu đã xóa mềm); khi đã có thì ô chọn bị khóa và hiện lý do "Đã có dữ liệu tiền, không đổi được loại tiền vì hệ thống không quy đổi tỷ giá". Đổi loại tiền phải bấm xác nhận lần hai và được ghi nhật ký.

**Tiêu chí chấp nhận (duyệt giờ):** Quản lý duyệt được dòng giờ ở bất kỳ quá trình nào; trưởng nhóm quá trình v1.0 duyệt được giờ của v1.0 nhưng máy chủ từ chối khi duyệt giờ v1.1 của cùng dự án nếu không phải trưởng nhóm v1.1 (kể cả gửi thẳng không qua giao diện); Nhân viên không duyệt được; sau khi đổi trưởng nhóm của quá trình, người cũ không duyệt được nữa, người mới thấy và duyệt được các dòng đang chờ; mỗi lần tự duyệt có một dòng nhật ký `time.self_approve`.

**Tiêu chí chấp nhận (loại tiền):** khi chưa có dữ liệu, Quản lý đổi VND → JPY thì mọi số tiền hiện dạng `¥…`; sau khi có một đơn giá, máy chủ từ chối yêu cầu đổi loại tiền (kể cả gửi thẳng không qua giao diện); Trưởng nhóm không đổi được loại tiền.

**Cách tính giờ làm thêm:** "8 giờ" tính trên tổng giờ của người đó trong ngày, cộng mọi dự án. Các dòng xếp theo thời điểm nhập: 8 giờ đầu là giờ thường, phần sau × 1,5. Cuối tuần và ngày nghỉ bù: mọi giờ × 2. Ngày lễ: mọi giờ × 3. Khi thêm, sửa, trả lại một dòng hoặc đổi ngày lễ, đơn giá, hệ số, hệ thống tính lại **chỉ các dòng chưa duyệt**.

**Tiêu chí chấp nhận:** đơn giá 250.000 ₫, đã nhập 6 giờ ngày Thứ Năm, nhập thêm 3,5 giờ cùng ngày → dòng mới = 2 × 250.000 + 1,5 × 250.000 × 1,5 = 1.062.500 ₫.

### F-HOL-01 Thiết lập ngày lễ

**Ai dùng:** chỉ Quản lý.

Mỗi dòng có nút **Sửa** bên cạnh nút **Xóa**. Sửa ngay trên dòng: ngày, tên, "Lặp lại hằng năm" (ngày nghỉ bù không có ô này), rồi Lưu hoặc Hủy. Quy tắc giống khi thêm: không trùng ngày đã có, ngày nghỉ bù phải là Thứ Hai đến Thứ Sáu. Đổi ngày của ngày lễ thì ngày nghỉ bù đi kèm vẫn gắn với nó.

- Chọn năm; danh sách ngày lễ và ngày nghỉ bù của năm đó, kèm thứ trong tuần và loại: Lặp lại hằng năm / Chỉ năm này / Nghỉ bù.
- Thêm ngày lễ: ngày dương lịch, tên, "Lặp lại hằng năm" (chỉ cho lễ cố định dương lịch; Tết, Giỗ Tổ nhập riêng từng năm). Không trùng ngày đã có.
- **Ngày nghỉ bù:** ngày lễ rơi vào Thứ Bảy, Chủ nhật mà chưa có nghỉ bù thì hiện cảnh báo đỏ và nút "Đặt nghỉ bù vào …" gợi ý ngày làm việc đầu tiên sau đó. Hoặc thêm tay: chọn ngày lễ được bù rồi chọn ngày. Ngày nghỉ bù phải từ Thứ Hai đến Thứ Sáu và không trùng ngày lễ khác.
- "Sao chép lễ lặp lại sang năm sau": chỉ chép lễ lặp lại, không chép nghỉ bù; thông báo số ngày cần đặt nghỉ bù và nhắc nhập Tết, Giỗ Tổ.
- Xóa phải bấm hai lần; xóa ngày lễ thì xóa luôn nghỉ bù đi kèm.
- Ảnh hưởng khi thay đổi: tính lại trọng số tự động của công việc đang làm (trừ việc đã sửa tay) và chi phí của giờ chưa duyệt.

### F-NTF-01 Thông báo và nhật ký

- Thông báo trong ứng dụng (biểu tượng chuông có số chưa đọc) và qua email cho các sự kiện: được giao việc, việc sắp đến hạn (trước 1 ngày), báo vướng mắc, báo hoàn thành, việc bị trả lại (Lỗi, sửa lại), việc bị hủy hoặc mở lại, quá trình được mở lại (gửi trưởng nhóm của quá trình), được hỏi, câu hỏi được trả lời, giờ bị trả lại, được mời vào dự án.
- Biểu tượng chuông ở menu trái, có số thông báo chưa đọc. Bấm chuông mở danh sách thông báo mới nhất; bấm một thông báo thì đánh dấu đã đọc và mở đúng trang; có nút "Đánh dấu đã đọc hết". Người tự làm thao tác không nhận thông báo về thao tác của chính mình.
- Mỗi sự kiện gửi cả thông báo trong ứng dụng và email; câu chữ ghép lúc gửi theo ngôn ngữ của người nhận. "Việc sắp đến hạn" do lịch chạy hằng ngày gửi, mỗi việc một lần.
- Nhật ký hoạt động ghi ai, làm gì, lúc nào, trên dữ liệu nào. Quản lý xem ở trang "Nhật ký hoạt động", lọc theo người, loại thao tác, dự án và khoảng ngày.
