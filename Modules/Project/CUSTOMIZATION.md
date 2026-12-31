# Khai báo custom Project

File dùng chung của nhóm module Project, mỗi luồng một mục theo mã yêu cầu (mẫu ở `CUSTOMIZATION_GUIDE.md` §4).

## PRJ-MF-01 — Khởi tạo dự án và phân quyền

> Trạng thái: Đề xuất tuần 1, chờ nhóm xác nhận.
> Code tuần 1 chỉ gồm provider; chưa có migration/service nghiệp vụ.

### 1. Phạm vi và căn cứ

- Người phụ trách: Nguyễn Gia Hiếu.
- Mã yêu cầu: PRJ-FR-01, PRJ-MF-01, PRJ-AC-01,
  PRJ-RQ-CORE-01.
- Căn cứ: REQUIREMENTS.md của Project, mục 3–6, 8, 11–12;
  CUSTOMIZATION_GUIDE.md; Examples/README.md.
- Nguồn tham khảo theo mục 11:
  Odoo 18 — Project management:
  https://www.odoo.com/documentation/18.0/applications/services/project/project_management.html
- Nguồn dùng làm căn cứ phạm vi; chính sách quyền cụ thể
  cần được xác nhận trước khi triển khai.

Tuần 1:

- Provider nạp toàn bộ migration/view.
- Đề xuất schema dự án, thành viên và audit.
- Chốt trạng thái/version, quyền/audit và giao diện chung.
- Phối hợp Tuấn chuẩn bị nguồn dữ liệu MF-06.

Tuần 2 trở đi:

- Migration, model, service, endpoint và giao diện.
- Tạo/sửa nháp, danh sách, chi tiết, thành viên, bắt đầu dự án.
- Mốc/tài liệu nền tích hợp với MF-04.

### 2. Schema nền đề xuất

Dùng tiền tố prj\_, ID bigint tự tăng, thống nhất với MF-02.

#### prj_projects

| Cột                    | Kiểu dự kiến            | Quy tắc                            |
| ---------------------- | ----------------------- | ---------------------------------- |
| id                     | id()                    | Primary key                        |
| code                   | string(50)              | Phạm vi unique cần chốt            |
| name                   | string(255)             | Bắt buộc                           |
| objective              | text, nullable          | Mục tiêu; bắt buộc trước khi start |
| scope                  | text, nullable          | Phạm vi                            |
| created_by             | FK users.id             | Server lấy từ user đăng nhập       |
| manager_id             | FK users.id, nullable   | Thiếu chủ trì thì giữ draft        |
| start_on, due_on       | date, nullable          | due_on không trước start_on        |
| reference_budget       | decimal(19,4), nullable | Ngân sách tham chiếu               |
| currency               | string(3), nullable     | Đi cùng ngân sách                  |
| visibility             | string(24)              | Đề xuất private                    |
| status                 | string(24)              | Mặc định draft                     |
| version                | unsignedInteger         | Mặc định 1                         |
| idempotency_key        | uuid                    | Mã yêu cầu tạo                     |
| creation_hash          | string(64)              | Hash input tạo, bất biến           |
| created_at, updated_at | timestamps              |                                    |

- Unique: created_by + idempotency_key.
- Index: manager_id + status.
- Khóa ngoại users dùng restrict; không cascade xóa lịch sử.
- Không nhận created_by/status/version thực tế tùy ý từ client.
- Code, tiền tệ và độ chính xác ngân sách phải chốt trước migration.
- Không dùng float cho tiền.

Nguồn customer và phạm vi doanh nghiệp/đơn vị: chờ xác nhận.
Không tự tạo dữ liệu gốc thay module sở hữu.
Các phần bắt buộc còn thiếu phải bổ sung trước triển khai liên quan;
chưa coi RQ-CORE-01 hoàn tất.

#### prj_project_members

| Cột                    | Kiểu dự kiến       | Quy tắc                              |
| ---------------------- | ------------------ | ------------------------------------ |
| id                     | id()               | Primary key                          |
| project_id             | FK prj_projects.id | Không nullable                       |
| user_id                | FK users.id        | Không nullable                       |
| role                   | string(24)         | Đề xuất member / acceptor / external |
| status                 | string(24)         | Đề xuất active / revoked             |
| created_at, updated_at | timestamps         |                                      |

- Unique: project_id + user_id.
- Index: user_id + status.
- Chủ trì xác định bởi prj_projects.manager_id,
  không lưu thêm role manager.
- Chủ trì phải có membership nội bộ active.
- acceptor không tự được duyệt mọi mốc;
  MF-04 kiểm tra người được phân công.
- Thu hồi membership giữ lịch sử.
- Xử lý task đang giao khi thu hồi thành viên:
  chờ chốt cùng MF-02/MF-03.

#### prj_project_audits

| Cột                     | Kiểu dự kiến          | Quy tắc                       |
| ----------------------- | --------------------- | ----------------------------- |
| id                      | id()                  | Primary key                   |
| project_id              | FK prj_projects.id    | Dự án liên quan               |
| actor_id                | FK users.id           | Người thực hiện               |
| action                  | string(100)           | Server xác định               |
| subject_type            | string(50)            | Loại đối tượng theo allowlist |
| subject_id              | bigint                | ID đối tượng                  |
| before_data, after_data | json, nullable        | Chỉ trường được phép lưu      |
| reason                  | text, nullable        | Lý do                         |
| request_id              | string(100), nullable | Truy vết                      |
| created_at              | timestamp             | Thời điểm                     |

- Index: project_id + created_at; subject_type + subject_id.
- Ghi cùng transaction với thay đổi nghiệp vụ.
- Không có nghiệp vụ sửa/xóa audit.
- Không cascade xóa user/project làm mất audit.
- Không lưu secret hoặc toàn bộ payload nhạy cảm.
- request_id không thay thế cơ chế chống trùng.

### 3. Trạng thái và version

Trạng thái dự án:

- draft, active, paused, completed, cancelled.
  (nháp, đang hoạt động, tạm dừng, đã hoàn tất, đã hủy)

MF-01 phụ trách tạo/sửa draft và draft → active.
Thiếu chủ trì không được chuyển active.

Đề xuất MF-02 chỉ sửa kế hoạch khi project active.
Nếu cần lập kế hoạch ở draft hoặc sửa ở paused,
nhóm phải xác nhận trước.

Quy tắc version:

- Request sửa gửi expected_version.
- Trong transaction: khóa project, kiểm tra quyền và version.
- Sai version trả 409, không tự ghi đè.
- Thay đổi project/membership/chủ trì tăng version dự án.
- Version task do MF-02/MF-03 quản lý riêng.
- Khi cùng chạm dữ liệu: thống nhất lock project trước task/
  đối tượng con để tránh đảo thứ tự khóa.

Chống tạo trùng:

- Cùng người tạo, cùng key/cùng input: không tạo thêm.
- Cùng key/khác input: trả 409.
- Unique constraint bảo vệ request đồng thời.
- Replay vẫn kiểm tra quyền hiện tại.
- creation_hash không thay đổi khi project được sửa.

### 4. Ma trận quyền đề xuất

Mọi trường hợp cần access Project và kiểm tra quyền bản ghi.

| Thao tác            | Người tạo draft chưa có chủ trì | Chủ trì        | member | acceptor       | external |
| ------------------- | ------------------------------- | -------------- | ------ | -------------- | -------- |
| Xem toàn bộ project | Có                              | Có             | Có     | Có             | Không    |
| Sửa draft           | Có                              | Có             | Không  | Không          | Không    |
| Quản lý thành viên  | Có                              | Có             | Không  | Không          | Không    |
| Xác nhận start      | Không                           | Có             | Không  | Không          | Không    |
| Xem audit           | Có                              | Có             | Không  | Không          | Không    |
| Duyệt nghiệm thu    | Không mặc định                  | Không mặc định | Không  | Theo phân công | Không    |

- External chỉ đọc task được chia sẻ qua quyền task của MF-02.
- Người ngoài không đọc dữ liệu riêng qua URL, danh sách hoặc file.
- Quyền đặc biệt của người tạo chỉ áp dụng draft chưa có chủ trì.
- Sau bàn giao, người tạo cần tư cách truy cập hợp lệ.
- Quyền xem task/tài liệu vẫn phải kiểm tra riêng.

Chờ Lead xác nhận:

- Ai được tạo project.
- Ma trận trên và quyền đổi chủ trì.
- Chính sách Super Admin.
- Điều kiện thêm người ngoài phạm vi.
- Điều kiện dữ liệu bắt buộc trước start.
- Retention và quyền xem audit.

Core có Super Admin Gate bypass; implementation phải xử lý rõ,
không mặc định Policy có thể chặn bypass hiện tại.

### 5. Hợp đồng quyền/audit

Namespace: Modules\Project\Services.

ProjectAccess:

```php
public function authorizeCreate(User $user): void;

public function authorize(
    User $user,
    string $ability,
    Project $project
): void;

public function readableProjects(User $user): Builder;
```

- Builder là Eloquent Builder của Project, caller tiếp tục phân trang.
- Ability: view, update, manage_members, start, view_audit.
- Không đủ quyền: AuthorizationException, HTTP 403.
- Query đã scope không thấy hồ sơ: HTTP 404.
- Không đưa project vào danh sách đầy đủ chỉ vì có task được share.
- Kiểm tra quyền không thay thế kiểm tra trạng thái/version.

ProjectAudit:

```php
public function record(
    User $actor,
    Project $project,
    string $action,
    Model $subject,
    array $before,
    array $after,
    ?string $reason = null,
    ?string $requestId = null
): void;
```

- Caller mở transaction; audit lỗi phải rollback nghiệp vụ.
- Actor lấy từ server, subject thuộc đúng project.
- Action/subject và trường before/after theo allowlist.
- Dùng chung cho các luồng; không ghi audit thành công khi request fail.

Đây là hợp đồng thiết kế, chưa có implementation.
Đầu tuần 2 dự kiến bàn giao bản dùng được và ví dụ gọi.

### 6. Giao diện chung

Đề xuất view cha: project::layouts.app.

Quy ước Blade:

- title: Tiêu đề trình duyệt.
- page-title: Tiêu đề trang.
- actions: Nút thao tác theo quyền.
- content: Nội dung từng luồng.
- scripts: Script riêng khi cần.

Thành phần chung:

- Header ERP, tên module và đăng xuất.
- Điều hướng dự án và breadcrumbs.
- Thông báo thành công, validation, conflict và không đủ quyền.
- Nhãn trạng thái thống nhất; ngày/tiền có đơn vị rõ.
- Các luồng tự làm nội dung trang và dùng chung layout.
- Không gọi route chưa tồn tại trong menu.
- Không dùng việc ẩn menu/nút thay cho quyền server.
- Escape nội dung; form ghi dữ liệu có CSRF.
- Asset của layout Project dùng nội bộ.

Tuần 1 chốt quy ước; tuần 2 bàn giao layout dùng được.
Chưa tạo giao diện hoặc route giả chỉ để minh họa.

### 7. Hợp đồng với các luồng khác

- MF-02:
  - project_id → prj_projects.id bigint.
  - Dùng membership và quyền/audit trên.
  - Cùng chốt chia sẻ task cho external.
  - Đề xuất dữ liệu task share do MF-02 sở hữu.
- MF-03:
  - Trạng thái/version task theo hợp đồng với MF-02.
  - Audit nghiệp vụ chung không thay lịch sử tiến độ phục vụ MF-07.
- MF-04:
  - Dùng chung mốc/deliverable và liên kết tài liệu nền.
  - Chốt service/schema trước khi hoàn tất MF-01.
  - Không tạo kho mốc/tài liệu trùng.
- MF-05:
  - Dùng status/version và quyền/audit chung.
  - Quy tắc đóng/mở lại thuộc MF-05.

### 8. Route, migration, kiểm thử và triển khai

- Route/request/response cụ thể: bổ sung trước khi viết endpoint.
- Route có auth, access Project và quyền bản ghi.
- Scanner hiện có bọc module.active.
- Giữ examples, không đăng ký trùng route.
- Không thêm dependency/env/queue cho đợt dựng nền.

Migration tuần 2:

- Schema Builder, không DB ENUM/SQL riêng driver.
- Tên index/foreign key ngắn.
- Không sửa migration đã chạy.
- Có kế hoạch nâng cấp, backup/phục hồi trước chạy chung.
- Không dùng migrate:fresh hoặc xóa volume để sửa lỗi.
- Driver chưa kiểm tra phải ghi rõ.

Kiểm thử nghiệp vụ dự kiến:

- Thiếu chủ trì giữ draft.
- Người ngoài không đọc/sửa dữ liệu riêng.
- External chỉ thấy task được chia sẻ.
- Thu hồi thành viên mất quyền tương ứng.
- Sửa cùng version có conflict.
- Request trùng không tạo thêm project/audit.
- Audit lỗi thì nghiệp vụ rollback.
- Tắt Project chặn endpoint.

Tuần 1:

- Kiểm tra cú pháp provider.
- Kiểm tra ứng dụng khởi động và Project được nhận diện.
- Mở được bài mẫu Project.
- Không đổi DB; phục hồi bằng revert code.

Kết quả: Chưa kiểm tra.
Review/PR: <Leader>.

## PRJ-MF-02 — Phân rã công việc và lập kế hoạch

> Trạng thái: **đề xuất tuần 1, chưa chốt**. Chỗ ghi **[chờ xác nhận – MF-0x]** là phần của luồng khác, được đề xuất tạm để bảng MF-02 hoàn chỉnh; người phụ trách luồng đó sửa lại cho khớp. Chỗ ghi **chưa xác nhận** là quyết định chưa có nguồn, chờ Leader/chủ nghiệp vụ chốt.

- **Mã thay đổi / người phụ trách:** PRJ-MF-02 / Nguyễn Thanh Tuấn.
- **FR, MF, AC liên quan:** PRJ-FR-02, PRJ-MF-02, PRJ-AC-02, PRJ-RQ-CORE-02.
- **Phần mềm tham khảo:**
  - Odoo 18 — [Sub-tasks](https://www.odoo.com/documentation/18.0/applications/services/project/tasks/sub-tasks.html): task cha – task con. `REQUIREMENTS.md` gán nguồn này cho PRJ-MF-02.
  - Odoo 18 — [Task dependencies](https://www.odoo.com/documentation/18.0/applications/services/project/tasks/task_dependencies.html): task bị chặn bởi task khác. `REQUIREMENTS.md` gán nguồn này cho PRJ-MF-03; MF-02 chỉ dùng phần khai báo quan hệ phụ thuộc.
- **Phần giữ nguyên từ nguồn / requirements:**
  - Cây công việc (task con) — Odoo Sub-tasks; MF-02 bước 1.
  - Phụ thuộc giữa các task — Odoo Task dependencies; MF-02 bước 3.
  - Thuộc tính công việc: người nhận, ưu tiên, hạn, phụ thuộc, ước lượng — `REQUIREMENTS.md` mục 4.
  - Trạng thái Chờ làm → Đang làm → Chờ kiểm tra → Hoàn tất; Bị chặn — `REQUIREMENTS.md` mục 4.
  - Chặn phụ thuộc vòng và chặn giao cho người không có quyền tham gia — PRJ-AC-02; kiểm tra cha–con và phụ thuộc trước khi công bố — PRJ-RQ-CORE-02.
  - Chốt kế hoạch làm cơ sở theo dõi — MF-02 bước 5 (căn cứ cho `plan_state`).
  - Việc bắt buộc (`is_required`) — PRJ-RQ-CORE-04 ("required tasks", chặn bàn giao khi task bắt buộc chưa done) và MF-05 ("còn việc bắt buộc: chặn đóng").
  - Không xóa cứng task đã chốt kế hoạch — MF-05 "hoàn tất dự án không xóa giờ công, tài liệu và chi phí", PRJ-AC-05 "sau đóng, lịch sử vẫn xem được", PRJ-RQ-CORE-03 "giữ lịch sử".
  - Tiền tố tên bảng `prj_` — `CUSTOMIZATION_GUIDE.md` §7 mục 5.
  - Điều chỉnh phải giữ lý do — `REQUIREMENTS.md` mục 4: "các nhánh hủy, từ chối hoặc điều chỉnh phải giữ lý do và liên kết bản gốc". Sửa hạn/ước lượng/người nhận sau khi chốt kế hoạch phải kèm lý do.
  - Lưu người thao tác, thời điểm, trạng thái trước/sau và lý do cho thao tác nhạy cảm — `REQUIREMENTS.md` mục 8 "Truy vết".
  - Việc phụ thuộc hoặc bị chặn phải hiển thị nguyên nhân — `REQUIREMENTS.md` mục 5 quy tắc 2 (giao diện tuần 2–3).
  - Chỉ lập kế hoạch khi dự án còn hoạt động — tiền điều kiện MF-02; trạng thái dự án theo `REQUIREMENTS.md` mục 4 (Nháp → Đang thực hiện → Tạm dừng → Hoàn tất/Hủy).
  - Cộng tác viên ngoài chỉ đọc task được chia sẻ — PRJ-RQ-CORE-01.
- **Cần chủ nghiệp vụ xác nhận (chưa có nguồn):**
  - Ngưỡng quá tải.
  - Sửa hạn/ước lượng sau khi chốt kế hoạch có cần **duyệt** không (lý do thì đã bắt buộc) — "baseline/scope change" là điểm G0 của requirements.
  - Hủy một task đã chốt kế hoạch: requirements không có trạng thái "Hủy" cho công việc; cần chốt cách hủy (có lý do) vì task đã chốt không xóa cứng.
  - Danh sách mức ưu tiên — requirements chỉ ghi "ưu tiên", đề xuất `low` / `normal` / `high` / `urgent`.
  - Giá trị mặc định của `is_required` (đề xuất `true`).
  - Task đang giao cho thành viên bị gỡ khỏi dự án xử lý thế nào (requirements chỉ yêu cầu "kiểm tra phân quyền khi đổi thành viên").
- **Phạm vi đợt này (tuần 1):** chỉ đề xuất bảng `prj_tasks`, `prj_task_dependencies`. Chưa có migration, model, route, giao diện (tuần 2–3).
- **Route, method, request/response:** chưa thiết kế (tuần 2).
- **Vai trò, permission:** `access Project` cấp module; cấp bản ghi dùng hàm kiểm tra quyền dùng chung của MF-01 **[chờ xác nhận – MF-01]**. Chỉ Quản lý dự án tạo/sửa kế hoạch; người nhận việc phải là thành viên dự án; chỉ thao tác khi dự án ở trạng thái còn hoạt động. Cộng tác viên ngoài chỉ đọc task được chia sẻ — cách đánh dấu chia sẻ (cột trên `prj_tasks` hay bảng riêng) **[chờ xác nhận – MF-01]**.
- **Bảng dữ liệu:** xem mục [Bảng đề xuất](#bảng-đề-xuất). Dữ liệu gốc của `prj_tasks`, `prj_task_dependencies` thuộc MF-02; `status` sau khi tạo thuộc MF-03.
  - Tiền tố `prj_` theo `CUSTOMIZATION_GUIDE.md` §7 mục 5 (tránh trùng tên bảng giữa phân hệ, như `ai_*` của module AI); quy tắc áp dụng cho bảng của mọi luồng (vd. `prj_projects`, `prj_project_members`).
  - Người nhận việc trỏ `users.id`. Theo "Ranh giới dữ liệu dùng chung" (`REQUIREMENTS.md`), hồ sơ nhân viên thuộc Employees; Employees chưa được làm nên tạm dùng tài khoản người dùng, tích hợp Employees ghi `pending`.
- **Migration:** chưa viết. Khi viết: Schema Builder, không ENUM / SQL riêng của từng DB, tên index ngắn tiền tố `prj_`, chạy được MySQL / PostgreSQL / SQL Server; migration nạp qua provider của MF-01.
- **Service, idempotency:** tạo task có `idempotency_key` (unique theo dự án); sửa task kiểm tra `version` trong transaction có `lockForUpdate`, lệch → 409; thêm phụ thuộc kiểm tra vòng trong transaction (theo mẫu `app/Training/Drafts.php`). Mỗi thao tác tạo/sửa/thêm phụ thuộc/chốt kế hoạch ghi audit qua hàm audit dùng chung của MF-01 **[chờ xác nhận – MF-01]**: người thao tác, thời điểm, giá trị trước/sau, lý do; không ghi nguyên payload.
- **Config/env mới:** không.
- **Phụ thuộc / hợp đồng tích hợp:** xem mục [Liên quan luồng khác](#liên-quan-luồng-khác).
- **Kiểm tra ánh xạ AC (dự kiến tuần 3):** A → B rồi B → A bị chặn; cha–con vòng bị chặn; giao cho người ngoài dự án bị chặn; hai người sửa cùng `version` → 409; gửi trùng `idempotency_key` không tạo thêm task.
- **Triển khai, smoke test, khôi phục:** chưa có.
- **AI:** MF-06 (gợi ý WBS) nhập kết quả vào `prj_tasks` ở `plan_state = draft`, Quản lý xác nhận mới `published`; `source_ref` giữ liên kết tới brief. Dữ liệu/train MF-06 từ tuần 3.
- **Người review / Leader tích hợp / PR:** Leader. Nơi push nhánh và mở PR theo hướng dẫn của Leader.

### Bảng đề xuất

#### `prj_tasks`

| Cột                        | Kiểu                   | Null  | Ghi chú                                                                                                                     |
| -------------------------- | ---------------------- | ----- | --------------------------------------------------------------------------------------------------------------------------- |
| `id`                       | `id()`                 |       |                                                                                                                             |
| `project_id`               | FK → `prj_projects.id` | không | **[chờ xác nhận – MF-01]** giả định bigint tự tăng; `restrict` khi xóa                                                      |
| `parent_id`                | FK → `prj_tasks.id`    | có    | Cây công việc; không vòng, cùng dự án                                                                                       |
| `code`                     | string(40)             | không | Mã trong dự án, vd. `1.2.3`                                                                                                 |
| `title`                    | string(200)            | không |                                                                                                                             |
| `description`              | text                   | có    |                                                                                                                             |
| `expected_result`          | text                   | có    | Kết quả mong đợi / tiêu chí hoàn tất (MF-02 bước 2)                                                                         |
| `source_ref`               | string(200)            | có    | Liên kết yêu cầu/brief (RQ-CORE-02 "requirement links")                                                                     |
| `estimate_minutes`         | unsignedInteger        | có    | Ước lượng, số nguyên phút                                                                                                   |
| `start_on`                 | date                   | có    |                                                                                                                             |
| `due_on`                   | date                   | có    | Không trước `start_on`                                                                                                      |
| `priority`                 | string(16)             | không | `low` / `normal` / `high` / `urgent`, mặc định `normal` — **chưa xác nhận**                                                 |
| `assignee_id`              | FK → `users.id`        | có    | Phải là thành viên dự án                                                                                                    |
| `milestone_id`             | bigint                 | có    | **[chờ xác nhận – MF-04]** nối FK khi có bảng mốc                                                                           |
| `is_required`              | boolean                | không | Việc bắt buộc (RQ-CORE-04, MF-05); mặc định `true` — **chưa xác nhận**; MF-04 dùng khi nghiệm thu, MF-05 khi rà việc còn mở |
| `plan_state`               | string(16)             | không | `draft` / `published`, mặc định `draft` (căn cứ MF-02 bước 5)                                                               |
| `status`                   | string(24)             | không | Mặc định `todo`; **[chờ xác nhận – MF-03]**                                                                                 |
| `version`                  | unsignedInteger        | không | Mặc định 1, mỗi lần sửa +1                                                                                                  |
| `idempotency_key`          | uuid                   | không | Chống gửi trùng                                                                                                             |
| `created_by`               | FK → `users.id`        | không |                                                                                                                             |
| `created_at`, `updated_at` | timestamps             |       |                                                                                                                             |

| Index                         | Cột                             | Loại   |
| ----------------------------- | ------------------------------- | ------ |
| `prj_task_code_uq`            | `project_id`, `code`            | unique |
| `prj_task_idem_uq`            | `project_id`, `idempotency_key` | unique |
| `prj_task_parent_idx`         | `parent_id`                     | index  |
| `prj_task_assignee_idx`       | `assignee_id`, `status`         | index  |
| `prj_task_project_status_idx` | `project_id`, `status`          | index  |
| `prj_task_milestone_idx`      | `milestone_id`                  | index  |

Không xóa cứng task đã `published` (giữ lịch sử — MF-05, PRJ-AC-05, PRJ-RQ-CORE-03); task `draft` được xóa.

#### `prj_task_dependencies`

`task_id` phải chờ `depends_on_task_id` xong (kết thúc → bắt đầu).

| Cột                  | Kiểu                   | Null  | Ghi chú                  |
| -------------------- | ---------------------- | ----- | ------------------------ |
| `id`                 | `id()`                 |       |                          |
| `project_id`         | FK → `prj_projects.id` | không | Kiểm tra vòng theo dự án |
| `task_id`            | FK → `prj_tasks.id`    | không | Task phải chờ            |
| `depends_on_task_id` | FK → `prj_tasks.id`    | không | Task được chờ            |
| `created_by`         | FK → `users.id`        | không |                          |
| `created_at`         | timestamp              |       |                          |

| Index                 | Cột                             | Loại   |
| --------------------- | ------------------------------- | ------ |
| `prj_dep_pair_uq`     | `task_id`, `depends_on_task_id` | unique |
| `prj_dep_project_idx` | `project_id`                    | index  |
| `prj_dep_on_idx`      | `depends_on_task_id`            | index  |

Quy tắc ở service: không tự phụ thuộc; hai task cùng dự án; không vòng — gom cạnh của dự án + cạnh mới, gọi `App\Training\DependencyGraph::inspect()`, có vòng thì chặn lưu; khóa dòng dự án trước khi kiểm tra để hai người thêm cùng lúc không lọt vòng.

#### Trạng thái `status` — [chờ xác nhận – MF-03]

Theo mục 4 `REQUIREMENTS.md`: `todo` (Chờ làm) → `in_progress` (Đang làm) → `review` (Chờ kiểm tra) → `done` (Hoàn tất); `blocked` (Bị chặn, không tính là xong — AC-03). MF-02 tạo task với `todo`; đổi `status` sau đó thuộc MF-03, tăng `version` và ghi lịch sử.

### Liên quan luồng khác

| Luồng | MF-02 giả định                                                                                                                                              | Cần xác nhận                                                                                                                                |
| ----- | ----------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------- |
| MF-01 | `prj_projects.id` bigint; `prj_project_members(project_id, user_id, role)`; có hàm kiểm tra quyền và hàm audit dùng chung; `prj_projects.status` dạng chuỗi | Kiểu ID, vai trò, tên hàm quyền/audit; giá trị trạng thái dự án "còn hoạt động"; cách đánh dấu task chia sẻ cho cộng tác viên ngoài         |
| MF-03 | `status`, `version` nằm ở `prj_tasks`; MF-03 đổi `status`; bảng lịch sử của MF-03 trỏ `prj_tasks.id`                                                        | Ranh giới này; lịch sử đổi hạn/ước lượng/người nhận lưu ở bảng MF-03 hay bảng riêng của MF-02                                               |
| MF-04 | Sở hữu bảng mốc, `id` bigint; dùng `is_required` khi nghiệm thu (RQ-CORE-04)                                                                                | Tên bảng, kiểu ID; MF-01 bước 3 "khai báo mốc chính" có dùng chung bảng này không; việc bắt buộc đánh dấu ở task hay theo checklist của mốc |
| MF-05 | Việc còn mở = `plan_state = published` và `status ≠ done`, có `is_required`                                                                                 | Cần thêm trường nào                                                                                                                         |
| MF-07 | Cần lịch task, phụ thuộc và lịch sử đổi hạn/ước lượng                                                                                                       | Thời điểm chốt dữ liệu (cutoff), trường cần lấy                                                                                             |

### Sơ đồ

```mermaid
erDiagram
    users ||--o{ prj_tasks : "assignee_id / created_by"
    prj_projects ||--o{ prj_tasks : "project_id (MF-01)"
    prj_tasks ||--o{ prj_tasks : "parent_id"
    prj_tasks ||--o{ prj_task_dependencies : "task_id"
    prj_tasks ||--o{ prj_task_dependencies : "depends_on_task_id"
    prj_milestones |o--o{ prj_tasks : "milestone_id (MF-04, nối sau)"
    prj_tasks ||--o{ prj_task_history : "MF-03, tên tạm"
```

`prj_projects`, `prj_milestones`, `prj_task_history` là tên tạm cho bảng của MF-01, MF-04, MF-03.

## PRJ-MF-03 — Theo dõi thực hiện và xử lý việc bị chặn

> Trạng thái: **đề xuất tuần 1, chưa chốt**, chưa có code. **[chờ xác nhận – MF-0x]** là chỗ cần luồng khác đồng ý; **chưa xác nhận** là quy tắc chưa có nguồn, chờ Leader/chủ nghiệp vụ chốt.

- **Mã thay đổi / người phụ trách:** PRJ-MF-03 / Phạm Công Kiên.
- **FR, MF, AC liên quan:** PRJ-FR-03, PRJ-MF-03, PRJ-AC-03, PRJ-RQ-CORE-03.
- **Phạm vi tuần 1:** đề xuất bảng `prj_task_updates` (cập nhật tiến độ), `prj_task_blockers` (vướng mắc), và `prj_task_plan_versions` (lịch sử kế hoạch, dùng chung với MF-02). Migration, model, route, giao diện làm từ tuần 2.
- **Phần mềm tham khảo:** Odoo 18, [Task dependencies](https://www.odoo.com/documentation/18.0/applications/services/project/tasks/task_dependencies.html) (nguồn `REQUIREMENTS.md` mục 11 gán cho MF-03).
  - Nguồn có nêu: task phụ thuộc ở trạng thái chờ và không chuyển sang "In Progress" được cho tới khi các task đứng trước là Approved, Cancelled hoặc Done.
  - Nguồn **không** nêu: vướng mắc nhập tay, lịch sử cập nhật, ghi giờ. Các phần này lấy căn cứ từ `REQUIREMENTS.md`.
- **Căn cứ trong `REQUIREMENTS.md`:**
  - Cập nhật trạng thái cùng minh chứng, ghi giờ hoặc liên kết Timesheets, đánh dấu vướng mắc và người xử lý: MF-03 bước 2–4.
  - Hai người sửa cùng version thì người sau nhận conflict; gỡ vướng mắc không tự hoàn thành task; giữ lịch sử: PRJ-RQ-CORE-03.
  - Task bị chặn không tính là đã xong: PRJ-AC-03.
  - Không đủ điều kiện chuyển bước thì hiển thị việc còn thiếu: MF-03 nhánh ngoại lệ.
  - Điều chỉnh phải giữ lý do và liên kết bản gốc: mục 4.

### Bảng đề xuất (MF-03)

Theo quy ước nhóm: tiền tố `prj_`, ID bigint, thời lượng là số nguyên phút, khóa ngoại `restrict` (không xóa dây chuyền lịch sử), không dùng ENUM.

`status` và `version` hiện tại của task vẫn nằm ở `prj_tasks` (MF-02), MF-03 không tạo bản sao.

#### `prj_task_updates`

Mỗi lần cập nhật là một dòng. **Chỉ thêm, không sửa, không xóa.**

| Cột | Kiểu | Null | Ghi chú |
|---|---|---|---|
| `id` | `id()` | | |
| `project_id` | FK → `prj_projects.id` | không | Server lấy từ task, không nhận từ client |
| `task_id` | FK → `prj_tasks.id` | không | |
| `task_version` | unsignedInteger | không | `version` của task **sau** lần cập nhật này |
| `from_status` | string(24) | không | |
| `to_status` | string(24) | không | Bằng `from_status` nếu chỉ ghi chú hoặc ghi giờ |
| `note` | text | có | Bắt buộc khi trả lại, mở lại task hoặc đính chính |
| `evidence_ref` | string(500) | có | Liên kết hoặc mã tài liệu minh chứng |
| `evidence_version` | string(32) | có | Phiên bản minh chứng |
| `minutes_spent` | unsignedInteger | có | Phút làm việc **tự khai**, chưa duyệt |
| `worked_on` | date | có | Ngày làm; bắt buộc khi có `minutes_spent` |
| `timesheet_ref` | string(64) | có | Mã dòng giờ bên Timesheets; để trống khi chưa tích hợp |
| `blocker_id` | FK → `prj_task_blockers.id` | có | Vướng mắc gây ra lần chuyển trạng thái này |
| `corrects_update_id` | FK → `prj_task_updates.id` | có | Dòng bị đính chính số giờ |
| `actor_id` | FK → `users.id` | không | Server lấy từ người đăng nhập |
| `idempotency_key` | uuid | không | Chống gửi trùng |
| `request_hash` | string(64) | không | Cùng key nhưng khác nội dung → 409 |
| `created_at` | timestamp | không | Giờ server; không có `updated_at` |

| Index | Cột | Loại |
|---|---|---|
| `prj_tup_version_uq` | `task_id`, `task_version` | unique |
| `prj_tup_idem_uq` | `project_id`, `idempotency_key` | unique |
| `prj_tup_task_time_idx` | `task_id`, `created_at` | index |
| `prj_tup_project_time_idx` | `project_id`, `created_at` | index |
| `prj_tup_corrects_idx` | `corrects_update_id` | index |

- `prj_tup_version_uq` là lớp chặn cuối ở database: hai request không thể cùng ghi một version.
- Nhập sai giờ thì thêm dòng mới có `corrects_update_id`, số giờ mới thay số cũ. Tổng giờ = tổng `minutes_spent` của các dòng chưa bị đính chính. Một dòng chỉ bị đính chính một lần, sai tiếp thì đính chính dòng mới nhất. Quy tắc này kiểm tra trong service khi đang khóa task; không dùng unique vì SQL Server chỉ cho một giá trị NULL trong unique index.

#### `prj_task_blockers`

Mỗi vướng mắc là một dòng. Một task có thể có nhiều vướng mắc cùng mở.

| Cột | Kiểu | Null | Ghi chú |
|---|---|---|---|
| `id` | `id()` | | |
| `project_id` | FK → `prj_projects.id` | không | Server lấy từ task |
| `task_id` | FK → `prj_tasks.id` | không | |
| `reason` | text | không | Nguyên nhân, luôn hiển thị cùng task |
| `owner_id` | FK → `users.id` | không | Người cần xử lý, phải là thành viên nội bộ active |
| `status` | string(16) | không | `open` / `resolved`, mặc định `open` |
| `raised_by` | FK → `users.id` | không | |
| `raised_at` | timestamp | không | |
| `resolved_by` | FK → `users.id` | có | |
| `resolved_at` | timestamp | có | |
| `resolution_note` | text | có | Cách xử lý; bắt buộc khi `resolved` |
| `version` | unsignedInteger | không | Mặc định 1, mỗi lần sửa +1 |
| `idempotency_key` | uuid | không | Chống gửi trùng khi tạo |
| `request_hash` | string(64) | không | Cùng key nhưng khác nội dung → 409 |
| `created_at`, `updated_at` | timestamps | | |

| Index | Cột | Loại |
|---|---|---|
| `prj_blk_idem_uq` | `project_id`, `idempotency_key` | unique |
| `prj_blk_task_idx` | `task_id`, `status` | index |
| `prj_blk_owner_idx` | `owner_id`, `status` | index |
| `prj_blk_project_idx` | `project_id`, `status` | index |

Không mở lại vướng mắc đã `resolved`; gặp lại thì tạo dòng mới. Task đang chờ task khác xong **không** tạo vướng mắc, nguyên nhân đọc từ `prj_task_dependencies`.

#### `prj_task_plan_versions` — [chờ xác nhận – MF-02]

Trả lời câu hỏi của MF-02 về nơi lưu lịch sử đổi hạn/ước lượng/người nhận: **đề xuất bảng riêng, MF-02 ghi, MF-05 và MF-07 đọc**. Bảng này cần vì `prj_tasks.due_on` có thể bị sửa. Không giữ hạn gốc thì không biết task có trễ so với kế hoạch ban đầu hay không.

| Cột | Kiểu | Null | Ghi chú |
|---|---|---|---|
| `id` | `id()` | | |
| `task_id` | FK → `prj_tasks.id` | không | |
| `plan_no` | unsignedInteger | không | 1 = kế hoạch gốc lúc `published`; mỗi lần đổi +1 |
| `task_version` | unsignedInteger | không | `version` của task sau khi đổi |
| `start_on`, `due_on` | date | có | |
| `estimate_minutes` | unsignedInteger | có | |
| `assignee_id` | FK → `users.id` | có | |
| `reason` | text | có | Bắt buộc từ `plan_no` = 2 |
| `changed_by` | FK → `users.id` | không | |
| `created_at` | timestamp | không | |

Unique `prj_tpv_no_uq` (`task_id`, `plan_no`); index `prj_tpv_time_idx` (`task_id`, `created_at`).

### Trạng thái công việc (MF-03)

Xác nhận với MF-02: dùng `todo`, `in_progress`, `review`, `done`, `blocked`, lưu ở `prj_tasks.status`. Chỉ task `published` mới được cập nhật tiến độ.

| Từ | Sang | Điều kiện |
|---|---|---|
| `todo` | `in_progress` | Các task đứng trước đã `done` (theo Odoo) |
| `in_progress` | `review` | Có minh chứng |
| `review` | `done` | Còn minh chứng, không còn vướng mắc mở, task đứng trước và task con đã `done` |
| `review` | `in_progress` | Trả lại, bắt buộc lý do |
| `done` | `in_progress` | Mở lại, bắt buộc lý do |
| `todo`, `in_progress`, `review` | `blocked` | Chỉ qua thao tác báo vướng mắc |
| `blocked` | Trạng thái trước khi bị chặn | Chỉ khi vướng mắc **cuối cùng** được gỡ; không bao giờ tự sang `done` |

Các đường khác bị từ chối và trả về **toàn bộ** điều kiện còn thiếu. Trạng thái trước khi bị chặn đọc từ dòng `prj_task_updates` gần nhất chuyển sang `blocked`.

```mermaid
stateDiagram-v2
    [*] --> todo
    todo --> in_progress
    in_progress --> review: có minh chứng
    review --> done: đủ điều kiện
    review --> in_progress: trả lại, có lý do
    done --> in_progress: mở lại, có lý do
    todo --> blocked: báo vướng mắc
    in_progress --> blocked: báo vướng mắc
    review --> blocked: báo vướng mắc
    blocked --> todo: gỡ hết, trước đó là todo
    blocked --> in_progress: gỡ hết, trước đó là in_progress
    blocked --> review: gỡ hết, trước đó là review
```

### Quy tắc ghi dữ liệu (MF-03)

1. Mọi thao tác chạy trong một transaction, khóa theo thứ tự **dự án → task → vướng mắc** (thứ tự khóa của MF-01).
2. Sau khi khóa: kiểm tra quyền, dự án đang `active`, rồi gửi trùng (`idempotency_key`), rồi `expected_version`. Lệch version → 409, yêu cầu tải bản mới.
3. Mỗi thao tác thành công (kể cả chỉ ghi giờ, báo hoặc gỡ vướng mắc) thêm một dòng `prj_task_updates` và tăng `prj_tasks.version` lên 1.
4. Gửi lại cùng key và cùng nội dung thì trả kết quả cũ, không ghi thêm.
5. Ghi audit qua `ProjectAudit::record()` của MF-01 trong cùng transaction. Audit dùng để truy vết, không thay lịch sử tiến độ.

Quyền đề xuất **[chờ xác nhận – MF-01]**:

| Thao tác | Chủ trì | Người nhận task | Người xử lý vướng mắc | Thành viên khác | External |
|---|---|---|---|---|---|
| Xem lịch sử, vướng mắc | Có | Có | Có | Có | Chỉ task được chia sẻ |
| Cập nhật trạng thái, ghi giờ, báo vướng mắc | Có | Có | Không | Không | Không |
| `review` → `done`, trả lại, mở lại | Có | Không | Không | Không | Không |
| Gỡ vướng mắc | Có | Không | Có | Không | Không |

### Liên quan luồng khác (MF-03)

| Luồng | MF-03 cung cấp | MF-03 cần |
|---|---|---|
| MF-01 | | Bổ sung quyền cấp task vào `ProjectAccess` theo bảng trên; hàm kiểm tra dự án còn ghi được |
| MF-02 | Xác nhận `status`, `version` ở `prj_tasks`; MF-03 là nơi duy nhất đổi `status` sau khi tạo | Đồng ý `prj_task_plan_versions`; hàm lấy các task đứng trước chưa xong; cách hủy task |
| MF-04 | `status = done` để kiểm tra việc bắt buộc; `done` **không** có nghĩa là mốc đã nghiệm thu | Có cho mở lại task `done` khi mốc đã `submitted`/`accepted` không (đề xuất: không). `evidence_ref` là minh chứng của task, tách với `prj_evidences` của mốc |
| MF-05 | Vướng mắc còn mở: `prj_task_blockers` có `status = open`. Lúc hoàn tất: `created_at` của dòng mới nhất có `from_status` khác `done` và `to_status = done`, chỉ khi task đang `done` | Khi đóng dự án phải khóa dòng dự án để không có cập nhật chen vào |
| Timesheets | `minutes_spent` là số tự khai | Giờ **đã duyệt** thuộc Timesheets. Chưa tích hợp thì ghi `pending`, MF-05 không được coi giờ tự khai là giờ đã duyệt |

### Dữ liệu cho MF-07

MF-07 dự đoán trễ tại một thời điểm chốt (cutoff), nên chỉ được thấy dữ liệu có trước thời điểm đó:

- Tiến độ, giờ: dòng `prj_task_updates` có `created_at` ≤ cutoff. Không lọc theo `worked_on` vì giờ có thể nhập bù sau. Đính chính sau cutoff không được áp vào.
- Vướng mắc đang mở lúc đó: `raised_at` ≤ cutoff và (`resolved_at` trống hoặc > cutoff).
- Kế hoạch lúc đó: dòng `prj_task_plan_versions` mới nhất có `created_at` ≤ cutoff.
- Nhãn trễ (đề xuất): hoàn tất sau `due_on` của `plan_no` = 1. Task chưa đủ thời gian quan sát là **chưa biết**, không gán "không trễ".

Dữ liệu của hệ thống chưa đủ mức sàn 2.000 đối tượng, cần chốt nguồn ở G0.

### Cần chốt (chưa xác nhận)

| # | Câu hỏi | Đề xuất |
|---|---|---|
| 1 | Cách tính tiến độ tổng (`REQUIREMENTS.md` mục 9) | Tổng `estimate_minutes` của task lá `done` / tổng của mọi task lá `published`. Task `blocked`, `review` tính 0. Có task thiếu ước lượng thì báo thiếu, không tự đoán |
| 2 | Ai xác nhận `review` → `done` | Chủ trì |
| 3 | Minh chứng có bắt buộc với mọi task không | Có |
| 4 | Gỡ hết vướng mắc thì về đâu | Trạng thái trước khi bị chặn |
| 5 | Người nhận hoặc người xử lý rời dự án | Giữ lịch sử, chủ trì phải chuyển người khác |
| 6 | Giới hạn số phút mỗi ngày | Theo quy định của Timesheets, MF-03 không tự đặt |

### Kiểm tra dự kiến (tuần 3)

| Tình huống | Kết quả mong đợi | Mã |
|---|---|---|
| Hai người cập nhật cùng `version` | Một thành công, một nhận 409 | RQ-CORE-03 |
| Gỡ vướng mắc cuối cùng | Task về trạng thái cũ, không phải `done` | RQ-CORE-03 |
| Còn một vướng mắc khác đang mở | Task vẫn `blocked` | AC-03 |
| Tính tiến độ khi có task `blocked` | Không tính là đã xong | AC-03 |
| Chuyển `done` khi thiếu minh chứng và task con chưa xong | Từ chối, liệt kê cả hai điều kiện | MF-03 |
| Gửi trùng cùng `idempotency_key` | Không tăng giờ, không thêm dòng | Mục 8 |
| Đính chính giờ | Tổng giờ dùng số mới, dòng cũ còn nguyên | Mục 4 |
| Người ngoài dự án mở thẳng URL | 403 hoặc 404 | AC-01 |
| Cập nhật khi dự án đã đóng | Từ chối | AC-05 |

- **Migration (tuần 2):** Schema Builder, nạp qua provider của MF-01. Thứ tự tạo: `prj_projects` → `prj_tasks` → `prj_task_blockers` → `prj_task_updates`. Khi rollback thì xóa ngược lại; chỉ rollback ở máy phát triển.
- **Queue, config/env mới:** không.
- **Triển khai, smoke test, khôi phục:** chưa có code nên chưa áp dụng; bỏ đề xuất thì xóa file này.
- **Người review / PR:** Leader.

### Sơ đồ (MF-03)

```mermaid
erDiagram
    prj_projects ||--o{ prj_task_updates : "project_id"
    prj_projects ||--o{ prj_task_blockers : "project_id"
    prj_tasks ||--o{ prj_task_updates : "task_id"
    prj_tasks ||--o{ prj_task_blockers : "task_id"
    prj_tasks ||--o{ prj_task_plan_versions : "task_id"
    prj_task_blockers |o--o{ prj_task_updates : "blocker_id"
    prj_task_updates |o--o{ prj_task_updates : "corrects_update_id"
    users ||--o{ prj_task_updates : "actor_id"
    users ||--o{ prj_task_blockers : "owner_id / raised_by / resolved_by"
    users ||--o{ prj_task_plan_versions : "assignee_id / changed_by"
```

## PRJ-MF-04 — Nghiệm thu mốc bàn giao

> Đề xuất tuần 1; đã có giao diện mẫu dùng dữ liệu giả, chưa có chức năng.

- **Phụ trách:** Phạm Hoàng Thông. **Mã:** PRJ-FR-04, PRJ-MF-04, PRJ-AC-04, PRJ-RQ-CORE-04.
- **Tham khảo:** [Odoo 18, Task stages and statuses](https://www.odoo.com/documentation/18.0/applications/services/project/tasks/task_stages_statuses.html)
- **Luồng:** nộp minh chứng → đề nghị nghiệm thu → chấp nhận hoặc trả lại kèm lý do.
- **Trạng thái mốc:** `planned` → `submitted` → `accepted` / `returned`.

| Bảng | Lưu gì |
|---|---|
| `prj_milestones` | mốc: dự án, tên, hạn, người duyệt, trạng thái, version |
| `prj_deliverables` | sản phẩm bàn giao của mốc |
| `prj_acceptance_criteria` | tiêu chí của mốc |
| `prj_evidences` | file minh chứng, số phiên bản, người nộp |
| `prj_acceptances` | kết quả, lý do, người duyệt, thời điểm |
| `prj_acceptance_items` | từng tiêu chí đạt hay không, theo bản minh chứng nào |

**Quy tắc**

- Thiếu minh chứng hoặc việc bắt buộc chưa `done` thì không được gửi duyệt.
- Mốc được chấp nhận thì đủ điều kiện thu phí.
- Người nộp không được tự duyệt. Trả lại phải có lý do.
- Nộp lại là tạo phiên bản mới, không ghi đè.
- Kiểm tra quyền và ghi nhật ký theo MF-01; hai người sửa cùng lúc thì báo 409; gửi trùng không tạo thêm.

**Liên quan:** dùng dự án, quyền, audit, layout của MF-01 và công việc của MF-02, MF-03. MF-01, MF-05 dùng bảng mốc.

**Phạm vi và kỹ thuật**

- **Đợt này:** nộp minh chứng, duyệt, trả lại, xem lịch sử. **Chưa làm:** xuất hóa đơn, khách ngoài tự nghiệm thu.
- **Đường dẫn dự kiến:** dưới `/modules/project/milestones` (xem, nộp, chấp nhận, trả lại), chi tiết bổ sung tuần 2.
- **Migration:** tạo bảng mới, viết từ tuần 2; không có dữ liệu cũ cần chuyển.
- **Queue, biến môi trường:** chưa cần.
- **Triển khai, khôi phục:** bổ sung khi có code.
- **Review:** Leader; PR của nhánh `PRJ-MF-04-de-xuat-bang`.

**Chờ chốt:** quyền nộp/duyệt trong `ProjectAccess`; ai tạo bảng tài liệu nền; loại file và dung lượng.

**Kiểm tra:** đã mở thử trang mẫu; chức năng chưa có nên chưa kiểm tra.

## PRJ-MF-05 — Đóng dự án và tổng hợp kết quả

> Trạng thái: **đề xuất tuần 1, chưa chốt**. Chỗ ghi **[chờ xác nhận – MF-0x]** là phần của luồng khác, được đề xuất tạm để mục MF-05 hoàn chỉnh; người phụ trách luồng đó sửa lại cho khớp. Chỗ ghi **chưa xác nhận** là quyết định chưa có nguồn, chờ chốt.

- **Mã thay đổi / người phụ trách:** PRJ-MF-05 / Phạm Huỳnh Bảo Như.
- **FR, MF, AC liên quan:** PRJ-FR-05, PRJ-MF-05, PRJ-AC-05, PRJ-RQ-CORE-05.
- **Phần mềm tham khảo:**
  - Odoo 18 — [Project profitability](https://www.odoo.com/documentation/18.0/applications/services/project/project_management/project_profitability.html): đối chiếu giờ công, chi phí, hóa đơn của dự án. `REQUIREMENTS.md` gán nguồn này cho PRJ-MF-05.
- **Phần giữ nguyên từ nguồn / requirements:**
  - Luồng 5 bước: rà việc và mốc còn mở → đối chiếu giờ công, chi phí, hóa đơn → ghi phần chuyển giao hoặc ngoại lệ được duyệt → chốt báo cáo kết quả → đóng dự án và chuyển dữ liệu sang lưu trữ — MF-05.
  - Còn việc bắt buộc: chặn đóng hoặc chuyển giao có duyệt — MF-05 nhánh ngoại lệ.
  - Cần mở lại: lưu lý do và người thực hiện — MF-05 nhánh ngoại lệ.
  - Sau đóng, lịch sử vẫn xem được, không phát sinh giờ mới trái quyền — PRJ-AC-05.
  - Đóng không xóa giờ công, chi phí, hóa đơn; báo cáo truy về nguồn; dự án đóng vẫn drill-down được; phát sinh mới bị chặn hoặc mở lại có lý do — PRJ-RQ-CORE-05.
  - Dự án kết thúc có kết quả và phần tồn được công khai — PRJ-FR-05, hậu điều kiện MF-05.
  - Hoàn tất dự án không xóa giờ công, tài liệu và chi phí đã phát sinh — `REQUIREMENTS.md` mục 5 quy tắc 3.
  - Trạng thái dự án Nháp → Đang thực hiện → Tạm dừng → Hoàn tất/Hủy; chuyển trạng thái đã xác nhận kiểm tra phiên bản hồ sơ; nhánh hủy/điều chỉnh giữ lý do và liên kết bản gốc — `REQUIREMENTS.md` mục 4.
  - Việc bắt buộc (`is_required`) làm căn cứ "còn việc bắt buộc" — PRJ-RQ-CORE-04, đã có ở `prj_tasks` của MF-02.
  - Lưu người thao tác, thời điểm, trạng thái trước/sau và lý do cho hành động nhạy cảm — `REQUIREMENTS.md` mục 8 "Truy vết".
  - Trao đổi liên phân hệ có mã hồ sơ nguồn, mã yêu cầu/sự kiện, phiên bản; bên nhận chống xử lý trùng; kết quả chưa xác nhận từ hệ thống ngoài không tự xem là thành công; phân hệ phụ thuộc tắt hoặc lỗi thì hiển thị lý do và giữ hồ sơ ở trạng thái đối soát được — `REQUIREMENTS.md` mục 7.
  - Tạo báo cáo vượt thời gian phản hồi thông thường chạy nền, theo dõi được chờ/đang chạy/hoàn tất/thất bại — `REQUIREMENTS.md` mục 8 "Tác vụ dài".
  - Kiểm tra phân quyền khi xuất báo cáo; đối chiếu tiến độ tổng với công việc và mốc đã chấp nhận — `REQUIREMENTS.md` mục 8 "Kiểm tra riêng của phân hệ".
  - Tiền tố tên bảng `prj_` — `CUSTOMIZATION_GUIDE.md` §7 mục 5.
- **Cần chủ nghiệp vụ xác nhận (chưa có nguồn):**
  - Ai được đóng dự án và ai được duyệt chuyển giao/ngoại lệ (đề xuất: Quản lý dự án đóng; người duyệt ngoại lệ là người có quyền cao hơn Quản lý dự án, cần chốt).
  - Đóng được từ trạng thái nào: chỉ "Đang thực hiện" hay cả "Tạm dừng" (đề xuất: chỉ "Đang thực hiện").
  - Task **không bắt buộc** còn mở có chặn đóng không (đề xuất: không chặn, ghi vào phần tồn).
  - Mở lại: chuyển về trạng thái nào, ai được mở, có giới hạn số lần hoặc thời hạn không. Mục 4 không liệt kê đường chuyển Hoàn tất → Đang thực hiện nên cần chốt (đề xuất: về "Đang thực hiện", Quản lý dự án mở, bắt buộc lý do).
  - Dự án "Hủy" có đi qua luồng MF-05 không, hay chỉ "Hoàn tất" (đề xuất: MF-05 chỉ xử lý Hoàn tất).
  - "Phần tồn được công khai" cho ai xem: thành viên, người nghiệm thu, cộng tác viên ngoài (đề xuất: thành viên và người nghiệm thu; cộng tác viên ngoài chỉ thấy phần được chia sẻ — PRJ-RQ-CORE-01).
  - Quy tắc tính tiến độ tổng (`REQUIREMENTS.md` mục 9 yêu cầu chốt), vì báo cáo kết quả hiển thị con số này.
  - Đơn vị tiền tệ, làm tròn, và phân hệ nguồn của "chi phí" (requirements chỉ nêu "chi phí", chưa nói rõ phân hệ).
  - Quy tắc lưu trữ: giữ bao lâu, ai được truy cập sau khi lưu trữ.
- **Phạm vi đợt này (tuần 1):** chỉ liệt kê điều kiện đóng/mở lại, dữ liệu cần từ các luồng, chốt truy vấn việc còn mở với MF-02, và đề xuất bảng `prj_project_closures`, `prj_closure_items`, `prj_closure_lines`. Chưa có migration, model, route, giao diện (tuần 2–3).
- **Route, method, request/response:** chưa thiết kế (tuần 2). Dự kiến có: kiểm tra điều kiện đóng (chỉ đọc, trả danh sách việc chặn), đóng dự án, mở lại, xem và xuất báo cáo kết quả.
- **Vai trò, permission:** `access Project` cấp module; cấp bản ghi dùng hàm kiểm tra quyền dùng chung của MF-01 **[chờ xác nhận – MF-01]**. Chỉ Quản lý dự án đóng và mở lại; xem báo cáo theo quyền thành viên; xuất báo cáo kiểm tra quyền lại ở máy chủ và lọc dữ liệu theo quyền người xuất (không tin quyền lưu sẵn trong snapshot). Cộng tác viên ngoài không thấy dữ liệu ngoài phần được chia sẻ.
- **Bảng dữ liệu:** xem mục [Bảng đề xuất (MF-05)](#bảng-đề-xuất-mf-05). Dữ liệu gốc của ba bảng này thuộc MF-05; MF-05 chỉ **đọc** dữ liệu của MF-01, 02, 03, 04 và các phân hệ ngoài, không sửa.
- **Migration:** chưa viết. Khi viết: Schema Builder, không ENUM / SQL riêng của từng DB, tên index ngắn tiền tố `prj_`, chạy được MySQL / PostgreSQL / SQL Server; migration nạp qua provider của MF-01.
- **Service, idempotency:**
  - `close(project_id, expected_version, idempotency_key)` chạy trong một transaction: khóa dòng dự án (`lockForUpdate`), **kiểm tra lại** việc còn mở và các điều kiện sau khi đã khóa (tránh task mới chen vào giữa lúc kiểm tra và lúc đóng), kiểm tra `version` dự án (lệch → 409), tạo bản ghi đóng, đổi trạng thái dự án qua hàm của MF-01.
  - Gửi trùng `idempotency_key` trả lại đúng kết quả lần đầu, không tạo thêm bản ghi đóng.
  - Tạo báo cáo chạy nền; chỉ dispatch job sau khi transaction commit (`->afterCommit()`, theo mẫu `CUSTOMIZATION_GUIDE.md`); job chạy lại không tạo trùng dòng báo cáo.
  - Mỗi thao tác đóng, mở lại, duyệt chuyển giao ghi audit qua hàm audit dùng chung của MF-01 **[chờ xác nhận – MF-01]**: người thao tác, thời điểm, giá trị trước/sau, lý do; không ghi nguyên payload.
  - Các luồng ghi vào dự án (MF-02 tạo task, ghi giờ ở Timesheets) phải kiểm tra trạng thái dự án và dùng cùng khóa dòng dự án, nếu không thì đóng và ghi mới có thể chạy song song **[chờ xác nhận – MF-02, Timesheets]**.
- **Config/env mới:** không.
- **Phụ thuộc / hợp đồng tích hợp:** xem mục [Điều kiện đóng và mở lại](#điều-kiện-đóng-và-mở-lại), [Dữ liệu cần từ các luồng](#dữ-liệu-cần-từ-các-luồng) và [Liên quan luồng khác](#liên-quan-luồng-khác-mf-05).
- **Kiểm tra ánh xạ AC (dự kiến tuần 3):**
  - Còn task bắt buộc mở, không có chuyển giao được duyệt → đóng bị chặn và trả danh sách việc cùng nguyên nhân.
  - Có chuyển giao được duyệt → đóng được, phần tồn hiện trong báo cáo.
  - Sau đóng, ghi giờ mới bị từ chối; lịch sử, giờ công, chi phí, hóa đơn không bị xóa.
  - Từ báo cáo kết quả mở được từng dòng giờ, chi phí, hóa đơn nguồn (drill-down).
  - Hai người đóng cùng lúc → chỉ một thành công, người kia nhận 409.
  - Gửi trùng `idempotency_key` không tạo thêm bản ghi đóng.
  - Mở lại thiếu lý do bị từ chối; có lý do thì ghi người, thời điểm và giữ nguyên bản ghi đóng cũ.
  - Hệ thống ngoài tắt hoặc lỗi → hồ sơ ở trạng thái đối soát, hiện lý do, không tự coi là thành công.
  - Xuất báo cáo bởi người không có quyền bị từ chối, kể cả khi mở thẳng URL.
- **Triển khai, smoke test, khôi phục:** chưa có.
- **AI:** MF-05 không có chức năng AI riêng. Dữ liệu kết quả khi đóng dự án có thể là nguồn nhãn cho MF-07; xem mục [Phối hợp với nhóm MF-07](#phối-hợp-với-nhóm-mf-07).
- **Người review / Leader tích hợp / PR:** Leader. Nơi push nhánh và mở PR theo hướng dẫn của Leader.

### Điều kiện đóng và mở lại

#### Điều kiện đóng dự án

| # | Điều kiện | Kết quả nếu không đạt | Nguồn dữ liệu | Căn cứ |
|---|---|---|---|---|
| 1 | Dự án ở trạng thái "Đang thực hiện" | Chặn | `prj_projects.status` **[chờ xác nhận – MF-01]** | MF-05 tiền điều kiện; đề xuất, **chưa xác nhận** việc cho đóng từ "Tạm dừng" |
| 2 | Không còn task bắt buộc mở (`plan_state = published`, `is_required = true`, `status ≠ done`), trừ task nằm trong chuyển giao được duyệt | Chặn | `prj_tasks` (MF-02) | MF-05 ngoại lệ "còn việc bắt buộc"; PRJ-RQ-CORE-04 |
| 3 | Task bị chặn (`blocked`) tính là còn mở; liệt kê kèm nguyên nhân vướng mắc | Chặn nếu bắt buộc, ghi phần tồn nếu không | `prj_tasks` + bảng vướng mắc (MF-03) | `REQUIREMENTS.md` mục 5 quy tắc 2; PRJ-AC-03 |
| 4 | Task không bắt buộc còn mở | Không chặn; ghi vào phần tồn | `prj_tasks` | **Chưa xác nhận** |
| 5 | Mọi mốc ở trạng thái "Chấp nhận", hoặc nằm trong ngoại lệ được duyệt; không còn mốc "Đề nghị nghiệm thu" chưa có kết quả | Chặn | bảng mốc (MF-04) **[chờ xác nhận – MF-04]** | MF-05 bước 1; PRJ-RQ-CORE-04 |
| 6 | Giờ công đã đối chiếu: không còn giờ chờ duyệt | Chặn | Timesheets **[chờ xác nhận – Timesheets]** | MF-05 bước 2; `REQUIREMENTS.md` mục 7 "giờ thực tế đã duyệt" |
| 7 | Chi phí và hóa đơn đã đối chiếu; mốc đủ điều kiện thu phí đã chuyển sang Invoicing và được xác nhận | Chặn, hoặc giữ ở trạng thái đối soát nếu hệ thống ngoài chưa xác nhận | Invoicing và nguồn chi phí **[chờ xác nhận]** | MF-05 bước 2; `REQUIREMENTS.md` mục 7 |
| 8 | Mọi phần tồn và ngoại lệ đã có người duyệt và lý do | Chặn | `prj_closure_items` (MF-05) | MF-05 bước 3 |
| 9 | Báo cáo kết quả đã chốt trước khi đổi trạng thái dự án | Chặn | `prj_project_closures` (MF-05) | MF-05 bước 4 |
| 10 | Người đóng có quyền Quản lý dự án; `version` dự án khớp lúc bấm đóng | 403 / 409 | hàm quyền MF-01 | `REQUIREMENTS.md` mục 3 và 4 |

Kiểm tra điều kiện là thao tác chỉ đọc, trả toàn bộ danh sách điều kiện chưa đạt (không dừng ở lỗi đầu tiên) để người dùng biết còn thiếu gì. Khi đóng thật, kiểm tra lại một lần trong transaction.

#### Điều kiện mở lại dự án

| # | Điều kiện | Căn cứ |
|---|---|---|
| 1 | Dự án đang "Hoàn tất" | Đề xuất |
| 2 | Người mở lại có quyền Quản lý dự án; việc có cần duyệt thêm hay không: **chưa xác nhận** | Đề xuất |
| 3 | Bắt buộc nhập lý do; lưu người thực hiện và thời điểm | MF-05 nhánh "Cần mở lại" |
| 4 | Giữ nguyên bản ghi đóng và báo cáo cũ, liên kết tới lần mở lại; lần đóng sau tạo bản ghi mới (`closure_no` + 1) | `REQUIREMENTS.md` mục 4 "liên kết bản gốc" |
| 5 | Trạng thái sau khi mở lại: "Đang thực hiện" | Đề xuất, **chưa xác nhận** |
| 6 | Sau khi mở lại mới cho phát sinh giờ và task mới; hóa đơn đã phát hành không tự bị hủy | PRJ-AC-05; đề xuất |
| 7 | Kiểm tra `version` dự án, gửi trùng yêu cầu không mở lại hai lần | `REQUIREMENTS.md` mục 4 và 8 |

```mermaid
stateDiagram-v2
    [*] --> DangThucHien: MF-01 đưa vào thực hiện
    DangThucHien --> TamDung
    TamDung --> DangThucHien
    DangThucHien --> HoanTat: Đóng (MF-05), đủ điều kiện hoặc có ngoại lệ được duyệt
    HoanTat --> DangThucHien: Mở lại (MF-05), bắt buộc lý do
    HoanTat --> [*]: Lưu trữ, xem lịch sử, không phát sinh giờ mới
```

Đường "Tạm dừng → Hoàn tất" và "Hoàn tất → Đang thực hiện" là đề xuất, chưa có trong `REQUIREMENTS.md` mục 4.

### Dữ liệu cần từ các luồng

| Luồng | Dữ liệu MF-05 cần đọc | Dùng để | Trạng thái |
|---|---|---|---|
| MF-01 | `prj_projects`: `id`, `status`, `version`, người chủ trì; `prj_project_members` (vai trò); hàm kiểm tra quyền; hàm audit; hàm đổi trạng thái dự án | Kiểm tra quyền, đổi trạng thái, ghi vết | **[chờ xác nhận – MF-01]** |
| MF-02 | `prj_tasks`: `id`, `code`, `title`, `parent_id`, `assignee_id`, `due_on`, `is_required`, `plan_state`, `status`, `version`; truy vấn việc còn mở dùng chung | Điều kiện 2, 3, 4; danh sách phần tồn | Đang chốt với MF-02, xem mục dưới |
| MF-03 | Bảng vướng mắc: nguyên nhân, người xử lý, trạng thái; lịch sử đổi `status` (thời điểm hoàn tất từng task); quy tắc tính tiến độ tổng; liên kết giờ công | Điều kiện 3, báo cáo, nhãn cho MF-07 | **[chờ xác nhận – MF-03]** |
| MF-04 | Bảng mốc: `id`, `project_id`, trạng thái, kết quả nghiệm thu, phiên bản tài liệu đã duyệt, danh sách task bắt buộc của mốc, phần đủ điều kiện thu phí | Điều kiện 5, 7; mục "mốc đã chấp nhận" trong báo cáo | **[chờ xác nhận – MF-04]** |
| Timesheets (ngoài) | Giờ thực tế **đã duyệt** theo dự án và task, giờ đang chờ duyệt; mã hồ sơ nguồn và phiên bản; cách Timesheets từ chối ghi giờ khi dự án đã đóng | Điều kiện 6; tổng giờ; PRJ-AC-05 | **[chờ xác nhận – Timesheets]** |
| Chi phí (ngoài) | Chi phí gắn dự án; mã hồ sơ nguồn và phiên bản | Điều kiện 7; tổng chi phí | Phân hệ nguồn **chưa xác nhận** |
| Invoicing (ngoài) | Hóa đơn gắn dự án hoặc mốc, trạng thái, tiền | Điều kiện 7; đối soát | **[chờ xác nhận – Invoicing]** |
| Documents (ngoài) | Tài liệu liên kết dự án (chỉ để liệt kê trong báo cáo và lưu trữ) | Báo cáo, lưu trữ | **[chờ xác nhận – Documents]** |
| Planning (ngoài) | Nhu cầu nguồn lực và lịch đã bàn giao; có cần giải phóng nguồn lực khi đóng không | MF-05 bước 5 | **Chưa xác nhận** |

Với mọi nguồn ngoài, MF-05 lưu **mã hồ sơ nguồn + phiên bản** vào `prj_closure_lines` để báo cáo truy ngược được, và không sao chép dữ liệu nguồn làm bản gốc.

### Truy vấn việc còn mở (chốt với người phụ trách MF-02)

`prj_tasks` của MF-02 đã có cột `plan_state`, `status`, `is_required` và index `prj_task_project_status_idx` (`project_id`, `status`). MF-02 đã giả định: **việc còn mở = `plan_state = published` và `status ≠ done`, có `is_required`**. MF-05 đề nghị chốt như sau:

| Nội dung | Đề xuất của MF-05 | Cần MF-02 xác nhận |
|---|---|---|
| Điều kiện lọc | `project_id = :id AND plan_state = 'published' AND status <> 'done'` | Đúng chưa |
| Task `draft` | Không tính là việc còn mở, nhưng báo riêng số lượng task còn `draft` khi đóng | Có cho đóng khi còn `draft` không; task `draft` xóa được hay phải publish |
| Task `blocked` | Tính là còn mở | Đồng ý |
| Task hủy sau khi chốt kế hoạch | Chưa có trạng thái hủy cho công việc; cần cách đánh dấu để không coi là "còn mở" | Cách hủy task đã chốt (MF-02 đã ghi là điểm chưa xác nhận) |
| Task cha, task con | Tính từng task, không tự suy ra từ cha hoặc con | Task cha có `done` khi con chưa `done` không |
| Task có người nhận đã rời dự án | Vẫn tính là còn mở, hiển thị người nhận cũ | Cách xử lý khi gỡ thành viên (MF-02 ghi là chưa xác nhận) |
| Cột trả về | `id`, `code`, `title`, `parent_id`, `assignee_id`, `due_on`, `status`, `is_required`, `version` | Có cần thêm cột nào |
| Nơi đặt truy vấn | **Một hàm dùng chung do MF-02 sở hữu** (service hoặc scope), để MF-04 (kiểm tra task bắt buộc), MF-05 (đóng) và MF-07 (snapshot) dùng cùng một định nghĩa, tránh lệch số | Đồng ý ai viết, ai gọi |
| Hiệu năng | Dùng index sẵn có; truy vấn có phân trang hoặc giới hạn khi số task lớn | Index đủ chưa |

Việc còn mở **bắt buộc** (`is_required = true`) quyết định chặn đóng; việc còn mở **không bắt buộc** chỉ đi vào phần tồn.

### Bảng đề xuất (MF-05)

Tất cả là đề xuất, tên và kiểu có thể đổi sau khi chốt với MF-01, 03, 04.

#### `prj_project_closures`

Mỗi lần đóng là một dòng; mở lại rồi đóng lần nữa tạo dòng mới.

| Cột | Kiểu | Null | Ghi chú |
|---|---|---|---|
| `id` | `id()` | | |
| `project_id` | FK → `prj_projects.id` | không | **[chờ xác nhận – MF-01]**; `restrict` khi xóa |
| `closure_no` | unsignedInteger | không | Lần đóng thứ mấy, bắt đầu từ 1 |
| `state` | string(16) | không | `closed` / `reopened`, mặc định `closed` |
| `report_state` | string(16) | không | `queued` / `running` / `done` / `failed` (tác vụ nền) |
| `total_minutes` | unsignedBigInteger | có | Tổng giờ đã duyệt, đơn vị phút, khớp đơn vị với `estimate_minutes` của MF-02 |
| `total_expense` | decimal(18,2) | có | Đơn vị tiền tệ **chưa xác nhận** |
| `total_invoiced` | decimal(18,2) | có | |
| `progress_percent` | decimal(5,2) | có | Theo quy tắc tiến độ tổng đã chốt **chưa xác nhận** |
| `outstanding_required` | unsignedInteger | không | Số việc bắt buộc còn mở lúc đóng (chỉ khác 0 khi có chuyển giao được duyệt) |
| `outstanding_optional` | unsignedInteger | không | Số việc không bắt buộc còn mở lúc đóng |
| `summary` | text | có | Nhận xét kết quả dự án |
| `closed_by` | FK → `users.id` | không | |
| `closed_at` | timestamp | không | |
| `reopened_by` | FK → `users.id` | có | |
| `reopened_at` | timestamp | có | |
| `reopen_reason` | text | có | Bắt buộc khi `reopened_at` có giá trị |
| `version` | unsignedInteger | không | Mặc định 1, mỗi lần sửa +1 |
| `idempotency_key` | uuid | không | Chống gửi trùng |
| `created_at`, `updated_at` | timestamps | | |

| Index | Cột | Loại |
|---|---|---|
| `prj_clo_no_uq` | `project_id`, `closure_no` | unique |
| `prj_clo_idem_uq` | `project_id`, `idempotency_key` | unique |
| `prj_clo_project_idx` | `project_id`, `state` | index |

Không xóa và không sửa số liệu của dòng đã `closed` (giữ lịch sử — PRJ-AC-05, PRJ-RQ-CORE-05); chỉ cập nhật cột mở lại và `state`.

#### `prj_closure_items`

Phần tồn và ngoại lệ được công khai trong báo cáo (việc còn mở, mốc chưa nghiệm thu, giờ hoặc chi phí chưa đối chiếu được).

| Cột | Kiểu | Null | Ghi chú |
|---|---|---|---|
| `id` | `id()` | | |
| `closure_id` | FK → `prj_project_closures.id` | không | |
| `item_type` | string(16) | không | `task` / `milestone` / `time` / `expense` / `invoice` |
| `item_id` | bigint | không | Id của hồ sơ nguồn |
| `item_version` | unsignedInteger | có | Phiên bản hồ sơ nguồn lúc đóng |
| `decision` | string(16) | không | `handover` (chuyển giao) / `exception` (ngoại lệ) / `carry_over` (phần tồn không bắt buộc) |
| `handover_to` | FK → `users.id` | có | Người nhận chuyển giao |
| `reason` | text | không | Lý do, bắt buộc |
| `approved_by` | FK → `users.id` | có | Bắt buộc với `handover` và `exception` |
| `approved_at` | timestamp | có | |
| `created_at` | timestamp | | |

| Index | Cột | Loại |
|---|---|---|
| `prj_cit_closure_idx` | `closure_id`, `decision` | index |
| `prj_cit_item_idx` | `item_type`, `item_id` | index |

#### `prj_closure_lines`

Các dòng đối chiếu của báo cáo, để drill-down từ tổng về hồ sơ nguồn (PRJ-RQ-CORE-05).

| Cột | Kiểu | Null | Ghi chú |
|---|---|---|---|
| `id` | `id()` | | |
| `closure_id` | FK → `prj_project_closures.id` | không | |
| `source_type` | string(16) | không | `timesheet` / `expense` / `invoice` / `milestone` / `task` |
| `source_ref` | string(64) | không | Mã hồ sơ nguồn |
| `source_version` | string(32) | có | Phiên bản hồ sơ nguồn |
| `quantity` | decimal(18,2) | có | Số phút hoặc số lượng |
| `amount` | decimal(18,2) | có | Số tiền |
| `reconcile_state` | string(16) | không | `confirmed` / `pending` / `failed`; chưa xác nhận từ hệ thống ngoài thì `pending`, không tính là thành công |
| `created_at` | timestamp | | |

| Index | Cột | Loại |
|---|---|---|
| `prj_cln_closure_idx` | `closure_id`, `source_type` | index |
| `prj_cln_source_uq` | `closure_id`, `source_type`, `source_ref` | unique |

`prj_cln_source_uq` giúp job tạo báo cáo chạy lại không sinh dòng trùng.

### Liên quan luồng khác (MF-05)

| Luồng | MF-05 giả định | Cần xác nhận |
|---|---|---|
| MF-01 | Có hàm kiểm tra quyền, hàm audit, hàm đổi trạng thái dự án (kiểm tra `version`); `prj_projects.id` bigint | Tên hàm; giá trị trạng thái "Hoàn tất"; MF-05 chỉ gọi hàm đổi trạng thái, không tự ghi `prj_projects` |
| MF-02 | Dùng chung một hàm truy vấn việc còn mở; `is_required`, `plan_state`, `status` như đã khai báo; khóa dòng dự án khi tạo task | Các điểm trong bảng truy vấn ở trên |
| MF-03 | Có lịch sử đổi `status` (biết task hoàn tất lúc nào) và bảng vướng mắc; có quy tắc tính tiến độ tổng | Tên bảng, trường; ranh giới tiến độ tổng thuộc MF-03 hay MF-05 |
| MF-04 | Mốc có trạng thái Chấp nhận/Trả lại và kết quả nghiệm thu; `milestone_id` ở `prj_tasks` nối FK được | Tên bảng, kiểu ID; mốc ngoại lệ được ghi thế nào |
| MF-07 | Nhận dữ liệu kết quả từ bản ghi đóng | Xem mục dưới |
| Timesheets, chi phí, Invoicing | Cung cấp dữ liệu đã duyệt kèm mã nguồn và phiên bản; từ chối ghi mới khi dự án đã đóng | Hợp đồng sự kiện, cách báo lỗi khi tắt hoặc timeout |

### Phối hợp với nhóm MF-07

MF-07 (rủi ro trễ tiến độ) cần dữ liệu có kết quả thật. Dự án đã đóng là nơi duy nhất có "kết quả" của từng task, nên MF-05 và MF-07 cần thống nhất bốn việc:

| Việc | Đề xuất để thảo luận | Ai quyết |
|---|---|---|
| **Nguồn dữ liệu** | Dữ liệu của hệ thống này không đủ 2.000 đối tượng nếu chỉ lấy từ dự án đã đóng; cần nguồn thật hoặc công khai khác, ghi rõ nguồn, giấy phép, số lượng, và không commit dữ liệu riêng vào Git | Nhóm MF-07, Leader |
| **Nhãn** | "Trễ" = task hoàn tất sau hạn **của kế hoạch gốc**. `due_on` của MF-02 có thể bị sửa sau khi chốt, nên cần lưu hạn gốc lúc `published` hoặc đọc từ lịch sử đổi hạn. Task chưa xong lúc đóng (chuyển giao) là chưa biết kết quả, **không** gán nhãn "không trễ" | MF-07 với MF-02, MF-03 |
| **Metric** | Theo `AI_REQUIREMENTS_STANDARD.md`: Macro-F1 ≥ 0,75, recall từng lớp ≥ 0,60, ECE ≤ 0,10, hơn baseline mạnh nhất ≥ 5 điểm phần trăm; chia tập theo thời gian và theo dự án | MF-07 |
| **Phần cứng** | Cấu hình máy train và máy chạy; job tạo báo cáo của MF-05 chạy chung queue nên không được tranh tài nguyên với job AI | Nhóm MF-07, Leader |

Việc MF-05 có thể cung cấp cho MF-07: thời điểm hoàn tất từng task (từ lịch sử MF-03), cờ task nằm trong chuyển giao, và snapshot cuối của dự án. Việc ghi thêm trường nào là **chưa xác nhận**, chờ nhóm MF-07 cho biết trường cần lấy.

### Sơ đồ (MF-05)

```mermaid
erDiagram
    prj_projects ||--o{ prj_project_closures : "project_id (MF-01)"
    users ||--o{ prj_project_closures : "closed_by / reopened_by"
    prj_project_closures ||--o{ prj_closure_items : "closure_id"
    prj_project_closures ||--o{ prj_closure_lines : "closure_id"
    prj_tasks ||--o{ prj_closure_items : "item_id khi item_type = task (MF-02)"
    prj_milestones ||--o{ prj_closure_items : "item_id khi item_type = milestone (MF-04)"
```

`prj_projects`, `prj_milestones` là tên tạm cho bảng của MF-01, MF-04. `prj_closure_lines` trỏ tới hồ sơ nguồn bằng mã (`source_ref`), không dùng khóa ngoại, vì dữ liệu nằm ở phân hệ ngoài.

## PRJ-MF-06 — Chuẩn bị dữ liệu tuần 1

- Người phụ trách: Nguyễn Gia Hiếu và Nguyễn Thanh Tuấn.
- Yêu cầu: PRJ-FR-06, PRJ-MF-06, PRJ-AC-06,
  PRJ-AI-01-RQ-01..03.
- Căn cứ: Project REQUIREMENTS.md mục 13.1
  và AI_REQUIREMENTS_STANDARD.md.
- Trạng thái: Khảo sát nguồn dữ liệu, chưa huấn luyện.

### Input và nhãn

Input:

- Brief dự án có quyền sử dụng, được chia câu/đoạn có ID.
- Deliverable, mốc, ràng buộc và thông tin liên quan.
- Giới hạn số task/cấp theo protocol được chốt.

Nhãn:

- Cây WBS do người có năng lực review.
- Mỗi node có nội dung, quan hệ cha–con, phụ thuộc,
  effort ước lượng và tham chiếu yêu cầu nguồn.
- Effort thống nhất đơn vị phút với estimate_minutes của MF-02.
- Không dùng output model chưa review làm ground truth.

Định dạng:

- JSON; tên trường và mapping sang prj_tasks do Hiếu/Tuấn chốt.
- ID node tạm của output không được coi là ID database.
- source_ref phải trỏ được tới câu/đoạn brief trong hồ sơ nguồn.
- Kết quả AI giữ riêng trước khi được xác nhận áp dụng.

### Quy mô và chia tập

- Ít nhất 500 cặp độc lập, 20 biến thể.
- Test ít nhất 100 input và 5 biến thể chưa thấy.
- Group theo brief/schema family để chống leakage.
- Chốt tỷ lệ split trước train, bảo đảm đủ test.
- Dữ liệu tổng hợp chỉ bổ sung train/stress test/fixture;
  không thay test độc lập hợp pháp bằng test tự sinh theo rule.

### Khảo sát nguồn

### Phân công tuần 1

- Hiếu:
  - Phối hợp tìm nguồn và kiểm tra quyền sử dụng.
  - Chốt input/output và yêu cầu giao diện duyệt.
  - Review các mẫu ban đầu cùng Tuấn.
- Tuấn:
  - Chốt mapping WBS sang task/dependency.
  - Đề xuất pipeline dữ liệu, protocol và validator.
- Cả hai:
  - Chốt hướng dẫn nhãn, schema family, split và phần cứng.
  - Báo Lead ngay nếu chưa đủ điều kiện dữ liệu.

### Bàn giao tuần 1

- Danh sách nguồn có trạng thái xác minh.
- Định dạng và hướng dẫn gán nhãn ban đầu.
- Mẫu đã review nếu có, lưu đúng nơi được phép.
- Kế hoạch đạt quy mô dữ liệu và nguồn lực.
- Kết luận khả thi/chưa khả thi ở G0.

Nếu chưa có nguồn phù hợp:
ghi chưa đủ điều kiện, không tuyên bố hoàn thành dữ liệu.

Kết quả thực tế: <Bổ sung sau khi khảo sát>.

## PRJ-MF-07 — Nhận diện rủi ro tiến độ

> Chưa có đề xuất được chốt.

- **Phụ trách:** nhóm MF-07 (Thông, Kiên, Như).
- **Yêu cầu:** xem `REQUIREMENTS.md` mục 13.2.
- **Cần chốt:** dữ liệu đầu vào, đầu ra và giao diện bảng rủi ro.
