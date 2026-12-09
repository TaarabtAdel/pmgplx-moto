<?php

namespace App\Support\DaoTao;

use App\Models\PMGPLXMOTOOLD\NguoiLX;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Đọc Excel ĐK thi lại (CCCD) → tra PMGPLX bản cũ (SoCMT) lấy MaDK / MaKhoaHoc / TenKH → xuất lại Excel đủ cột.
 */
final class LayThongTinHocVienTuCccdExcel
{
    public const HEADERS = [
        'STT',
        'HỌ VÀ TÊN',
        'NGÀY SINH',
        'SỐ CCCD',
        'ND THI LẠI',
        'MÃ ĐK',
        'KHÓA',
        'TÊN KHOÁ HỌC',
    ];

    /**
     * @return array{
     *   file_name: string,
     *   rows: list<array{
     *     stt: string, ho_ten: string, ngay_sinh: string, cccd: string, nd_thi_lai: string,
     *     ma_dk: string, ma_kh: string, ten_kh: string, tim_thay: bool, ghi_chu: string
     *   }>,
     *   meta: array{tong: int, tim_thay: int, khong_thay: int}
     * }
     */
    public static function parseVaDoiChieu(string $path, string $fileName): array
    {
        $ss = IOFactory::load($path);
        $sheet = $ss->getActiveSheet();
        $map = self::mapCot($sheet);
        if ($map === null) {
            $ss->disconnectWorksheets();
            throw new \InvalidArgumentException('Không nhận diện dòng tiêu đề (cần cột SỐ CCCD / CCCD).');
        }

        $highest = (int) $sheet->getHighestDataRow();
        $dong = [];
        $cccds = [];
        for ($r = $map['header_row'] + 1; $r <= $highest; $r++) {
            $cccd = self::chuanHoaCccd(self::cell($sheet, $map['cccd'], $r));
            $hoTen = self::cell($sheet, $map['ho_ten'] ?? null, $r);
            $ngaySinh = self::cell($sheet, $map['ngay_sinh'] ?? null, $r);
            $nd = self::cell($sheet, $map['nd_thi_lai'] ?? null, $r);
            $stt = self::cell($sheet, $map['stt'] ?? null, $r);
            $maDkFile = self::cell($sheet, $map['ma_dk'] ?? null, $r);
            $maKhFile = self::cell($sheet, $map['ma_kh'] ?? null, $r);

            if ($cccd === '' && $hoTen === '' && $nd === '' && $stt === '') {
                continue;
            }

            $dong[] = [
                'stt' => $stt !== '' ? $stt : (string) (count($dong) + 1),
                'ho_ten' => $hoTen,
                'ngay_sinh' => $ngaySinh,
                'cccd' => $cccd,
                'nd_thi_lai' => $nd,
                'ma_dk_file' => $maDkFile,
                'ma_kh_file' => $maKhFile,
            ];
            if ($cccd !== '') {
                $cccds[] = $cccd;
            }
        }
        $ss->disconnectWorksheets();

        $mapHv = self::traCuuTheoCccd(array_values(array_unique($cccds)));

        $rows = [];
        $timThay = 0;
        $khongThay = 0;
        foreach ($dong as $i => $d) {
            $cccd = $d['cccd'];
            $hv = $cccd !== '' ? ($mapHv[$cccd] ?? null) : null;
            if ($hv !== null) {
                $timThay++;
                $rows[] = [
                    'stt' => $d['stt'],
                    'ho_ten' => $d['ho_ten'] !== '' ? $d['ho_ten'] : (string) ($hv['ho_ten'] ?? ''),
                    'ngay_sinh' => $d['ngay_sinh'],
                    'cccd' => $cccd,
                    'nd_thi_lai' => $d['nd_thi_lai'],
                    'ma_dk' => (string) ($hv['ma_dk'] ?? ''),
                    'ma_kh' => (string) ($hv['ma_kh'] ?? ''),
                    'ten_kh' => (string) ($hv['ten_kh'] ?? ''),
                    'tim_thay' => true,
                    'ghi_chu' => '',
                ];
            } else {
                $khongThay++;
                $rows[] = [
                    'stt' => $d['stt'],
                    'ho_ten' => $d['ho_ten'],
                    'ngay_sinh' => $d['ngay_sinh'],
                    'cccd' => $cccd,
                    'nd_thi_lai' => $d['nd_thi_lai'],
                    'ma_dk' => $d['ma_dk_file'],
                    'ma_kh' => $d['ma_kh_file'],
                    'ten_kh' => '',
                    'tim_thay' => false,
                    'ghi_chu' => $cccd === '' ? 'Thiếu CCCD' : 'Không tìm thấy CCCD trên PMGPLX bản cũ',
                ];
            }
        }

        return [
            'file_name' => $fileName,
            'rows' => $rows,
            'meta' => [
                'tong' => count($rows),
                'tim_thay' => $timThay,
                'khong_thay' => $khongThay,
            ],
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     */
    public static function download(array $rows, string $tenFile, string $fileNguon = ''): StreamedResponse
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('DK thi lai');

        $sheet->setCellValue('A1', 'Danh sách ĐK thi lại — bổ sung Mã ĐK / Khoá / Tên khoá từ PMGPLX bản cũ');
        $sheet->mergeCells('A1:H1');
        $sheet->setCellValue('A2', 'Nguồn: '.($fileNguon !== '' ? $fileNguon.' · ' : '')
            .now()->setTimezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i:s')
            .' · '.number_format(count($rows)).' dòng');
        $sheet->mergeCells('A2:H2');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13);

        $headerRow = 4;
        foreach (self::HEADERS as $i => $nhan) {
            $col = self::chuCot($i + 1);
            $sheet->setCellValue($col.$headerRow, $nhan);
            $sheet->getColumnDimension($col)->setWidth([5, 28, 12, 16, 14, 24, 16, 22][$i] ?? 14);
        }
        $sheet->getStyle('A'.$headerRow.':H'.$headerRow)->applyFromArray([
            'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF1565C0']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);

        $r = $headerRow + 1;
        foreach ($rows as $i => $row) {
            $sheet->setCellValue('A'.$r, $row['stt'] !== '' ? $row['stt'] : ($i + 1));
            $sheet->setCellValue('B'.$r, (string) ($row['ho_ten'] ?? ''));
            $sheet->setCellValue('C'.$r, (string) ($row['ngay_sinh'] ?? ''));
            $sheet->setCellValueExplicit('D'.$r, (string) ($row['cccd'] ?? ''), DataType::TYPE_STRING);
            $sheet->setCellValue('E'.$r, (string) ($row['nd_thi_lai'] ?? ''));
            $sheet->setCellValueExplicit('F'.$r, (string) ($row['ma_dk'] ?? ''), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('G'.$r, (string) ($row['ma_kh'] ?? ''), DataType::TYPE_STRING);
            $sheet->setCellValue('H'.$r, (string) ($row['ten_kh'] ?? ''));
            if (empty($row['tim_thay'])) {
                $sheet->getStyle('A'.$r.':H'.$r)->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()->setARGB('FFFFF3CD');
            }
            $r++;
        }

        $last = max($headerRow, $r - 1);
        $sheet->getStyle('A'.$headerRow.':H'.$last)->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);

        return response()->streamDownload(function () use ($spreadsheet): void {
            (new Xlsx($spreadsheet))->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, $tenFile, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * @param  list<string>  $cccds
     * @return array<string, array{ma_dk: string, ma_kh: string, ten_kh: string, ho_ten: string}>
     */
    private static function traCuuTheoCccd(array $cccds): array
    {
        if ($cccds === []) {
            return [];
        }

        /** @var Collection<int, object> $rows */
        $rows = collect();
        foreach (array_chunk($cccds, 800) as $chunk) {
            $phan = NguoiLX::query()
                ->from('NguoiLX as n')
                ->leftJoin('NguoiLX_HoSo as h', 'h.MaDK', '=', 'n.MaDK')
                ->leftJoin('KhoaHoc as kh', 'kh.MaKH', '=', 'h.MaKhoaHoc')
                ->whereIn('n.SoCMT', $chunk)
                ->orderByDesc('n.MaDK')
                ->get([
                    'n.MaDK', 'n.SoCMT', 'n.HoVaTen', 'n.HoDemNLX', 'n.TenNLX',
                    'h.MaKhoaHoc', 'kh.TenKH',
                ]);
            $rows = $rows->concat($phan);
        }

        $out = [];
        foreach ($rows as $row) {
            $cccd = self::chuanHoaCccd((string) ($row->SoCMT ?? ''));
            if ($cccd === '' || isset($out[$cccd])) {
                // Đã có bản ghi mới hơn (orderByDesc MaDK).
                continue;
            }
            $hoTen = trim((string) ($row->HoVaTen ?? ''));
            if ($hoTen === '') {
                $hoTen = trim(($row->HoDemNLX ?? '').' '.($row->TenNLX ?? ''));
            }
            $out[$cccd] = [
                'ma_dk' => (string) ($row->MaDK ?? ''),
                'ma_kh' => trim((string) ($row->MaKhoaHoc ?? '')),
                'ten_kh' => trim((string) ($row->TenKH ?? '')),
                'ho_ten' => $hoTen,
            ];
        }

        return $out;
    }

    /**
     * @return array{header_row: int, stt?: string, ho_ten?: string, ngay_sinh?: string, cccd: string, nd_thi_lai?: string, ma_dk?: string, ma_kh?: string}|null
     */
    private static function mapCot(Worksheet $sheet): ?array
    {
        $maxScan = min(8, (int) $sheet->getHighestDataRow());
        for ($r = 1; $r <= $maxScan; $r++) {
            $headers = [];
            foreach (range('A', 'L') as $col) {
                $key = self::chuanHoaTieuDe(self::cell($sheet, $col, $r));
                if ($key !== '') {
                    $headers[$col] = $key;
                }
            }
            if ($headers === []) {
                continue;
            }

            $map = ['header_row' => $r];
            foreach ($headers as $col => $key) {
                if (str_contains($key, 'cccd') || str_contains($key, 'cmnd') || $key === 'cmt' || str_contains($key, 'can cuoc')) {
                    $map['cccd'] = $col;
                } elseif ($key === 'stt' || str_contains($key, 'so tt')) {
                    $map['stt'] = $col;
                } elseif (str_contains($key, 'ho ten') || $key === 'ten') {
                    $map['ho_ten'] = $col;
                } elseif (str_contains($key, 'ngay sinh') || $key === 'ns') {
                    $map['ngay_sinh'] = $col;
                } elseif (str_contains($key, 'nd thi') || str_contains($key, 'noi dung') || str_contains($key, 'thi lai')) {
                    $map['nd_thi_lai'] = $col;
                } elseif (str_contains($key, 'ma dk') || $key === 'madk' || str_contains($key, 'ma hoc vien')) {
                    $map['ma_dk'] = $col;
                } elseif ($key === 'khoa' || str_contains($key, 'ma khoa') || $key === 'makh') {
                    $map['ma_kh'] = $col;
                } elseif (str_contains($key, 'ten khoa')) {
                    // bỏ qua — cột xuất thêm
                }
            }

            if (isset($map['cccd'])) {
                return $map;
            }
        }

        return null;
    }

    private static function cell(Worksheet $sheet, ?string $col, int $row): string
    {
        if ($col === null || $col === '') {
            return '';
        }
        $v = $sheet->getCell($col.$row)->getFormattedValue();

        return trim((string) $v);
    }

    private static function chuanHoaCccd(string $raw): string
    {
        $s = preg_replace('/\D+/', '', $raw) ?? '';

        return strlen($s) >= 8 ? $s : '';
    }

    private static function chuanHoaTieuDe(string $s): string
    {
        $s = mb_strtolower(trim($s), 'UTF-8');
        $s = preg_replace('/\s+/u', ' ', $s) ?? $s;

        return strtr($s, [
            'á' => 'a', 'à' => 'a', 'ả' => 'a', 'ã' => 'a', 'ạ' => 'a',
            'ă' => 'a', 'ắ' => 'a', 'ằ' => 'a', 'ẳ' => 'a', 'ẵ' => 'a', 'ặ' => 'a',
            'â' => 'a', 'ấ' => 'a', 'ầ' => 'a', 'ẩ' => 'a', 'ẫ' => 'a', 'ậ' => 'a',
            'é' => 'e', 'è' => 'e', 'ẻ' => 'e', 'ẽ' => 'e', 'ẹ' => 'e',
            'ê' => 'e', 'ế' => 'e', 'ề' => 'e', 'ể' => 'e', 'ễ' => 'e', 'ệ' => 'e',
            'í' => 'i', 'ì' => 'i', 'ỉ' => 'i', 'ĩ' => 'i', 'ị' => 'i',
            'ó' => 'o', 'ò' => 'o', 'ỏ' => 'o', 'õ' => 'o', 'ọ' => 'o',
            'ô' => 'o', 'ố' => 'o', 'ồ' => 'o', 'ổ' => 'o', 'ỗ' => 'o', 'ộ' => 'o',
            'ơ' => 'o', 'ớ' => 'o', 'ờ' => 'o', 'ở' => 'o', 'ỡ' => 'o', 'ợ' => 'o',
            'ú' => 'u', 'ù' => 'u', 'ủ' => 'u', 'ũ' => 'u', 'ụ' => 'u',
            'ư' => 'u', 'ứ' => 'u', 'ừ' => 'u', 'ử' => 'u', 'ữ' => 'u', 'ự' => 'u',
            'ý' => 'y', 'ỳ' => 'y', 'ỷ' => 'y', 'ỹ' => 'y', 'ỵ' => 'y',
            'đ' => 'd',
        ]);
    }

    private static function chuCot(int $index1): string
    {
        $s = '';
        $n = $index1;
        while ($n > 0) {
            $n--;
            $s = chr(65 + ($n % 26)).$s;
            $n = intdiv($n, 26);
        }

        return $s;
    }
}
