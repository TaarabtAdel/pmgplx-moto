<?php

namespace App\Http\Controllers\DaoTao;

use App\Http\Controllers\Controller;
use App\Rules\ExcelUpload;
use App\Support\DaoTao\LayThongTinHocVienTuCccdExcel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/** Công cụ: Excel CCCD → bổ sung Mã ĐK / Mã khoá / Tên khoá từ PMGPLX. */
class LayThongTinHocVienTuCccdController extends Controller
{
    private const SESSION_KEY = 'daotao.pdt.lay_tt_hv_cccd';

    public function create(): View
    {
        return view('DaoTao.cong-cu-nhap.lay-thong-tin-hoc-vien-tu-cccd', [
            'hasPreview' => is_array(session(self::SESSION_KEY)),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', new ExcelUpload, 'max:20480'],
        ], [
            'file.required' => 'Vui lòng chọn file Excel.',
        ]);

        $file = $request->file('file');

        try {
            $preview = LayThongTinHocVienTuCccdExcel::parseVaDoiChieu(
                $file->getRealPath(),
                $file->getClientOriginalName()
            );
        } catch (Throwable $e) {
            return back()->with('error', 'Không đọc được file: '.$e->getMessage());
        }

        if (($preview['meta']['tong'] ?? 0) === 0) {
            return back()->with('error', 'File không có dòng dữ liệu hợp lệ.');
        }

        $request->session()->put(self::SESSION_KEY, $preview);

        return redirect()->route('daotao.pdt.cong-cu-nhap.lay-thong-tin-hoc-vien.preview');
    }

    public function preview(Request $request): View|RedirectResponse
    {
        $preview = $request->session()->get(self::SESSION_KEY);
        if (! is_array($preview) || empty($preview['rows'])) {
            return redirect()
                ->route('daotao.pdt.cong-cu-nhap.lay-thong-tin-hoc-vien')
                ->with('error', 'Chưa có dữ liệu xem trước. Vui lòng chọn file Excel.');
        }

        return view('DaoTao.cong-cu-nhap.xem-truoc-lay-thong-tin-hoc-vien', [
            'preview' => $preview,
        ]);
    }

    public function export(Request $request): StreamedResponse|RedirectResponse
    {
        $preview = $request->session()->get(self::SESSION_KEY);
        if (! is_array($preview) || empty($preview['rows'])) {
            return redirect()
                ->route('daotao.pdt.cong-cu-nhap.lay-thong-tin-hoc-vien')
                ->with('error', 'Chưa có dữ liệu để xuất. Vui lòng chọn file Excel.');
        }

        $stem = pathinfo((string) ($preview['file_name'] ?? 'dk-thi-lai'), PATHINFO_FILENAME);
        $safe = preg_replace('/[^\p{L}\p{N}\-_]+/u', '-', $stem) ?: 'dk-thi-lai';
        $tenFile = 'lay-tt-hv-'.$safe.'-'.now()->format('Ymd-His').'.xlsx';

        return LayThongTinHocVienTuCccdExcel::download(
            $preview['rows'],
            $tenFile,
            (string) ($preview['file_name'] ?? '')
        );
    }

    public function cancel(Request $request): RedirectResponse
    {
        $request->session()->forget(self::SESSION_KEY);

        return redirect()
            ->route('daotao.pdt.cong-cu-nhap.lay-thong-tin-hoc-vien')
            ->with('success', 'Đã hủy dữ liệu xem trước.');
    }
}
