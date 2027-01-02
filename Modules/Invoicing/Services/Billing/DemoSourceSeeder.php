<?php

namespace Modules\Invoicing\Services\Billing;

use App\Models\User;
use Illuminate\Database\Seeder;
use Modules\Invoicing\Models\InvoiceSource;
use Spatie\Permission\Models\Permission;

/** CHỈ cho máy phát triển: dữ liệu nguồn giả và quyền tạm cho tài khoản thử. */
class DemoSourceSeeder extends Seeder
{
    public function run(): void
    {
        abort_unless(app()->environment('local'), 403, 'Chỉ chạy ở môi trường local.');

        foreach ([['1', 'Dịch vụ A', '10', '6', '100000.00'], ['2', 'Dịch vụ B', '5', '5', '250000.00']] as [$line, $name, $ordered, $delivered, $price]) {
            InvoiceSource::firstOrCreate(
                ['source_type' => 'sales_order', 'source_code' => 'SO-DEMO-01', 'source_line' => $line],
                ['description' => $name, 'quantity_ordered' => $ordered, 'quantity_delivered' => $delivered,
                    'unit_price' => $price, 'currency' => 'VND', 'partner_name' => 'Khách hàng thử', 'payment_term_days' => 30],
            );
        }

        foreach (['view', 'create', 'cancel', 'approve', 'issue'] as $action) {
            Permission::firstOrCreate(['name' => 'invoicing.'.$action, 'guard_name' => 'web']);
        }
        // Tài khoản 01 lập hóa đơn, tài khoản 02 duyệt và phát hành.
        User::where('email', 'sv.invoicing.01@erp.test')->first()?->givePermissionTo('invoicing.view', 'invoicing.create', 'invoicing.cancel');
        User::where('email', 'sv.invoicing.02@erp.test')->first()?->givePermissionTo('invoicing.view', 'invoicing.approve', 'invoicing.issue');
    }
}
