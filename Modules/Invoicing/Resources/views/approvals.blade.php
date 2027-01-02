@extends('invoicing::layout')
@section('content')
<h1>Duyệt và phát hành</h1>
<p>Hạn mức duyệt: <strong>{{ number_format((float) $limit, 2) }}</strong> (chưa được xác nhận)</p>
<div class="panel"><table>
    <tr><th>ID</th><th>Khách hàng</th><th>Trạng thái</th><th>Tổng</th></tr>
    @forelse($invoices as $i)
    <tr><td><a href="{{ route('invoicing.approvals', ['invoice' => $i->id]) }}">#{{ $i->id }}</a></td><td>{{ $i->partner_name }}</td>
        <td>{{ $i->status->label() }}</td><td class="n">{{ number_format((float) $i->total, 2) }} {{ $i->currency }}</td></tr>
    @empty<tr><td colspan="4">Không có hóa đơn chờ duyệt.</td></tr>@endforelse
</table></div>
@if($selected)
<div class="panel">
    <h2>Đối chiếu #{{ $selected->id }} {{ $selected->number?->number }}</h2>
    <table>
        <tr><th>Mô tả</th><th>Trên hóa đơn</th><th>Đã đặt</th><th>Đã giao</th><th>Đơn giá hóa đơn</th><th>Đơn giá nguồn</th></tr>
        @foreach($selected->items as $item)
        @php($s = $sources->get($item->invoice_source_id))
        <tr><td>{{ $item->description }}</td><td class="n">{{ $item->quantity }}</td><td class="n">{{ $s?->quantity_ordered }}</td>
            <td class="n">{{ $s?->quantity_delivered }}</td><td class="n">{{ $item->unit_price }}</td><td class="n">{{ $s?->unit_price }}</td></tr>
        @endforeach
    </table>
    <p><strong>Tổng: {{ number_format((float) $selected->total, 2) }} {{ $selected->currency }}</strong></p>
    @can('invoicing.issue')
    <form method="post" action="{{ route('invoicing.invoices.issue', $selected) }}">
        @csrf<input type="hidden" name="version" value="{{ $selected->version }}">
        <label><input type="checkbox" name="confirmed" value="1" style="width:auto"> Tôi đã đối chiếu với đơn nguồn</label>
        <p><button class="primary">Phát hành</button></p>
    </form>
    @endcan
    @if($selected->status->value === 'pending_approval')
    <form method="post" action="{{ route('invoicing.invoices.reject', $selected) }}">
        @csrf<input type="hidden" name="version" value="{{ $selected->version }}">
        <label>Lý do từ chối (bắt buộc)</label><input name="reason" required maxlength="500">
        <p><button>Từ chối</button></p>
    </form>
    @endif
</div>
@endif
@endsection
