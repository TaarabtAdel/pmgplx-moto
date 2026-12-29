<?php

namespace App\Http\Controllers\DaoTao;

use App\Http\Controllers\Controller;
use App\Rules\ExcelUpload;
use App\Support\DaoTao\NhapTuyenSinh;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use InvalidArgumentException;

class NhapTuyenSinhController extends Controller
{
    private const ROUTE = 'daotao.pdt.cong-cu-nhap.cap-nhat-tuyen-sinh';

    public function index(): View
    {
        return view('DaoTao.cong-cu-nhap.cap-nhat-tuyen-sinh');
    }

    public function preview(Request $request): View|RedirectResponse
    {
        $request->validate(['file' => ['required', 'file', 'max:20480', new ExcelUpload]]);
        $request->session()->forget(self::ROUTE);
        try {
            $rows = NhapTuyenSinh::docFile($request->file('file')->getRealPath());
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'Không đọc được file Excel. Vui lòng kiểm tra định dạng.');
        }

        $rows = NhapTuyenSinh::doiChieu($rows);
        $token = Str::random(40);
        $request->session()->put(self::ROUTE, compact('rows', 'token'));

        return view('DaoTao.cong-cu-nhap.cap-nhat-tuyen-sinh', [
            'rows' => $rows,
            'token' => $token,
            'names' => NhapTuyenSinh::danhSachTen($rows),
            'valid' => count(array_filter($rows, fn ($row) => $row['ma'] !== null)),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $preview = $request->session()->get(self::ROUTE);
        $redirect = redirect()->route(self::ROUTE);
        if (! $preview || $request->input('preview') !== $preview['token']) {
            return $redirect->with('error', 'Bản xem trước đã hết hạn. Vui lòng chọn lại file.');
        }

        try {
            [$updated, $created] = NhapTuyenSinh::luu($preview['rows'], $request->boolean('all_names'));
        } catch (InvalidArgumentException $e) {
            return $redirect->with('error', $e->getMessage());
        }

        $request->session()->forget(self::ROUTE);

        return $redirect->with('success', "Đã cập nhật $updated học viên và thêm $created người tuyển sinh.");
    }
}
