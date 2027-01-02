kiểm thử migrate trên PostgreSQL

- Ngày chạy: 01/01/2027
- CSDL: PostgreSQL 15 (profile pgsql)
- Lệnh: php artisan migrate --force, php artisan migrate:status
- Kết quả: 4 migration của C (payments, payment_allocations, credit_notes, credit_note_items) đều Ran.
![Kết quả kiểm thử](kiem-thu-migrate-pgsql.png)
