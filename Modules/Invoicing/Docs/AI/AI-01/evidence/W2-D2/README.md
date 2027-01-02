# W2-D2 – Trích chữ và tọa độ (chạy nội bộ)

Ngày chạy thử: 02/01/2027. Dữ liệu: hóa đơn giả tự tạo trong Tests/fixtures/extraction/, không phải hóa đơn thật.

Môi trường chạy thử: Linux, PHP 8.3.6, tesseract 5.3.4, pdftotext 24.02.0. Chưa chạy trong Docker của dự án.

Chạy lại: php Modules/Invoicing/Tests/inv_extraction_verify.php

Kết quả: 4/4 PASS (PDF có lớp chữ, PDF scan, ảnh, ảnh xoay 90 độ); file JSON cùng thư mục.

Giới hạn:
- Trang PDF được coi là scan khi lớp chữ có dưới 10 từ; trang vừa có chữ vừa có ảnh scan có thể bị sót.
- Chưa thử ảnh chụp mờ, nghiêng ít, bảng qua trang, ảnh có EXIF xoay.
- Bài thử chỉ kiểm tra số hóa đơn, tổng tiền và tọa độ nằm trong trang, chưa đo độ chính xác (F1).
