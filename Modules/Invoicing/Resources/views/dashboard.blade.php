@extends('invoicing::layout')
@section('content')
<h1>Tổng quan hóa đơn</h1>
<form method="get" class="panel">
    <label>Tạo từ ngày (GMT+7)</label><input type="date" name="from" value="{{ $range['from'] ?? '' }}">
    <label>Đến ngày</label><input type="date" name="to" value="{{ $range['to'] ?? '' }}">
    <p><button class="primary">Lọc</button></p>
</form>
<div class="panel"><table>
    <tr>@foreach($counts as $label => $n)<th>{{ $label }}</th>@endforeach</tr>
    <tr>@foreach($counts as $n)<td class="n">{{ $n }}</td>@endforeach</tr>
</table></div>
<div class="panel"><h2>Tổng tiền theo trạng thái</h2><table>
    <tr><th>Trạng thái</th><th>Tiền tệ</th><th>Tổng</th></tr>
    @forelse($totals as $t)
    <tr><td>{{ $t->status->label() }}</td><td>{{ $t->currency }}</td><td class="n">{{ number_format((float) $t->amount, 2) }}</td></tr>
    @empty<tr><td colspan="3">Chưa có dữ liệu.</td></tr>@endforelse
</table></div>
<div class="panel"><h2>Chờ duyệt</h2><table>
    <tr><th>ID</th><th>Khách hàng</th><th>Tổng</th></tr>
    @forelse($pending as $i)
    <tr><td><a href="{{ route('invoicing.invoices.show', $i) }}">#{{ $i->id }}</a></td><td>{{ $i->partner_name }}</td>
        <td class="n">{{ number_format((float) $i->total, 2) }} {{ $i->currency }}</td></tr>
    @empty<tr><td colspan="3">Không có.</td></tr>@endforelse
</table></div>
@endsection
