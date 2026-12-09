@extends('PMGPLXMOTO.layouts.quan-ly')

@section('title', 'Lấy thông tin học viên từ CCCD')

@section('content')
    <div class="card card-panel">
        <div class="card-header">Lấy thông tin học viên từ file CCCD</div>
        <div class="card-body">
            @if (session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif

            <div class="alert alert-info mb-3">
                Upload Excel danh sách ĐK thi lại (vd. <strong>ĐK THI LẠI A1K71.xlsx</strong>).
                Hệ thống đọc cột <strong>SỐ CCCD</strong>, đối chiếu <code>NguoiLX.SoCMT</code> trên <strong>PMGPLX-MOTO bản cũ</strong>
                để lấy <strong>Mã ĐK</strong>, <strong>Mã khoá</strong>, thêm cột <strong>Tên khoá học</strong>,
                rồi xuất lại file Excel đủ cột.
                <div class="small mt-2 mb-0">
                    Cột đầu vào nhận diện: STT · HỌ VÀ TÊN · NGÀY SINH · SỐ CCCD · ND THI LẠI · (MÃ ĐK) · (KHÓA).
                </div>
            </div>

            <form method="POST" action="{{ route('daotao.pdt.cong-cu-nhap.lay-thong-tin-hoc-vien.store') }}" enctype="multipart/form-data">
                @csrf
                <div class="form-group col-md-6 px-0">
                    <label for="file">Chọn file Excel</label>
                    <input type="file" name="file" id="file" class="form-control-file" accept=".xls,.xlsx" required>
                    @error('file')
                        <div class="text-danger small">{{ $message }}</div>
                    @enderror
                </div>
                <button type="submit" class="btn btn-navy btn-lg">Xem trước / đối chiếu</button>
                @if ($hasPreview)
                    <a href="{{ route('daotao.pdt.cong-cu-nhap.lay-thong-tin-hoc-vien.preview') }}" class="btn btn-outline-primary btn-lg ml-2">→ Xem trước đang có</a>
                @endif
                <a href="{{ route('daotao.pdt.cong-cu-nhap.nhap-xml-bien-ban') }}" class="btn btn-outline-secondary btn-lg ml-2">← Nhập XML biên bản</a>
            </form>
        </div>
    </div>
@endsection
