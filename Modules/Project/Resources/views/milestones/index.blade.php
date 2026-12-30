<!doctype html>
<html lang="vi">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Nghiệm thu mốc bàn giao</title>
<style>
  body { font-family: "Segoe UI", sans-serif; max-width: 900px; margin: 32px auto; padding: 0 16px; color: #1f2d27; }
  table { width: 100%; border-collapse: collapse; }
  th, td { border-bottom: 1px solid #d5ddd8; padding: 10px; text-align: left; }
  .note { background: #fff4d6; padding: 10px 14px; }
  .planned { color: #5b6660; } .submitted { color: #8a5a00; }
  .accepted { color: #176b3a; } .returned { color: #a32b2b; }
  button { padding: 8px 16px; margin-right: 8px; }
</style>
</head>
<body>
@php
  // Dữ liệu giả, sau này thay bằng dữ liệu từ database
  $labels = ['planned' => 'Dự kiến', 'submitted' => 'Đề nghị nghiệm thu', 'accepted' => 'Chấp nhận', 'returned' => 'Trả lại'];
  $milestones = [
    ['name' => 'Giao thiết kế giao diện', 'due' => '10/01/2027', 'reviewer' => 'Quản lý A', 'status' => 'accepted'],
    ['name' => 'Giao trang đặt bánh', 'due' => '24/01/2027', 'reviewer' => 'Quản lý A', 'status' => 'submitted'],
    ['name' => 'Bàn giao toàn bộ website', 'due' => '30/03/2027', 'reviewer' => 'Quản lý A', 'status' => 'planned'],
  ];
@endphp

<h1>Nghiệm thu mốc bàn giao</h1>
<p class="note">Bản giao diện tuần 1, đang dùng dữ liệu giả. Các nút chưa hoạt động.</p>

<table>
  <tr><th>Mốc</th><th>Hạn</th><th>Người duyệt</th><th>Trạng thái</th></tr>
  @foreach ($milestones as $m)
    <tr>
      <td>{{ $m['name'] }}</td>
      <td>{{ $m['due'] }}</td>
      <td>{{ $m['reviewer'] }}</td>
      <td class="{{ $m['status'] }}">{{ $labels[$m['status']] }}</td>
    </tr>
  @endforeach
</table>

<h2>Duyệt mốc: Giao trang đặt bánh</h2>
<p>Minh chứng: anh-chup-man-hinh.png (phiên bản 1)</p>
<p><label><input type="checkbox" checked> Khách chọn được bánh và số lượng</label><br>
   <label><input type="checkbox"> Có nút thanh toán</label></p>
<p><label>Lý do trả lại<br><textarea rows="3" cols="50"></textarea></label></p>
<button disabled>Chấp nhận</button>
<button disabled>Trả lại</button>
</body>
</html>
