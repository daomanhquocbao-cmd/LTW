# W1-E3 – ĐÁNH GIÁ KHẢ THI NGUỒN DỮ LIỆU



---

## 1. Kết luận điều hành

> **KẾT LUẬN: ĐẠT SƠ BỘ VỀ QUY MÔ VÀ KHẢ NĂNG CHIA THEO THỜI GIAN; CHƯA ĐƯỢC XÁC NHẬN ĐẠT CUỐI CÙNG CHO AI-02.**

Kiểm tra trực tiếp tệp `dataset.csv` cho thấy dữ liệu có **50.000 dòng và 19 cột**. Trong đó, có **40.000 hóa đơn đã có `clear_date`** để xác định kết quả thanh toán và **10.000 hóa đơn chưa có `clear_date`**.

Theo quy tắc nhãn tạm thời tại Mục 4, cả ba lớp Early, On-time và Late đều vượt ngưỡng tối thiểu 100 mẫu/lớp. Có thể thiết kế ba rolling-origin validation folds và một final holdout theo thời gian, với số mẫu từng lớp trong các giai đoạn đánh giá vượt ngưỡng 30.

Tuy nhiên, nhóm chỉ được xác nhận dataset đạt cuối cùng sau khi:

1. Đối chiếu quy tắc tạo nhãn với định nghĩa chính thức tại W1-E1.
2. Kiểm tra và xử lý hóa đơn trùng lặp hoặc thiếu định danh.
3. Xác minh và lưu bằng chứng giấy phép CC0 của đúng phiên bản dataset đã tải.
4. Kiểm tra leakage theo thời điểm dự đoán `T0`.
5. Xem xét các trường có khả năng chứa thông tin định danh và thực hiện giảm thiểu dữ liệu cá nhân.

**Giới hạn quan trọng:** Dataset là dữ liệu bảng, không có ảnh scan/PDF hóa đơn. Dataset này có thể hỗ trợ AI-02 dự đoán thời điểm thanh toán, nhưng không phù hợp để huấn luyện OCR hoặc trích xuất thông tin từ ảnh hóa đơn.

---

## 2. Thông tin nguồn dữ liệu và giấy phép

| Hạng mục | Thông tin |
|---|---|
| Tên dataset | Payment Date Dataset |
| Tác giả Kaggle | Rajat Tomar (`rajattomar132`) |
| Nguồn | [Kaggle – Payment Date Dataset](https://www.kaggle.com/datasets/rajattomar132/payment-date-dataset) |
| Giấy phép | CC0 – Public Domain (theo thông tin license nhóm cung cấp trên trang dataset) |
| Tệp đã kiểm tra | `archive (2).zip`, bên trong có `dataset.csv` |
| Dung lượng CSV | 6.932.606 bytes (~6,93 MB) |
| Định dạng | CSV – dữ liệu dạng bảng |
| Có ảnh hóa đơn? | Không thấy thư mục hoặc tệp ảnh hóa đơn trong ZIP đã kiểm tra |

### 2.1. Đánh giá giấy phép

Dataset được ghi nhận sử dụng giấy phép **CC0: Public Domain**. Đây là giấy phép/tuyên bố nhằm đưa tác phẩm vào phạm vi public domain hoặc từ bỏ quyền trong phạm vi pháp luật cho phép.

Để hoàn thiện bằng chứng nguồn dữ liệu, nhóm cần lưu:

- Ảnh chụp dataset card hiển thị tên dataset và tác giả.
- Ảnh chụp phần License hiển thị CC0.
- URL dataset và ngày tải.
- Tệp gốc đã tải để có thể tái lập kết quả kiểm tra.

Việc dataset có license CC0 không đồng nghĩa nhóm được bỏ qua các yêu cầu về bảo vệ dữ liệu cá nhân hoặc nghĩa vụ khác có liên quan.

---

## 3. Kiểm kê cấu trúc và chất lượng dữ liệu

### 3.1. Tổng quan

| Chỉ tiêu | Kết quả kiểm tra | Nhận xét |
|---|---:|---|
| Số dòng | 50.000 | Vượt ngưỡng 2.000 dòng về số bản ghi thô |
| Số cột | 19 | Có các trường ngày tháng và thông tin thanh toán |
| `invoice_id` duy nhất | 48.833 | Có 6 giá trị null; không thể mặc định 50.000 dòng là 50.000 hóa đơn độc lập |
| `doc_id` duy nhất | 48.839 | Có 1.161 dòng lặp theo `doc_id`; cần xác minh |
| `cust_number` | 1.099 khách hàng | Một khách hàng có thể xuất hiện trên nhiều hóa đơn |
| `clear_date` có dữ liệu | 40.000 | Có thể xác định kết quả thanh toán |
| `clear_date` thiếu | 10.000 | Chưa quan sát được kết quả thanh toán |
| `posting_date` | 2018-12-30 đến 2020-05-22 | Có trục thời gian để thiết kế backtest |
| `due_in_date` | 2018-12-24 đến 2020-07-10 | Có ngày đến hạn để tính độ trễ |
| `area_business` thiếu | 50.000/50.000 | Không có giá trị phân biệt, không nên dùng làm feature |
| `invoice_id` thiếu | 6/50.000 (0,012%) | Cần xử lý theo quy tắc định danh đã thống nhất |

### 3.2. Các trường dữ liệu đáng chú ý

Một số trường quan trọng trong dataset:

- `business_code`
- `cust_number`
- `name_customer`
- `clear_date`
- `posting_date`
- `due_in_date`
- `total_open_amount`
- `cust_payment_terms`
- `invoice_id`
- `isOpen`
- `doc_id`
- Các trường ngày tạo/chứng từ khác

**Nhận xét:** Dataset có các trường ngày cần thiết để xây dựng nhãn thanh toán sớm, đúng hạn hoặc trễ. Tuy nhiên, cần xác minh ý nghĩa nghiệp vụ và thời điểm phát sinh của từng trường trước khi đưa vào tập feature.

---

## 4. Đề xuất định nghĩa nhãn AI-02 và phân bố lớp

### 4.1. Quy tắc tạo nhãn tạm thời

Để đánh giá tính khả thi, báo cáo sử dụng công thức:

```python
days_late = (clear_date - due_in_date).days
```

Chỉ áp dụng cho các hóa đơn có `clear_date` hợp lệ.

| Nhãn | Điều kiện | Ý nghĩa |
|---|---|---|
| Early | `days_late < 0` | Thanh toán trước ngày đến hạn |
| On-time | `days_late == 0` | Thanh toán đúng ngày đến hạn |
| Late | `days_late > 0` | Thanh toán sau ngày đến hạn |

> **Lưu ý:** Đây là quy tắc nhãn tạm dùng để kiểm tra khả thi. Phải đối chiếu với định nghĩa nhãn chính thức tại W1-E1. Nếu W1-E1 sử dụng các khoảng ngày khác, cần tính lại phân bố lớp.

### 4.2. Phân bố nhãn

| Nhãn | Số lượng | Tỷ lệ trên 40.000 mẫu có nhãn |
|---|---:|---:|
| Early | 14.786 | 36,97% |
| On-time | 8.450 | 21,13% |
| Late | 16.764 | 41,91% |
| **Tổng có nhãn** | **40.000** | **100%** |
| Chưa quan sát kết quả (`clear_date` null) | 10.000 | Không gán nhãn |

### 4.3. Đánh giá điều kiện số lượng

| Yêu cầu nhóm | Kết quả | Đánh giá sơ bộ |
|---|---:|---|
| Tổng số đối tượng ≥ 2.000 | 40.000 mẫu có nhãn | Đạt sơ bộ |
| Mỗi lớp ≥ 100 mẫu | Lớp ít nhất có 8.450 mẫu | Đạt theo nhãn tạm |
| Không tự tạo nhãn cho dữ liệu thiếu kết quả | 10.000 mẫu chưa có `clear_date` được để riêng | Đáp ứng nguyên tắc |

**Kết luận:** Cả ba lớp đều vượt ngưỡng số lượng tối thiểu theo quy tắc nhãn tạm thời. Cần xác minh lại sau khi áp dụng chính thức quy tắc W1-E1 và xử lý trùng lặp.

---

## 5. Khả năng chia dữ liệu theo thời gian

Nhóm đề xuất chia dữ liệu theo `posting_date` tăng dần, không sử dụng random split.

### 5.1. Thiết kế rolling-origin và final holdout

| Giai đoạn | Train đến hết | Validation/Test | Early | On-time | Late | Tổng |
|---|---|---|---:|---:|---:|---:|
| Rolling fold 1 | 30/06/2019 | 01/07–31/08/2019 | 2.116 | 1.377 | 2.636 | 6.129 |
| Rolling fold 2 | 31/08/2019 | 01/09–31/10/2019 | 2.151 | 1.391 | 2.532 | 6.074 |
| Rolling fold 3 | 31/10/2019 | 01/11–31/12/2019 | 1.921 | 912 | 1.751 | 4.584 |
| Final holdout | 31/12/2019 | 01/01–29/02/2020 | 1.924 | 1.056 | 2.115 | 5.095 |

Các con số trên là thống kê các bản ghi đã đóng, có nhãn, được nhóm theo `posting_date` trong các giai đoạn tương ứng.

### 5.2. Nguyên tắc sử dụng tập dữ liệu

- Ba validation folds được sử dụng để đánh giá và lựa chọn mô hình.
- Final holdout phải được giữ riêng, chưa sử dụng trong quá trình chọn feature, tuning hoặc lựa chọn mô hình.
- Chỉ mở final holdout một lần sau khi đã chốt pipeline và mô hình.
- Không sử dụng random split vì có thể làm dữ liệu tương lai xuất hiện trong train và dữ liệu quá khứ xuất hiện trong test.

### 5.3. Kiểm soát leakage theo T0

`T0` là thời điểm hệ thống tạo dự đoán.

Mọi feature phải có sẵn tại hoặc trước `T0`.

Không được sử dụng:

- `clear_date` làm feature vì đây là thông tin tạo nhãn.
- Số ngày thực tế đến thanh toán.
- Trạng thái đóng hóa đơn phát sinh sau `T0`.
- Lịch sử khách hàng có chứa dữ liệu hóa đơn tương lai.
- Các trường chỉ được cập nhật sau thời điểm hệ thống tạo dự đoán.

Các feature lịch sử khách hàng phải được tính theo nguyên tắc point-in-time, chỉ dựa trên các giao dịch đã phát sinh trước `T0` của hóa đơn đang dự đoán.

---

## 6. Rủi ro trùng lặp, khách hàng và leakage

| Vấn đề | Rủi ro | Hướng xử lý |
|---|---|---|
| `invoice_id` thiếu hoặc trùng | Đếm sai số hóa đơn độc lập | Kiểm tra kết hợp `invoice_id`, `doc_id`, `business_code`, `cust_number` |
| `doc_id` có dòng lặp | Có thể là bản ghi trùng hoặc nhiều dòng hợp lệ | Kiểm tra nội dung các dòng trước khi loại |
| Một khách hàng có nhiều hóa đơn | Lịch sử khách hàng có thể gây leakage | Chỉ tính lịch sử trước T0 |
| Chia dữ liệu ngẫu nhiên | Dữ liệu tương lai lọt vào train | Chia theo thời gian |
| `clear_date` | Trực tiếp tiết lộ kết quả thanh toán | Chỉ dùng tạo target, loại khỏi feature |
| `isOpen` | Có thể phản ánh trạng thái sau T0 | Không dùng nếu chưa chứng minh có sẵn tại T0 |
| Các trường ngày tạo/chứng từ | Có thể phát sinh sau T0 hoặc mang ý nghĩa khác nhau | Xác minh nghiệp vụ và timestamp trước khi sử dụng |
| 10.000 dòng thiếu `clear_date` | Không biết kết quả thanh toán cuối cùng | Không tự gán nhãn Late; để riêng |

### 6.1. Lưu ý về khách hàng xuất hiện ở nhiều tập

Vì dataset có 1.099 khách hàng và nhiều hóa đơn trên mỗi khách hàng, cùng một khách hàng có thể xuất hiện trong train và test khi chia theo thời gian.

Điều này không nhất thiết là leakage nếu mục tiêu là dự đoán hóa đơn tương lai của khách hàng hiện hữu. Tuy nhiên, mọi feature lịch sử phải được tính đúng tại T0.

Nếu nhóm muốn đánh giá khả năng dự đoán cho khách hàng hoàn toàn mới, cần xây dựng thêm một kịch bản cold-start riêng.

---

## 7. PII, bảo mật và giới hạn sử dụng

Dataset có các trường như:

- `cust_number`
- `name_customer`
- Các mã nghiệp vụ liên quan đến khách hàng hoặc tổ chức

Các trường này có khả năng chứa thông tin định danh hoặc liên kết đến một đối tượng cụ thể.

Đề xuất xử lý:

1. Loại `name_customer` nếu không cần thiết cho mô hình.
2. Pseudonymize `cust_number` bằng mã thay thế.
3. Giới hạn quyền truy cập vào dữ liệu gốc.
4. Không công khai dữ liệu đã xử lý nếu chưa đánh giá quyền và điều kiện sử dụng.
5. Chỉ giữ lại các trường cần thiết cho AI-02.

Không thể kết luận dữ liệu đã được ẩn danh hoàn toàn chỉ dựa vào tên cột hoặc giấy phép CC0.

### 7.1. Giới hạn về hình ảnh hóa đơn

Dataset được kiểm tra là dữ liệu bảng CSV và không có ảnh scan/PDF hóa đơn.

| Nhu cầu | Mức độ phù hợp |
|---|---|
| Dự đoán thời điểm thanh toán hóa đơn | Phù hợp sơ bộ |
| Phân loại thanh toán sớm/đúng hạn/trễ | Phù hợp sơ bộ |
| OCR hóa đơn | Không phù hợp |
| Trích xuất ngày phát hành/ngày đến hạn từ ảnh | Không phù hợp |
| Kiểm tra chất lượng ảnh hóa đơn | Không phù hợp |

Nếu dự án có yêu cầu dữ liệu ảnh hóa đơn, nhóm cần tìm thêm một nguồn ảnh riêng có giấy phép rõ ràng. Không được xem dataset hiện tại là đã đáp ứng yêu cầu ảnh.

---

## 8. Bảng đánh giá khả thi tổng hợp

| Tiêu chí | Kết quả | Trạng thái |
|---|---|---|
| Nguồn và URL rõ ràng | Có trang Kaggle | Đạt sơ bộ |
| License/consent | CC0 theo thông tin nhóm cung cấp; cần lưu bằng chứng | Cần hoàn thiện bằng chứng |
| Tổng số mẫu ≥ 2.000 | 40.000 mẫu có nhãn trước khử trùng lặp cuối cùng | Đạt sơ bộ |
| Mỗi lớp ≥ 100 | Cả ba lớp vượt ngưỡng theo nhãn tạm | Đạt sơ bộ |
| Test ≥ 30 mẫu/lớp | Final holdout có trên 30 mẫu/lớp | Đạt sơ bộ |
| Ít nhất 3 rolling-origin folds | Có thể bố trí 3 folds | Đạt sơ bộ |
| Giữ final test chưa đụng | Có thiết kế holdout riêng | Cần thực hiện đúng quy trình |
| Kiểm tra trùng invoice | Có dấu hiệu thiếu/trùng ID | Cần xử lý |
| Kiểm tra leakage | Đã xác định các trường rủi ro | Cần kiểm tra trong pipeline |
| PII và ẩn danh | Có trường khách hàng | Cần xử lý |
| Ảnh hóa đơn | Dataset không có ảnh | Không đáp ứng nếu dự án yêu cầu ảnh |

---

## 9. Kết luận và quyết định đề xuất

Dataset **Payment Date Dataset** là nguồn dữ liệu phù hợp sơ bộ cho AI-02 ở dạng dữ liệu bảng.

Kết quả kiểm tra trực tiếp cho thấy:

- Dataset có 50.000 dòng và 19 cột.
- Có 40.000 hóa đơn đã có `clear_date`, có thể xác định nhãn theo chênh lệch giữa `clear_date` và `due_in_date`.
- Theo quy tắc nhãn tạm thời, cả ba lớp Early, On-time và Late đều vượt ngưỡng 100 mẫu.
- Có thể bố trí ba rolling-origin validation folds và một final holdout theo thời gian, với số lượng từng lớp vượt ngưỡng 30.
- Dataset có thông tin license CC0 theo thông tin nhóm cung cấp, cần lưu bằng chứng tại thời điểm tải.
- Dataset không bao gồm ảnh hóa đơn.
- Cần xử lý trùng/thiếu định danh, PII và leakage trước khi huấn luyện.

**Quyết định đề xuất:** Chấp nhận dataset làm nguồn dữ liệu ứng viên cho AI-02 và tiếp tục bước kiểm tra/làm sạch dữ liệu. Chưa tuyên bố đạt cuối cùng hoặc bắt đầu huấn luyện chính thức cho đến khi hoàn tất các điều kiện còn lại, đặc biệt là xác nhận nhãn W1-E1 và kiểm tra invoice độc lập sau khử trùng lặp.

Không tạo dữ liệu test giả để bù số lượng thiếu. 10.000 hóa đơn chưa có `clear_date` không được tự động gán nhãn Late.

---

## 10. Nguồn tham khảo

1. Rajat Tomar. *Payment Date Dataset*. Kaggle.  
   https://www.kaggle.com/datasets/rajattomar132/payment-date-dataset

2. Creative Commons. *CC0 1.0 Universal – Public Domain Dedication*.  
   https://creativecommons.org/publicdomain/zero/1.0/

3. Kaggle. *Terms of Use*.  
   https://www.kaggle.com/terms

---

## PHỤ LỤC – PHƯƠNG PHÁP KIỂM TRA DỮ LIỆU

Các bước kiểm tra đã thực hiện trên `dataset.csv`:

1. Đọc CSV bằng pandas.
2. Kiểm tra kích thước dữ liệu (`shape`), tên cột và kiểu dữ liệu.
3. Kiểm tra giá trị thiếu (`isna`) và số lượng giá trị duy nhất (`nunique`).
4. Kiểm tra phạm vi `posting_date`, `due_in_date`, `clear_date`.
5. Tính `days_late = clear_date - due_in_date` trên các dòng có `clear_date`.
6. Đếm số lượng từng nhãn và tổng hợp theo khoảng thời gian `posting_date`.
7. Kiểm tra sơ bộ khả năng tạo rolling-origin folds và final holdout.

**Ghi chú:** Các số liệu trong báo cáo là kết quả kiểm kê tệp ZIP đã được cung cấp trong quá trình làm việc. Đây không phải số liệu ước lượng. Các kết quả phân lớp vẫn phụ thuộc vào việc thống nhất định nghĩa nhãn W1-E1 và quy tắc khử trùng lặp cuối cùng.
