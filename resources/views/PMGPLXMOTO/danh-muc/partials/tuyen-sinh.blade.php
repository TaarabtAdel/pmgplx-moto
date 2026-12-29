<div class="modal fade" id="tuyenSinh" tabindex="-1" aria-labelledby="tsTitle" aria-hidden="true">
    <div class="modal-dialog">
        <form class="modal-content" method="post" action="{{ route('pmgplxmoto.dm.hoc-vien.tuyen-sinh') }}">
            @csrf
            <input type="hidden" name="MaDK">
            <div class="modal-header">
                <h5 class="modal-title" id="tsTitle"></h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Đóng">×</button>
            </div>
            <div class="modal-body">
                <label for="tsPhone">SĐT</label>
                <input id="tsPhone" class="form-control mb-3" type="tel" name="SDT" maxlength="25">
                <label for="tsPerson">Người tuyển sinh</label>
                <select id="tsPerson" class="form-control mb-2" name="NguoiTuyenSinhId">
                    <option value="">Chưa chọn</option>
                    <option value="new">+ Thêm mới</option>
                    @foreach ($nguoiTuyenSinh as $id => $ten)
                        <option value="{{ $id }}">{{ $ten }}</option>
                    @endforeach
                </select>
                <input id="tsName" class="form-control mt-2" name="HoTen" maxlength="150" placeholder="Họ tên người tuyển sinh mới" aria-label="Họ tên mới" hidden>
                <label for="tsAmount" class="mt-3">Số tiền</label>
                <select id="tsAmount" class="form-control" name="SoTien">
                    @foreach ($mucThu as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-dismiss="modal">Hủy</button>
                <button class="btn btn-primary">Lưu</button>
            </div>
        </form>
    </div>
</div>
@push('scripts')
<script>
if ($.fn.select2) {
    const normalizeName = text => text.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().replace(/đ/g, 'd');
    $('#tsPerson').select2({
        theme: 'bootstrap4',
        dropdownParent: $('#tuyenSinh'),
        width: '100%',
        placeholder: 'Chưa chọn',
        allowClear: true,
        matcher: function (params, option) {
            const term = normalizeName((params.term || '').trim());
            return option.id === 'new' || normalizeName(option.text).includes(term) ? option : null;
        }
    });
}
$('#tsPerson').on('change', function () {
    $('#tsName').prop('hidden', this.value !== 'new').prop('required', this.value === 'new');
});
$('#tuyenSinh').on('show.bs.modal', function (event) {
    const row = event.relatedTarget.dataset;
    $('#tsTitle').text(row.name + ' · ' + row.code);
    $(this).find('[name="MaDK"]').val(row.code);
    $('#tsPhone').val(row.phone);
    $('#tsName').val('');
    $('#tsPerson').val(row.person).trigger('change');
    $('#tsAmount').val(row.amount);
});
</script>
@endpush
