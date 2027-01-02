@extends('invoicing::layout')
@section('content')
<h1>Lập hóa đơn từ nguồn</h1>
<div class="panel">
    <p>Chính sách đang dùng: lập theo số lượng <strong>{{ $policy === 'delivered' ? 'đã giao' : 'đã đặt' }}</strong> (chưa được xác nhận).</p>
    <p>Đơn nguồn:
        @forelse($orders as $o)
            <a href="{{ route('invoicing.invoices.create', ['source_type' => $o->source_type, 'source_code' => $o->source_code]) }}">{{ $o->source_code }}</a>
        @empty
            chưa có dữ liệu nguồn.
        @endforelse
    </p>
    @if($lines->isNotEmpty())
    <form method="post" action="{{ route('invoicing.invoices.store') }}">
        @csrf
        <input type="hidden" name="idempotency_key" value="{{ $key }}">
        <table>
            <tr><th>Mô tả</th><th>Đã đặt</th><th>Đã giao</th><th>Đã lập</th><th>Còn được lập</th><th>Đơn giá</th><th>Lập lần này</th></tr>
            @foreach($lines as $s)
            <tr>
                <td>{{ $s->description }}</td>
                <td class="n">{{ $s->quantity_ordered }}</td>
                <td class="n">{{ $s->quantity_delivered }}</td>
                <td class="n">{{ $s->quantity_invoiced }}</td>
                <td class="n">{{ $remaining[$s->id] }}</td>
                <td class="n">{{ number_format((float) $s->unit_price, 2) }} {{ $s->currency }}</td>
                <td><input name="quantities[{{ $s->id }}]" inputmode="decimal" value="{{ old('quantities.'.$s->id) }}"></td>
            </tr>
            @endforeach
        </table>
        <button class="primary">Lưu nháp</button>
    </form>
    @endif
</div>
@endsection
