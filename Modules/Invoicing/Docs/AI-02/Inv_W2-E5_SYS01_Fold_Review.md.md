# W2-E5 – Fold, giấy phép dataset và vòng đời SYS-01 (AI-02)

**Người phụ trách:** Thanh Ngân
**Trạng thái:** Bản nháp

## 1. Phương án fold (dự kiến)
Dùng rolling-origin: luôn học trên quá khứ, đánh giá trên giai đoạn sau.

| Fold | Train | Test |
|---|---|---|
| 1 | Giai đoạn 1 | Giai đoạn 2 |
| 2 | Giai đoạn 1–2 | Giai đoạn 3 |
| 3 | Giai đoạn 1–3 | Giai đoạn 4 |

Quy tắc:
- Xếp hóa đơn theo thời điểm dự đoán T0, không trộn ngẫu nhiên.
- Feature phải có `available_at <= T0`.
- Train chỉ gồm hóa đơn đã biết nhãn trước khi giai đoạn test bắt đầu.
- Một `invoice_id` không nằm ở cả train và test của cùng fold.

Điều kiện trước khi chốt:
- Đếm ON_TIME, LATE, VERY_LATE ở train và test của từng fold.
- Test của Fold 3 có ít nhất 30 mẫu VERY_LATE (cần Leader xác nhận cách hiểu này).
- Nếu chưa đủ: đề xuất đổi mốc chia hoặc độ dài giai đoạn, không nhân bản mẫu trong tập test.

| Fold | Tập | ON_TIME | LATE | VERY_LATE |
|---|---|---|---|---|
| 1–3 | train / test | Pending | Pending | Pending |

## 2. Giấy phép dataset – Pending, chờ chốt nguồn
| Mục | Nội dung |
|---|---|
| Tên dataset | |
| Link nguồn | |
| Loại giấy phép | |
| Được dùng cho mục đích của dự án? | |
| Ngày truy cập | |
| File bằng chứng (ảnh, bản lưu điều khoản) | |

## 3. Đối chiếu bảng `invoice_payment_predictions` với SYS-01
Nguồn: `AI_REQUIREMENTS_STANDARD.md` (SYS-01..03) và migration `2026_12_27_000003_create_invoice_payment_predictions_table.php`.

### 3.1 Trạng thái
Chuẩn: `requested → queued → running → proposed / abstained / failed → accepted / rejected / expired`
Hiện tại: `active` (mặc định), `expired`, `overridden`.

| Hiện tại | Đề xuất | Ghi chú |
|---|---|---|
| active | proposed | Mặc định của bản ghi mới đổi thành requested |
| expired | expired | Giữ nguyên |
| overridden | rejected (người dùng không đồng ý) hoặc expired (bị dự đoán mới thay) | Phải lưu lý do |

### 3.2 Trường dữ liệu
| SYS yêu cầu | Cột hiện có | Kết luận |
|---|---|---|
| input_snapshot, hash | không | Thiếu |
| model version | model_version | Đạt |
| checkpoint | không | Thiếu |
| schema version | không (dataset_version là khác) | Thiếu |
| tokenizer version | không | Cần Leader xác nhận có áp dụng cho model dạng bảng không |
| requester, quyền | không | Thiếu |
| cutoff | feature_as_of | Đạt |
| output | predicted_class, risk_group, explanation_summary | Đạt |
| nguồn, phiên bản nguồn | invoice_id | Thiếu phiên bản nguồn |
| confidence | 3 cột probability_* | Đạt, cần hiệu chuẩn (SYS-03) |
| thời gian | predicted_at, timestamps | Đạt |
| lý do override, người quyết định (SYS-03) | không | Thiếu |
| idempotency key | unique(invoice_id, model_version, feature_as_of) | Đạt một phần |

## 4. Đề xuất (chờ Leader xác nhận)
Không sửa migration cũ, thêm migration mới. Bản dưới đây chưa chạy thử.

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoice_payment_predictions', function (Blueprint $table) {
            $table->string('status', 20)->default('requested')->change();
            $table->string('idempotency_key', 100)->nullable()->unique('inv_pred_key_uq');
            $table->json('input_snapshot')->nullable();
            $table->char('input_hash', 64)->nullable();
            $table->char('checkpoint_sha256', 64)->nullable();
            $table->string('schema_version', 50)->nullable();
            $table->string('source_version', 100)->nullable();
            $table->unsignedBigInteger('requested_by')->nullable();
            $table->unsignedBigInteger('decided_by')->nullable();
            $table->dateTime('decided_at')->nullable();
            $table->text('decision_reason')->nullable();
            $table->text('expired_reason')->nullable();
        });

        DB::table('invoice_payment_predictions')->where('status', 'active')->update(['status' => 'proposed']);
        DB::table('invoice_payment_predictions')->where('status', 'overridden')->update(['status' => 'rejected']);
    }

    public function down(): void
    {
        DB::table('invoice_payment_predictions')->where('status', 'proposed')->update(['status' => 'active']);
        DB::table('invoice_payment_predictions')->where('status', 'rejected')->update(['status' => 'overridden']);

        Schema::table('invoice_payment_predictions', function (Blueprint $table) {
            $table->string('status', 20)->default('active')->change();
            $table->dropUnique('inv_pred_key_uq');
            $table->dropColumn([
                'idempotency_key', 'input_snapshot', 'input_hash', 'checkpoint_sha256', 'schema_version',
                'source_version', 'requested_by', 'decided_by', 'decided_at', 'decision_reason', 'expired_reason',
            ]);
        });
    }
};
```

Câu hỏi cho Leader:
1. Có đổi sang bộ trạng thái SYS-01 không?
2. Quyền (SYS-02) lưu ở bảng này hay dùng cơ chế chung?
3. Bản ghi `overridden` cũ chuyển thành rejected hay expired?

Tham khảo: CRM đã mô tả bảng `crm_ai_predictions` theo SYS-01 (`Modules/CRM/CUSTOMIZATION.md`, dòng 48).
