@extends('PMGPLXMOTO.layouts.quan-ly')

@section('title', 'Xem trước — Lấy thông tin học viên')

@section('content')
    @php
        $meta = $preview['meta'] ?? ['tong' => 0, 'tim_thay' => 0, 'khong_thay' => 0];
        $rows = $preview['rows'] ?? [];
    @endphp

    <div class="card card-panel mb-3">
        <div class="card-header d-flex flex-wrap align-items-center">
            <span class="mr-auto">Xem trước: {{ $preview['file_name'] ?? '' }}</span>
            <a href="{{ route('daotao.pdt.cong-cu-nhap.lay-thong-tin-hoc-vien.export') }}" class="btn btn-sm btn-success mr-2">⬇ Xuất Excel đầy đủ</a>
            <a href="{{ route('daotao.pdt.cong-cu-nhap.lay-thong-tin-hoc-vien.cancel') }}" class="btn btn-sm btn-outline-secondary">Hủy</a>
        </div>
        <div class="card-body">
            <p class="mb-2">
                Tổng <strong>{{ number_format($meta['tong']) }}</strong> dòng ·
                Tìm thấy <strong class="text-success">{{ number_format($meta['tim_thay']) }}</strong> ·
                Không thấy <strong class="text-danger">{{ number_format($meta['khong_thay']) }}</strong>
                <span class="text-muted small">(dòng vàng = chưa khớp CCCD)</span>
            </p>

            <div class="table-responsive" style="max-height: 70vh; overflow: auto;">
                <table class="table table-sm table-bordered table-hover mb-0">
                    <thead class="thead-light" style="position: sticky; top: 0; z-index: 1;">
                        <tr>
                            <th>STT</th>
                            <th>Họ và tên</th>
                            <th>Ngày sinh</th>
                            <th>Số CCCD</th>
                            <th>ND thi lại</th>
                            <th>Mã ĐK</th>
                            <th>Khoá</th>
                            <th>Tên khoá học</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $row)
                            <tr class="{{ empty($row['tim_thay']) ? 'table-warning' : '' }}">
                                <td>{{ $row['stt'] }}</td>
                                <td>{{ $row['ho_ten'] }}</td>
                                <td class="text-nowrap">{{ $row['ngay_sinh'] }}</td>
                                <td><code>{{ $row['cccd'] }}</code></td>
                                <td>{{ $row['nd_thi_lai'] }}</td>
                                <td><code>{{ $row['ma_dk'] !== '' ? $row['ma_dk'] : '—' }}</code></td>
                                <td><code>{{ $row['ma_kh'] !== '' ? $row['ma_kh'] : '—' }}</code></td>
                                <td>{{ $row['ten_kh'] !== '' ? $row['ten_kh'] : '—' }}</td>
                                <td class="small text-muted">{{ $row['ghi_chu'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-3">
                <a href="{{ route('daotao.pdt.cong-cu-nhap.lay-thong-tin-hoc-vien.export') }}" class="btn btn-success">⬇ Xuất Excel đầy đủ</a>
                <a href="{{ route('daotao.pdt.cong-cu-nhap.lay-thong-tin-hoc-vien') }}" class="btn btn-outline-secondary ml-2">← Chọn file khác</a>
            </div>
        </div>
    </div>
@endsection
