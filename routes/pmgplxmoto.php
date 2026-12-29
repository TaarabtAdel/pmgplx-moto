<?php

use App\Http\Controllers\PMGPLXMOTO\AnhHocVienController;
use App\Http\Controllers\PMGPLXMOTO\DanhSachGiaoVienController;
use App\Http\Controllers\PMGPLXMOTO\DanhSachHocVienController;
use App\Http\Controllers\PMGPLXMOTO\DanhSachKhoaHocController;
use App\Http\Controllers\PMGPLXMOTO\DanhSachLichGiaoVienController;
use App\Http\Controllers\PMGPLXMOTO\DanhSachLichXeTapController;
use App\Http\Controllers\PMGPLXMOTO\DanhSachXeController;
use App\Http\Controllers\PMGPLXMOTO\DoThongTinHocVienController;
use App\Http\Controllers\PMGPLXMOTO\KetQuaDaoTaoBanCuController;
use App\Http\Controllers\PMGPLXMOTO\NhapHocVienTuFileController;
use App\Http\Controllers\PMGPLXMOTOOLD\DanhSachHocVienController as MotoOldDanhSachHocVienController;
use App\Http\Controllers\PMGPLXMOTO\TuyenSinhController;
use Illuminate\Support\Facades\Route;

Route::prefix('pmgplxmoto')->name('pmgplxmoto.')->group(function (): void {
    Route::redirect('/', '/pmgplxmoto/danh-muc/giao-vien');

    Route::get('/danh-muc/giao-vien', [DanhSachGiaoVienController::class, 'index'])
        ->name('dm.giao-vien.index');
    Route::get('/danh-muc/giao-vien/xuat-excel', [DanhSachGiaoVienController::class, 'export'])
        ->name('dm.giao-vien.export');
    Route::post('/danh-muc/giao-vien/gan-xe', [DanhSachGiaoVienController::class, 'ganXe'])
        ->name('dm.giao-vien.gan-xe');

    Route::get('/danh-muc/nguoi-tuyen-sinh', [TuyenSinhController::class, 'index'])
        ->name('dm.nguoi-tuyen-sinh.index');
    Route::post('/danh-muc/nguoi-tuyen-sinh/{id?}', [TuyenSinhController::class, 'save'])
        ->whereNumber('id')->name('dm.nguoi-tuyen-sinh.save');
    Route::delete('/danh-muc/nguoi-tuyen-sinh/{id}', [TuyenSinhController::class, 'destroy'])
        ->whereNumber('id')->name('dm.nguoi-tuyen-sinh.destroy');
    Route::post('/danh-muc/hoc-vien/tuyen-sinh', [TuyenSinhController::class, 'saveHocVien'])
        ->name('dm.hoc-vien.tuyen-sinh');

    Route::get('/danh-muc/hoc-vien', [DanhSachHocVienController::class, 'index'])
        ->name('dm.hoc-vien.index');
    Route::match(['get', 'post'], '/danh-muc/hoc-vien/xuat-excel', [DanhSachHocVienController::class, 'export'])
        ->name('dm.hoc-vien.export');

    Route::prefix('/danh-muc/hoc-vien/do-thong-tin')->name('dm.hoc-vien.do-thong-tin.')->group(function (): void {
        Route::post('/ocr', [DoThongTinHocVienController::class, 'ocr'])
            ->middleware('throttle:30,1')
            ->name('ocr');
        Route::post('/phien', [DoThongTinHocVienController::class, 'taoPhien'])->name('phien.tao');
        Route::get('/phien/{token}', [DoThongTinHocVienController::class, 'xemPhien'])
            ->where('token', '[A-Za-z0-9]{32}')
            ->name('phien.xem');
        Route::get('/tim-hoc-vien', [DoThongTinHocVienController::class, 'timHocVien'])->name('tim-hoc-vien');
        Route::post('/luu', [DoThongTinHocVienController::class, 'luu'])->name('luu');
    });
    Route::get('/danh-muc/hoc-vien/anh', [AnhHocVienController::class, 'show'])
        ->name('dm.hoc-vien.anh');
    Route::get('/danh-muc/hoc-vien/dong-bo', [DanhSachHocVienController::class, 'dongBoForm'])
        ->name('dm.hoc-vien.dong-bo.form');
    Route::post('/danh-muc/hoc-vien/dong-bo', [DanhSachHocVienController::class, 'dongBoStore'])
        ->name('dm.hoc-vien.dong-bo.store');
    Route::post('/danh-muc/hoc-vien/dong-bo/test-mot', [DanhSachHocVienController::class, 'dongBoTestMot'])
        ->name('dm.hoc-vien.dong-bo.test-mot');
    Route::post('/danh-muc/hoc-vien/dong-bo/khoi-phuc', [DanhSachHocVienController::class, 'dongBoKhoiPhuc'])
        ->name('dm.hoc-vien.dong-bo.khoi-phuc');
    Route::post('/danh-muc/hoc-vien/dong-bo-loc', [DanhSachHocVienController::class, 'dongBo'])
        ->name('dm.hoc-vien.dong-bo');

    Route::get('/danh-muc/hoc-vien/cap-nhat-ket-qua-dao-tao-ban-cu', [KetQuaDaoTaoBanCuController::class, 'capNhatForm'])
        ->name('dm.hoc-vien.cap-nhat-kqtb.form');
    Route::post('/danh-muc/hoc-vien/cap-nhat-ket-qua-dao-tao-ban-cu', [KetQuaDaoTaoBanCuController::class, 'capNhatStore'])
        ->name('dm.hoc-vien.cap-nhat-kqtb.store');
    Route::post('/danh-muc/hoc-vien/cap-nhat-ket-qua-dao-tao-ban-cu/copy-tu-moi', [KetQuaDaoTaoBanCuController::class, 'copyFromNew'])
        ->name('dm.hoc-vien.cap-nhat-kqtb.copy-tu-moi');
    Route::get('/danh-muc/hoc-vien/ket-qua-khoa-hoc-ban-cu', [KetQuaDaoTaoBanCuController::class, 'danhSachForm'])
        ->name('dm.hoc-vien.ket-qua-khoa-hoc.form');

    Route::get('/danh-muc/hoc-vien/nhap-tu-file', [NhapHocVienTuFileController::class, 'create'])
        ->name('dm.hoc-vien.nhap-file.create');
    Route::post('/danh-muc/hoc-vien/nhap-tu-file', [NhapHocVienTuFileController::class, 'store'])
        ->name('dm.hoc-vien.nhap-file.store');
    Route::get('/danh-muc/hoc-vien/nhap-tu-file/xem-truoc', [NhapHocVienTuFileController::class, 'preview'])
        ->name('dm.hoc-vien.nhap-file.preview');
    Route::get('/danh-muc/hoc-vien/nhap-tu-file/huy', [NhapHocVienTuFileController::class, 'cancel'])
        ->name('dm.hoc-vien.nhap-file.cancel');

    Route::get('/danh-muc/xe', [DanhSachXeController::class, 'index'])
        ->name('dm.xe.index');
    Route::get('/danh-muc/xe/xuat-excel', [DanhSachXeController::class, 'export'])
        ->name('dm.xe.export');

    Route::get('/danh-muc/khoa-hoc', [DanhSachKhoaHocController::class, 'index'])
        ->name('dm.khoa-hoc.index');

    Route::get('/lich/giao-vien', [DanhSachLichGiaoVienController::class, 'index'])
        ->name('lich.gv.index');
    Route::delete('/lich/giao-vien/theo-khoa', [DanhSachLichGiaoVienController::class, 'destroyTheoKhoa'])
        ->name('lich.gv.destroy-theo-khoa');
    Route::delete('/lich/giao-vien/{maLichLv}', [DanhSachLichGiaoVienController::class, 'destroy'])
        ->whereNumber('maLichLv')
        ->name('lich.gv.destroy');

    Route::get('/lich/xe-tap', [DanhSachLichXeTapController::class, 'index'])
        ->name('lich.xe.index');
    Route::delete('/lich/xe-tap/theo-khoa', [DanhSachLichXeTapController::class, 'destroyTheoKhoa'])
        ->name('lich.xe.destroy-theo-khoa');
    Route::patch('/lich/xe-tap/{maLichSd}', [DanhSachLichXeTapController::class, 'update'])
        ->whereNumber('maLichSd')
        ->name('lich.xe.update');
    Route::delete('/lich/xe-tap/{maLichSd}', [DanhSachLichXeTapController::class, 'destroy'])
        ->whereNumber('maLichSd')
        ->name('lich.xe.destroy');
});

Route::prefix('pmgplxmotoold')->name('pmgplxmotoold.')->group(function (): void {
    Route::redirect('/', '/pmgplxmotoold/danh-muc/hoc-vien');

    Route::get('/danh-muc/hoc-vien', [MotoOldDanhSachHocVienController::class, 'index'])
        ->name('dm.hoc-vien.index');
});
