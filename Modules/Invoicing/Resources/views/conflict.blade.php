@extends('invoicing::layout')
@section('content')
<h1>Xung đột (409)</h1>
<div class="error" role="alert">{{ $message }}</div>
<p><a href="{{ route('invoicing.invoices.index') }}">Về danh sách</a></p>
@endsection
