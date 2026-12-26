# WIREFRAME NOTES – ERP.Core / INVOICING

**Thành viên:** D  
**Phạm vi:** BIL-AI-01 và phần nhập hóa đơn nhà cung cấp, file đính kèm thuộc BIL-MF-03.  
**Tuần:** W1 – D4  
**Trạng thái:** Bản thiết kế đề xuất – chờ Leader xác nhận.

---

## 1. Mục đích

Tài liệu mô tả thiết kế giao diện sơ bộ cho hai màn hình do thành viên D phụ trách:

- **Screen 04 – Vendor Bill Intake:** Tiếp nhận hóa đơn nhà cung cấp và quản lý file đính kèm.
- **Screen 07 – AI Review:** Kiểm tra, đối chiếu và xác nhận dữ liệu hóa đơn do AI trích xuất.

Mục tiêu là xây dựng giao diện dễ sử dụng, hỗ trợ quy trình nhập hóa đơn và giảm thao tác nhập liệu thủ công.

## 2. Screen 04 – Vendor Bill Intake

### 2.1. Mục đích

Cho phép người dùng tiếp nhận hóa đơn từ nhà cung cấp, nhập thông tin cơ bản và tải lên chứng từ để lưu trữ hoặc chuyển sang quy trình xử lý AI.

### 2.2. Các khu vực giao diện

| Khu vực | Thành phần | Mô tả |
|---|---|---|
| Header | Tiêu đề màn hình | Vendor Bill Intake |
| Thông tin nhà cung cấp | Vendor | Chọn nhà cung cấp |
| Thông tin hóa đơn | Invoice Number | Nhập số hóa đơn |
| Thông tin hóa đơn | Invoice Date | Chọn ngày hóa đơn |
| Thông tin hóa đơn | Due Date | Ngày đến hạn nếu có |
| Thông tin hóa đơn | Currency | Loại tiền tệ |
| Thông tin hóa đơn | Total Amount | Tổng tiền hóa đơn |
| File đính kèm | Upload File | Tải lên PDF hoặc ảnh hóa đơn |
| File đính kèm | Attachment List | Hiển thị tên file, định dạng, dung lượng và trạng thái tải lên |
| Actions | Save Draft | Lưu bản nháp |
| Actions | Submit for AI Processing | Gửi file sang quy trình AI |

### 2.3. Luồng hoạt động

1. Người dùng mở màn hình Vendor Bill Intake.
2. Chọn hoặc nhập thông tin nhà cung cấp.
3. Nhập các thông tin hóa đơn hiện có.
4. Tải lên file PDF hoặc ảnh hóa đơn.
5. Hệ thống kiểm tra định dạng, dung lượng và trạng thái file.
6. Người dùng có thể lưu bản nháp.
7. Khi đủ điều kiện, người dùng gửi file sang quy trình xử lý AI.
8. Hệ thống lưu thông tin file đính kèm và trạng thái xử lý.

### 2.4. Quy tắc giao diện

- Không cho phép gửi xử lý AI khi file chưa tải lên thành công.
- Hiển thị thông báo nếu định dạng file không được hỗ trợ.
- Hiển thị trạng thái tải file rõ ràng.
- Không ghi đè file gốc khi tải lên phiên bản mới.
- Các trường chưa có dữ liệu có thể để trống nếu nghiệp vụ cho phép.
- Không tự động xem kết quả AI là dữ liệu hóa đơn đã được xác nhận.

### 2.5. Dữ liệu liên quan

Bảng đề xuất của thành viên D:

- `invoice_attachments`

Bảng hiện có được tham chiếu:

- `vendor_bills`
- `users`

Các quan hệ và chính sách khóa ngoại cần được thành viên B/Leader xác nhận.

---

## 3. Screen 07 – AI Review

### 3.1. Mục đích

Cho phép người dùng xem kết quả AI trích xuất từ hóa đơn, đối chiếu dữ liệu với chứng từ gốc, chỉnh sửa các trường chưa chính xác và xác nhận kết quả.

### 3.2. Các khu vực giao diện

| Khu vực | Thành phần | Mô tả |
|---|---|---|
| Header | Tiêu đề | AI Extraction Review |
| Document Preview | File Preview | Hiển thị PDF hoặc ảnh hóa đơn |
| Document Preview | Page Navigation | Chuyển đổi giữa các trang |
| Extraction Result | Vendor Name | Tên nhà cung cấp được trích xuất |
| Extraction Result | Invoice Number | Số hóa đơn |
| Extraction Result | Invoice Date | Ngày hóa đơn |
| Extraction Result | Due Date | Ngày đến hạn nếu có |
| Extraction Result | Currency | Loại tiền tệ |
| Extraction Result | Total Amount | Tổng tiền |
| Line Items | Item Description | Mô tả hàng hóa/dịch vụ |
| Line Items | Quantity | Số lượng |
| Line Items | Unit Price | Đơn giá |
| Line Items | Amount | Thành tiền |
| AI Confidence | Confidence | Độ tin cậy của dữ liệu AI |
| AI Evidence | Evidence | Trang và vị trí dữ liệu được trích xuất |
| Review Actions | Accept | Chấp nhận kết quả |
| Review Actions | Edit | Chỉnh sửa dữ liệu |
| Review Actions | Reject | Từ chối kết quả |
| Review Actions | Review Reason | Lý do chỉnh sửa hoặc từ chối |

### 3.3. Luồng hoạt động

1. Người dùng mở màn hình AI Review.
2. Hệ thống hiển thị file hóa đơn gốc.
3. Hệ thống hiển thị kết quả trích xuất từ AI.
4. Người dùng đối chiếu từng trường dữ liệu với chứng từ.
5. Người dùng kiểm tra độ tin cậy và bằng chứng trích xuất.
6. Nếu dữ liệu sai, người dùng chỉnh sửa.
7. Người dùng có thể chấp nhận hoặc từ chối kết quả.
8. Hệ thống lưu trạng thái review, người thực hiện và thời điểm xác nhận.

### 3.4. Quy tắc giao diện

- Luôn giữ khả năng xem chứng từ gốc khi kiểm tra dữ liệu.
- Hiển thị rõ trường có độ tin cậy thấp hoặc thiếu dữ liệu.
- Không tự động chấp nhận kết quả AI.
- Cho phép người dùng chỉnh sửa trước khi xác nhận.
- Khi từ chối, cần ghi nhận lý do nếu quy trình nghiệp vụ yêu cầu.
- Kết quả AI chỉ là dữ liệu đề xuất, không tự động ghi đè dữ liệu Vendor Bill chính thức.
- Việc cập nhật dữ liệu nghiệp vụ phải tuân theo quyền truy cập và quy trình xác nhận.

### 3.5. Dữ liệu liên quan

Bảng đề xuất của thành viên D:

- `invoice_ai_extractions`
- `invoice_attachments`

Bảng hiện có được tham chiếu:

- `users`

---

## 4. Mối liên hệ giữa hai màn hình

| Tiêu chí | Screen 04 | Screen 07 |
|---|---|---|
| Tên | Vendor Bill Intake | AI Review |
| Chức năng | Tiếp nhận hóa đơn | Kiểm tra kết quả AI |
| Đầu vào | Thông tin hóa đơn, PDF/ảnh | File hóa đơn và kết quả AI |
| Xử lý | Lưu file, tạo yêu cầu xử lý | Đối chiếu, chỉnh sửa, xác nhận |
| Bảng chính của D | `invoice_attachments` | `invoice_ai_extractions` |
| Kết quả | File được lưu và sẵn sàng xử lý | Kết quả AI có trạng thái review |

Luồng tổng quát:

**Vendor Bill Intake → Upload Attachment → AI Extraction → AI Review → User Confirmation**

---

## 5. Nguyên tắc thiết kế UI/UX

- Giao diện thống nhất với phong cách ERP.Core.
- Bố cục rõ ràng, ưu tiên khả năng đọc và thao tác.
- Nhóm các trường liên quan vào cùng một khu vực.
- Hiển thị thông báo lỗi và trạng thái xử lý dễ hiểu.
- Hạn chế thao tác không cần thiết.
- Hỗ trợ hiển thị hóa đơn nhiều trang.
- Phân biệt dữ liệu do AI trích xuất và dữ liệu do người dùng chỉnh sửa.

## 6. Các điểm cần xác nhận với Leader

1. Screen 04 có cho phép tải file trước khi tạo Vendor Bill hay không?
2. Những trường thông tin hóa đơn nào bắt buộc nhập thủ công?
3. Quy định định dạng và dung lượng file tối đa.
4. Screen 07 có cần hiển thị độ tin cậy theo từng trường và từng dòng hàng hóa không?
5. Sau khi người dùng chấp nhận kết quả AI, dữ liệu được cập nhật vào Vendor Bill theo cơ chế nào?
6. Những trạng thái review nào được sử dụng chính thức?
7. Quyền nào được phép chỉnh sửa, chấp nhận hoặc từ chối kết quả AI?

## 7. Phạm vi và lưu ý

Đây là tài liệu mô tả wireframe ở mức thiết kế nghiệp vụ và giao diện sơ bộ trong W1-D4.

- Chưa phải giao diện triển khai chính thức.
- Chưa xác định API hoặc logic backend.
- Chưa tự ý thay đổi ERD của thành viên B.
- Các trường và thao tác cần được đối chiếu với tài liệu yêu cầu chức năng trước khi code.
- Các điểm chưa thống nhất phải được xác nhận với Leader.

---

**Tài liệu:** `wireframe_notes.md`  
**Phụ trách:** Thành viên D  
**Dự án:** ERP.Core – Invoicing  
**Giai đoạn:** Week 1 – Day 4