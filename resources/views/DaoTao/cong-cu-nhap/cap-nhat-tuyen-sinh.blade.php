@extends('PMGPLXMOTO.layouts.quan-ly')
@section('title', 'Cập nhật tuyển sinh theo CCCD')
@section('content')
<div class="card card-panel">
    <div class="card-header">Cập nhật tuyển sinh theo CCCD</div>
    <div class="card-body">
        <p>Chọn file Excel có các cột <strong>CCCD, SĐT, NGƯỜI TUYỂN SINH, TIỀN</strong>.
            Nếu có hai cột CCCD, hệ thống dùng cột đầu tiên.</p>
        <p class="small text-muted">Ô trống giữ nguyên dữ liệu cũ. Nhập 0 để đánh dấu chưa thu.
            Nhập 622000 hoặc 682000 để ghi nhận thu 622 hoặc 682. Học viên chưa có thông tin thu tiền mặc định là chưa thu.</p>
        <form method="post" enctype="multipart/form-data" action="{{ route('daotao.pdt.cong-cu-nhap.cap-nhat-tuyen-sinh.preview') }}">
            @csrf
            <input type="file" name="file" required accept=".xlsx,.xls" aria-label="File Excel">
            <button class="btn btn-primary btn-sm">Đối chiếu và xem trước</button>
        </form>
    </div>
</div>
@isset($rows)
<div class="card card-panel">
    <div class="card-header">{{ count($rows) }} dòng · {{ $valid }} học viên có thể cập nhật · {{ count($rows) - $valid }} dòng bỏ qua</div>
    <div class="card-body">
        @if ($names)
            <details class="mb-2">
                <summary>{{ count($names) }} tên người tuyển sinh trong file</summary>
                {{ implode(', ', $names) }}
            </details>
        @endif
        <form method="post" action="{{ route('daotao.pdt.cong-cu-nhap.cap-nhat-tuyen-sinh.store') }}" class="mb-3">
            @csrf
            <input type="hidden" name="preview" value="{{ $token }}">
            @if ($names && $valid < count($rows))
                <label class="d-block">
                    <input type="checkbox" name="all_names" value="1" @checked(!$valid)>
                    Thêm cả người tuyển sinh từ các dòng bị bỏ qua
                </label>
            @endif
            <p class="small">Tên đã có sẽ được dùng lại. Chỉ cập nhật học viên khớp duy nhất theo CCCD. Dấu — nghĩa là giữ nguyên.</p>
            @if ($valid || $names)
                <button class="btn btn-success btn-sm" id="saveImport">{{ $valid ? 'Xác nhận cập nhật '.$valid.' học viên' : 'Chỉ nhập người tuyển sinh' }}</button>
            @endif
            <a class="btn btn-light btn-sm" href="{{ route('daotao.pdt.cong-cu-nhap.cap-nhat-tuyen-sinh') }}">Hủy</a>
        </form>
        <div class="table-responsive">
            <table class="table table-data table-sm table-bordered table-striped">
                <thead><tr>
                    <th>Dòng</th><th>CCCD</th><th>Họ tên trong file</th><th>Học viên PMGPLX</th>
                    <th>SĐT</th><th>Người tuyển sinh</th><th>Thu tiền</th><th>Kết quả đối chiếu</th>
                </tr></thead>
                <tbody>
                @foreach ($rows as $i => $row)
                    <tr>
                        <td>{{ $i }}</td>
                        <td>{{ $row['cccd'] }}</td>
                        <td>{{ $row['student'] }}</td>
                        <td>{{ $row['hoTen'] }}<div class="small">{{ $row['ma'] }}</div></td>
                        <td>{{ $row['phone'] !== '' ? $row['phone'] : '—' }}</td>
                        <td>{{ $row['name'] ?: '—' }}</td>
                        <td>{{ match ($row['amount']) {
                            null => '—', false => $row['money'], '0' => 'Chưa thu', default => 'Thu '.$row['amount']
                        } }}</td>
                        <td class="{{ $row['error'] ? 'text-danger' : 'text-success' }}">{{ $row['error'] ?? 'Sẵn sàng' }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@if (!$valid && $names)
@push('scripts')
<script>
$('input[name="all_names"]').on('change', function () {
    $('#saveImport').prop('disabled', !this.checked);
}).trigger('change');
</script>
@endpush
@endif
@endisset
@endsection
