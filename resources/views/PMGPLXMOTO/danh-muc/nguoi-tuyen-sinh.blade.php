@extends('PMGPLXMOTO.layouts.quan-ly')
@section('title', 'Người tuyển sinh')
@section('content')
<div class="card card-panel">
    <div class="card-header d-flex align-items-center justify-content-between">
        <span>Người tuyển sinh ({{ $nguoiTuyenSinh->count() }})</span>
        <a href="{{ route('pmgplxmoto.dm.hoc-vien.index') }}">Quản lý học viên</a>
    </div>
    <div class="card-body">
        <form method="post" action="{{ route('pmgplxmoto.dm.nguoi-tuyen-sinh.save') }}" class="form-row align-items-end mb-3">
            @csrf
            <div class="col-md-3 mb-2">
                <label for="newName">Họ tên <span class="text-danger">*</span></label>
                <input id="newName" class="form-control" name="HoTen" required maxlength="150">
            </div>
            <div class="col-md-2 mb-2">
                <label for="newPhone">SĐT</label>
                <input id="newPhone" class="form-control" type="tel" name="SDT" maxlength="25">
            </div>
            <div class="col-md mb-2">
                <label for="newAddress">Địa chỉ</label>
                <input id="newAddress" class="form-control" name="DiaChi" maxlength="500">
            </div>
            <div class="col-md-auto mb-2"><button class="btn btn-primary">+ Thêm mới</button></div>
        </form>
        <div class="table-responsive">
            <table class="table table-sm table-bordered table-striped table-hover table-data mb-0">
                <thead>
                    <tr>
                        <th class="text-center" style="width: 4rem">STT</th>
                        <th>Họ tên người tuyển sinh</th>
                        <th>SĐT</th>
                        <th>Địa chỉ</th>
                        <th class="text-center" style="width: 8rem">Số học viên</th>
                        <th class="text-right" style="width: 10rem">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($nguoiTuyenSinh as $nguoi)
                        <tr>
                            <td class="align-middle text-center">{{ $loop->iteration }}</td>
                            <td class="align-middle">{{ $nguoi->HoTen }}</td>
                            <td class="align-middle text-nowrap">{{ $nguoi->SDT ?? '—' }}</td>
                            <td class="align-middle text-break">{{ $nguoi->DiaChi ?? '—' }}</td>
                            <td class="align-middle text-center">{{ $nguoi->SoHocVien }}</td>
                            <td class="text-right text-nowrap">
                                <button type="button" class="btn btn-sm btn-primary" data-toggle="modal" data-target="#editRecruiter"
                                    data-url="{{ route('pmgplxmoto.dm.nguoi-tuyen-sinh.save', $nguoi->Id) }}"
                                    data-phone="{{ $nguoi->SDT }}" data-address="{{ $nguoi->DiaChi }}"
                                    data-name="{{ $nguoi->HoTen }}">Sửa</button>
                                <form method="post" class="d-inline" action="{{ route('pmgplxmoto.dm.nguoi-tuyen-sinh.destroy', $nguoi->Id) }}"
                                    data-name="{{ $nguoi->HoTen }}" onsubmit="return confirm('Xóa người tuyển sinh «' + this.dataset.name + '»?')">
                                    @csrf
                                    @method('DELETE')
                                    <span @if ($nguoi->SoHocVien) title="Hãy chuyển học viên sang người khác trước khi xóa" @endif>
                                        <button class="btn btn-sm btn-danger" @disabled($nguoi->SoHocVien)>Xóa</button>
                                    </span>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center py-4">Chưa có người tuyển sinh.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
<div class="modal fade" id="editRecruiter" tabindex="-1" aria-labelledby="editRecruiterTitle" aria-hidden="true">
    <div class="modal-dialog">
        <form class="modal-content" method="post">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title" id="editRecruiterTitle">Sửa người tuyển sinh</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Đóng">×</button>
            </div>
            <div class="modal-body">
                <label for="recruiterName">Họ tên người tuyển sinh <span class="text-danger">*</span></label>
                <input id="recruiterName" class="form-control" name="HoTen" required maxlength="150">
                <label class="mt-3" for="recruiterPhone">SĐT</label>
                <input id="recruiterPhone" class="form-control" type="tel" name="SDT" maxlength="25">
                <label class="mt-3" for="recruiterAddress">Địa chỉ</label>
                <input id="recruiterAddress" class="form-control" name="DiaChi" maxlength="500">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-dismiss="modal">Hủy</button>
                <button class="btn btn-primary">Lưu</button>
            </div>
        </form>
    </div>
</div>
@endsection
@push('scripts')
<script>
$('#editRecruiter').on('show.bs.modal', function (event) {
    const person = event.relatedTarget.dataset;
    this.querySelector('form').action = person.url;
    $('#recruiterName').val(person.name);
    $('#recruiterPhone').val(person.phone);
    $('#recruiterAddress').val(person.address);
});
</script>
@endpush
