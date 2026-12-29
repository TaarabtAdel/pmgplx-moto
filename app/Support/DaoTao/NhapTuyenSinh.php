<?php

namespace App\Support\DaoTao;

use App\Models\PMGPLXMOTO\NguoiLX;
use App\Support\ManhlinhMoto;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\IOFactory;

final class NhapTuyenSinh
{
    public static function docFile(string $path): array
    {
        $reader = IOFactory::createReaderForFile($path, ['Xlsx', 'Xls']);
        $reader->setReadDataOnly(true);
        $book = $reader->load($path);
        try {
            $sheet = $book->getActiveSheet();
            $rows = [];
            $columns = [];
            $last = $sheet->getHighestDataRow();
            for ($i = 1; $i <= $last; $i++) {
                if (! $columns) {
                    $map = [];
                    foreach ($sheet->rangeToArray("A$i:AZ$i", null, false, false, true)[$i] as $col => $title) {
                        $key = Str::slug((string) $title);
                        // Mẫu có thêm cột đánh dấu "cccd" phía sau cột số CCCD.
                        $map[$key] ??= $col;
                    }
                    if (! isset($map['cccd'], $map['sdt'], $map['nguoi-tuyen-sinh'], $map['tien'])) {
                        if ($i >= 10) {
                            break;
                        }
                        continue;
                    }
                    $columns = $map;
                    continue;
                }
                $read = static fn (string $key) => isset($columns[$key])
                    ? trim((string) $sheet->getCell($columns[$key].$i)->getValue()) : '';
                $cccd = preg_replace('/\s+/u', '', $read('cccd'));
                $phone = preg_replace('/[\s.()-]+/u', '', $read('sdt'));
                $name = Str::squish($read('nguoi-tuyen-sinh'));
                $money = $read('tien');
                $student = $read('ho-va-ten');
                if ($cccd.$phone.$name.$money.$student === '') {
                    continue;
                }
                if (strlen($cccd) === 11 && $sheet->getCell($columns['cccd'].$i)->getDataType() === 'n') {
                    $cccd = '0'.$cccd;
                }
                if (strlen($phone) === 9 && $sheet->getCell($columns['sdt'].$i)->getDataType() === 'n') {
                    $phone = '0'.$phone;
                }
                $amount = match (Str::lower($money)) {
                    '' => null,
                    '0', 'chưa thu' => '0',
                    '622', '622000', '622.000', '622,000', 'thu 622' => '622',
                    '682', '682000', '682.000', '682,000', 'thu 682' => '682',
                    default => false,
                };
                $rows[$i] = compact('cccd', 'student', 'phone', 'name', 'money', 'amount');
            }
            if (! $columns) {
                throw new InvalidArgumentException('Cần các cột CCCD, SĐT, NGƯỜI TUYỂN SINH và TIỀN trên cùng dòng tiêu đề.');
            }
            if (! $rows) {
                throw new InvalidArgumentException('File không có dữ liệu.');
            }

            return $rows;
        } finally {
            $book->disconnectWorksheets();
        }
    }

    public static function doiChieu(array $rows): array
    {
        $counts = array_count_values(array_column($rows, 'cccd'));
        $matches = [];
        foreach (array_chunk(array_keys($counts), 500) as $keys) {
            foreach (NguoiLX::query()->whereIn('SoCMT', array_map('strval', $keys))->get(['MaDK', 'SoCMT', 'HoVaTen']) as $hv) {
                $matches[trim($hv->SoCMT)][] = $hv;
            }
        }
        foreach ($rows as &$row) {
            $key = $row['cccd'];
            $found = $matches[$key] ?? [];
            $row['error'] = match (true) {
                ! preg_match('/^[0-9]{12}$/D', $key) => 'CCCD không hợp lệ',
                $counts[$key] > 1 => 'CCCD trùng trong file',
                $row['amount'] === false => 'Mức thu không hợp lệ',
                $row['phone'] !== '' && ! preg_match('/^\+?[0-9]{9,12}$/D', $row['phone']) => 'SĐT không hợp lệ',
                mb_strlen($row['name']) > 150 || str_starts_with($row['name'], '=') => 'Tên người tuyển sinh không hợp lệ',
                $row['phone'].$row['name'].$row['money'] === '' => 'Không có dữ liệu cập nhật',
                ! $found => 'Không tìm thấy CCCD',
                count($found) > 1 => 'CCCD có nhiều mã ĐK',
                default => null,
            };
            $row['ma'] = $row['error'] ? null : $found[0]->MaDK;
            $row['hoTen'] = count($found) === 1 ? $found[0]->HoVaTen : null;
        }

        return $rows;
    }

    public static function danhSachTen(array $rows): array
    {
        return array_unique(array_filter(array_column($rows, 'name'), static fn ($name) =>
            $name !== '' && mb_strlen($name) <= 150 && ! str_starts_with($name, '=')
        ));
    }

    public static function luu(array $rows, bool $allNames): array
    {
        $db = DB::connection(ManhlinhMoto::connection());
        $valid = array_filter($rows, fn ($row) => $row['ma'] !== null);
        foreach (self::doiChieu($valid) as $i => $row) {
            if ($row['ma'] !== $valid[$i]['ma']) {
                throw new InvalidArgumentException('Thông tin CCCD đã thay đổi. Vui lòng đối chiếu lại.');
            }
        }

        $names = self::danhSachTen($allNames ? $rows : $valid);

        return $db->transaction(function () use ($db, $valid, $names) {
            $ids = [];
            $created = 0;
            foreach ($names as $name) {
                $people = $db->table('NguoiTuyenSinh');
                $id = (clone $people)->where('HoTen', $name)->lockForUpdate()->value('Id');
                if ($id === null) {
                    $id = $people->insertGetId(['HoTen' => $name], 'Id');
                    $created++;
                }
                $ids[$name] = $id;
            }
            foreach ($valid as $row) {
                $data = [];
                if ($row['name'] !== '') {
                    $data['NguoiTuyenSinhId'] = $ids[$row['name']];
                }
                if ($row['phone'] !== '') {
                    $data['SDT'] = $row['phone'];
                }
                if ($row['amount'] !== null) {
                    $data['SoTien'] = $row['amount'];
                }
                $db->table('HocVienTuyenSinh')->upsert([['MaDK' => $row['ma']] + $data], ['MaDK'], array_keys($data));
            }

            return [count($valid), $created];
        });
    }
}
