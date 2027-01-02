@extends('invoicing::layout')
@section('content')
<h1>Danh sách hóa đơn</h1>
@can('invoicing.create')<p><a href="{{ route('invoicing.invoices.create') }}">+ Lập hóa đơn</a></p>@endcan
<form method="get" class="panel">
    <label>Tìm theo khách hàng hoặc số hóa đơn</label><input name="q" value="{{ $filter['q'] ?? '' }}">
    <label>Tạo từ ngày (GMT+7)</label><input type="date" name="from" value="{{ $filter['from'] ?? '' }}">
    <label>Đến ngày</label><input type="date" name="to" value="{{ $filter['to'] ?? '' }}">
    <label>Trạng thái</label><select name="status"><option value="">Tất cả</option>
        @foreach(\Modules\Invoicing\Models\InvoiceStatus::cases() as $st)
        <option value="{{ $st->value }}" @selected(($filter['status'] ?? '') === $st->value)>{{ $st->label() }}</option>
        @endforeach
    </select>
    <p><button class="primary">Lọc</button></p>
</form>
<div class="panel">
<table>
    <tr><th>Số / ID</th><th>Khách hàng</th><th>Trạng thái</th><th>Tổng</th><th>Hạn trả</th></tr>
    @forelse($invoices as $i)
    <tr>
        <td><a href="{{ route('invoicing.invoices.show', $i) }}">{{ $i->number?->number ?? "#".$i->id }}</a></td>
        <td>{{ $i->partner_name ?: '(thiếu)' }}</td>
        <td>{{ $i->status->label() }}</td>
        <td class="n">{{ number_format((float) $i->total, 2) }} {{ $i->currency }}</td>
        <td>{{ $i->due_date?->format('d/m/Y') ?? '(thiếu)' }}</td>
    </tr>
    @empty
    <tr><td colspan="5">Chưa có hóa đơn.</td></tr>
    @endforelse
</table>
<p>@if($invoices->previousPageUrl())<a href="{{ $invoices->previousPageUrl() }}">← Trước</a>@endif @if($invoices->nextPageUrl())<a href="{{ $invoices->nextPageUrl() }}">Sau →</a>@endif</p>
</div>
@endsection
