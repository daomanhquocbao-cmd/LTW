<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Hóa đơn · ERP.Core</title>
    <link rel="stylesheet" href="{{ asset('assets/training/examples.css') }}">
    <style>table{width:100%;border-collapse:collapse;margin:12px 0}th,td{border:1px solid #dce5dd;padding:8px;text-align:left}td.n{text-align:right}</style>
</head>
<body>
<header class="topbar"><a href="/">ERP<span>.CORE</span></a><a href="{{ route('invoicing.dashboard') }}">Tổng quan</a><a href="{{ route('invoicing.invoices.index') }}">Hóa đơn</a>
    @can('invoicing.approve')<a href="{{ route('invoicing.approvals') }}">Duyệt</a>@endcan
    <form action="{{ route('logout') }}" method="post">@csrf<button class="link">Đăng xuất</button></form>
</header>
<main>
    @if(session('status'))<div class="success" role="status">{{ session('status') }}</div>@endif
    @if($errors->any())<div class="error" role="alert"><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
    @yield('content')
</main>
</body>
</html>
