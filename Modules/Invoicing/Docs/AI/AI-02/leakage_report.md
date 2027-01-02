# W2-E2 – Báo cáo kiểm tra rò rỉ (AI-02)

**Phạm vi:** chạy thử công cụ trên dữ liệu giả. Chưa chạy trên dataset thật, nên báo cáo này không kết luận dataset sạch hay không.

## Cách chạy

- Bài kiểm tra: `php Modules/Invoicing/Tests/inv_prediction_verify.php`
- Kiểm một cặp train/test: `php Modules/AI/Services/Inv_Prediction/Inv_CheckLeakage.php train.json test.json report.json`

## Kết quả ngày 02/01/2027 (PHP 8.3, Linux)

- Bài kiểm tra: 9/9 PASS.
- Mẫu cố ý có lỗi (1 dòng train, 1 dòng test, cùng khách hàng, test chứa `clear_date` sau mốc): 2 lỗi (`FORBIDDEN_FEATURE`, `FUTURE_FEATURE`), 1 cảnh báo (`OVERLAP_CUSTOMER_ID`), kết luận KHÔNG ĐẠT.

## Giới hạn

- Danh sách cấm so theo tên cột. Cột đổi tên mà vẫn chứa thông tin tương lai thì chỉ bị bắt nếu `available_at` đúng.
- Khi có dataset: đối chiếu tên cột thật, chạy lại và cập nhật báo cáo.
