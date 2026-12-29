<?php

namespace App\Http\Controllers\PMGPLXMOTO;

use App\Http\Controllers\Controller;
use App\Models\PMGPLXMOTO\NguoiLX;
use App\Support\ManhlinhMoto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TuyenSinhController extends Controller
{
    public const MUC_THU = [0 => 'Chưa thu', 622 => 'Thu 622', 682 => 'Thu 682'];

    public function index(): View
    {
        return view('PMGPLXMOTO.danh-muc.nguoi-tuyen-sinh', [
            'nguoiTuyenSinh' => DB::connection(ManhlinhMoto::connection())
                ->table('NguoiTuyenSinh as n')
                ->leftJoin('HocVienTuyenSinh as h', 'h.NguoiTuyenSinhId', '=', 'n.Id')
                ->select('n.Id', 'n.HoTen', 'n.SDT', 'n.DiaChi')
                ->selectRaw('COUNT(h.MaDK) as SoHocVien')
                ->groupBy('n.Id', 'n.HoTen', 'n.SDT', 'n.DiaChi')
                ->orderBy('n.HoTen')->get(),
        ]);
    }

    public function save(Request $request, ?int $id = null): RedirectResponse
    {
        $connection = ManhlinhMoto::connection();
        $unique = Rule::unique($connection.'.NguoiTuyenSinh', 'HoTen');
        $query = DB::connection($connection)->table('NguoiTuyenSinh');
        if ($id !== null) {
            abort_unless($query->where('Id', $id)->exists(), 404);
            $unique->ignore($id, 'Id');
        }
        $data = $request->validate([
            'HoTen' => ['required', 'string', 'max:150', $unique],
            'SDT' => ['nullable', 'string', 'max:25', 'regex:/^\+?[0-9][0-9 .()-]*$/'],
            'DiaChi' => ['nullable', 'string', 'max:500'],
        ], [
            'HoTen.required' => 'Vui lòng nhập họ tên người tuyển sinh.',
            'SDT.regex' => 'Số điện thoại không hợp lệ.',
            'HoTen.unique' => 'Tên người tuyển sinh đã tồn tại.',
        ]);
        if ($id === null) {
            $query->insert($data);
        } else {
            $query->update($data);
        }

        return back()->with('success', 'Đã lưu người tuyển sinh.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $db = DB::connection(ManhlinhMoto::connection());
        $deleted = $db->table('NguoiTuyenSinh')->where('Id', $id)
            ->whereNotExists($db->table('HocVienTuyenSinh')->where('NguoiTuyenSinhId', $id))
            ->delete();

        if (! $deleted) {
            return back()->with('error', 'Người tuyển sinh đã có học viên hoặc không còn tồn tại.');
        }

        return back()->with('success', 'Đã xóa người tuyển sinh.');
    }

    public function saveHocVien(Request $request): RedirectResponse
    {
        $connection = ManhlinhMoto::connection();
        $data = $request->validate([
            'MaDK' => ['required', 'string', 'max:50'],
            'SDT' => ['nullable', 'string', 'max:25', 'regex:/^\\+?[0-9][0-9 .()-]*$/'],
            'SoTien' => ['required', 'string', Rule::in(array_keys(self::MUC_THU))],
            'NguoiTuyenSinhId' => ['exclude_if:NguoiTuyenSinhId,new', 'nullable', 'integer',
                Rule::exists($connection.'.NguoiTuyenSinh', 'Id')],
            'HoTen' => ['exclude_unless:NguoiTuyenSinhId,new', 'required', 'string', 'max:150'],
        ], ['SDT.regex' => 'Số điện thoại không hợp lệ.']);

        $maDK = NguoiLX::query()->whereKey($data['MaDK'])->firstOrFail(['MaDK'])->MaDK;
        $db = DB::connection($connection);
        $db->transaction(function () use ($db, $maDK, $data) {
            $id = $data['NguoiTuyenSinhId'] ?? null;
            if (isset($data['HoTen'])) {
                $people = $db->table('NguoiTuyenSinh');
                $id = (clone $people)->lockForUpdate()->where('HoTen', $data['HoTen'])->value('Id')
                    ?? $people->insertGetId(['HoTen' => $data['HoTen']], 'Id');
            }
            $db->table('HocVienTuyenSinh')->upsert([[
                'MaDK' => $maDK,
                'SDT' => $data['SDT'] ?? null,
                'NguoiTuyenSinhId' => $id,
                'SoTien' => $data['SoTien'],
            ]], ['MaDK']);
        });

        return back()->with('success', 'Đã lưu thông tin tuyển sinh của học viên.');
    }
}
