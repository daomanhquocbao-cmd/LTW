@extends('invoicing::layout')
@section('content')
<h1>Hóa đơn {{ $invoice->number?->number ?? "#".$invoice->id }}</h1>
<p>Trạng thái: <strong>{{ $invoice->status->label() }}</strong> · Phiên bản {{ $invoice->version }}
    · Tạo lúc {{ $invoice->created_at->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }} (GMT+7)</p>
@if($invoice->missingFields())
    <div class="error">Còn thiếu: {{ implode(', ', $invoice->missingFields()) }}. Bổ sung bên dưới trước khi gửi duyệt.</div>
@endif
<div class="panel">
<table>
    <tr><th>Mô tả</th><th>Số lượng</th><th>Đơn giá</th><th>Thành tiền ({{ $invoice->currency }})</th></tr>
    @foreach($invoice->items as $item)
    <tr><td>{{ $item->description }}</td><td class="n">{{ $item->quantity }}</td>
        <td class="n">{{ number_format((float) $item->unit_price, 2) }}</td><td class="n">{{ number_format((float) $item->line_total, 2) }}</td></tr>
    @endforeach
</table>
<p>Trước thuế: {{ number_format((float) $invoice->subtotal, 2) }} {{ $invoice->currency }}<br>
   Thuế: {{ number_format((float) $invoice->tax_total, 2) }} {{ $invoice->currency }}<br>
   <strong>Tổng: {{ number_format((float) $invoice->total, 2) }} {{ $invoice->currency }}</strong></p>
</div>
@can('invoicing.create')
@if($invoice->status === \Modules\Invoicing\Models\InvoiceStatus::Draft && (int) $invoice->created_by === (int) auth()->id())
<form class="panel" method="post" action="{{ route('invoicing.invoices.update', $invoice) }}">
    @csrf @method('PUT')
    <input type="hidden" name="version" value="{{ $invoice->version }}">
    <label>Khách hàng</label><input name="partner_name" value="{{ old('partner_name', $invoice->partner_name) }}">
    <label>Mã số thuế</label><input name="partner_tax_code" value="{{ old('partner_tax_code', $invoice->partner_tax_code) }}">
    <label>Hạn trả</label><input type="date" name="due_date" value="{{ old('due_date', $invoice->due_date?->toDateString()) }}">
    <p><button class="primary">Lưu nháp</button></p>
</form>
@endif
@endcan
@canany(['invoicing.create', 'invoicing.cancel'])
@if((int) $invoice->created_by === (int) auth()->id() && in_array($invoice->status->value, ['draft', 'pending_approval'], true))
<div class="panel">
    @if($invoice->status->value === 'draft' && auth()->user()->can('invoicing.create'))
    <form method="post" action="{{ route('invoicing.invoices.submit', $invoice) }}">
        @csrf<input type="hidden" name="version" value="{{ $invoice->version }}">
        <p><button class="primary">Gửi duyệt</button></p>
    </form>
    @endif
    @can('invoicing.cancel')
    <form method="post" action="{{ route('invoicing.invoices.cancel', $invoice) }}">
        @csrf<input type="hidden" name="version" value="{{ $invoice->version }}">
        <label>Lý do hủy</label><input name="reason" required maxlength="500">
        <p><button>Hủy hóa đơn</button></p>
    </form>
    @endcan
</div>
@endif
@endcanany
@if($invoice->approvals->isNotEmpty())
<div class="panel"><h2>Lịch sử</h2>
<table><tr><th>Thời điểm (GMT+7)</th><th>Thao tác</th><th>Lý do</th></tr>
    @foreach($invoice->approvals as $a)
    <tr><td>{{ $a->created_at->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }}</td>
        <td>{{ ['submit' => 'Gửi duyệt', 'issue' => 'Duyệt phát hành', 'reject' => 'Từ chối', 'cancel' => 'Hủy'][$a->action] ?? $a->action }}</td>
        <td>{{ $a->reason }}</td></tr>
    @endforeach
</table></div>
@endif
@endsection
