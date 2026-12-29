<?php

use App\Http\Controllers\DaoTao\LayThongTinHocVienTuCccdController;
use App\Http\Controllers\DaoTao\NhapXmlBienBanTongHopController;
use App\Http\Controllers\DaoTao\NhapTuyenSinhController;
use Illuminate\Support\Facades\Route;

Route::prefix('daotao')->name('daotao.')->group(function () {
    Route::prefix('phong-dao-tao')->name('pdt.')->group(function () {
        Route::get('/cong-cu-nhap/cap-nhat-tuyen-sinh', [NhapTuyenSinhController::class, 'index'])
            ->name('cong-cu-nhap.cap-nhat-tuyen-sinh');
        Route::post('/cong-cu-nhap/cap-nhat-tuyen-sinh', [NhapTuyenSinhController::class, 'preview'])
            ->name('cong-cu-nhap.cap-nhat-tuyen-sinh.preview');
        Route::post('/cong-cu-nhap/cap-nhat-tuyen-sinh/luu', [NhapTuyenSinhController::class, 'store'])
            ->name('cong-cu-nhap.cap-nhat-tuyen-sinh.store');

        Route::get('/cong-cu-nhap/nhap-xml-bien-ban', [NhapXmlBienBanTongHopController::class, 'create'])
            ->name('cong-cu-nhap.nhap-xml-bien-ban');
        Route::post('/cong-cu-nhap/nhap-xml-bien-ban', [NhapXmlBienBanTongHopController::class, 'store'])
            ->name('cong-cu-nhap.nhap-xml-bien-ban.store');
        Route::post('/cong-cu-nhap/nhap-xml-bien-ban/xuat-tong/bat-dau', [NhapXmlBienBanTongHopController::class, 'exportTongStart'])
            ->name('cong-cu-nhap.nhap-xml-bien-ban.export-tong.start');
        Route::post('/cong-cu-nhap/nhap-xml-bien-ban/xuat-tong/add', [NhapXmlBienBanTongHopController::class, 'exportTongAdd'])
            ->name('cong-cu-nhap.nhap-xml-bien-ban.export-tong.add');
        Route::post('/cong-cu-nhap/nhap-xml-bien-ban/xuat-tong/pdf-step', [NhapXmlBienBanTongHopController::class, 'exportTongPdfStep'])
            ->name('cong-cu-nhap.nhap-xml-bien-ban.export-tong.pdf-step');
        Route::get('/cong-cu-nhap/nhap-xml-bien-ban/xuat-tong/tai/{job}', [NhapXmlBienBanTongHopController::class, 'exportTongDownload'])
            ->where('job', '[0-9a-fA-F-]{36}')
            ->name('cong-cu-nhap.nhap-xml-bien-ban.export-tong.download');
        Route::get('/cong-cu-nhap/nhap-xml-bien-ban/{id}/xuat', [NhapXmlBienBanTongHopController::class, 'export'])
            ->whereNumber('id')
            ->name('cong-cu-nhap.nhap-xml-bien-ban.export');

        Route::get('/cong-cu-nhap/lay-thong-tin-hoc-vien', [LayThongTinHocVienTuCccdController::class, 'create'])
            ->name('cong-cu-nhap.lay-thong-tin-hoc-vien');
        Route::post('/cong-cu-nhap/lay-thong-tin-hoc-vien', [LayThongTinHocVienTuCccdController::class, 'store'])
            ->name('cong-cu-nhap.lay-thong-tin-hoc-vien.store');
        Route::get('/cong-cu-nhap/lay-thong-tin-hoc-vien/xem-truoc', [LayThongTinHocVienTuCccdController::class, 'preview'])
            ->name('cong-cu-nhap.lay-thong-tin-hoc-vien.preview');
        Route::get('/cong-cu-nhap/lay-thong-tin-hoc-vien/xuat', [LayThongTinHocVienTuCccdController::class, 'export'])
            ->name('cong-cu-nhap.lay-thong-tin-hoc-vien.export');
        Route::get('/cong-cu-nhap/lay-thong-tin-hoc-vien/huy', [LayThongTinHocVienTuCccdController::class, 'cancel'])
            ->name('cong-cu-nhap.lay-thong-tin-hoc-vien.cancel');
    });
});