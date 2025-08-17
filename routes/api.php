<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UserMController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BarangController;
use App\Http\Controllers\LogController;
use App\Http\Controllers\CetakController;
use App\Http\Controllers\KirimController;
use App\Http\Controllers\DataController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\JualController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\HomeController;

// Routes tanpa token (public)
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// GET public
Route::get('/user-m', [UserMController::class, 'index']);
Route::get('/jenisbarang', [DataController::class, 'getJenis']);

// ==================== ROUTE PROTECTED (JWT) ====================
Route::middleware(['auth:api'])->group(function () {
        Route::get('/user-m', [UserMController::class, 'index']);
        Route::get('/barang', [BarangController::class, 'index']);
        Route::get('/barang/masuk', [BarangController::class, 'getBarang']);
        Route::get('/jenisbarang', [BarangController::class, 'getJenisBarang']);
        Route::get('/karyawan', [BarangController::class, 'getKaryawan']);
        Route::get('/distributor', [BarangController::class, 'getDistributor']);
        Route::get('/logdata', [LogController::class, 'log']);
        Route::get('/barangmasuk', [BarangController::class, 'ViewBarangIn']);
        Route::get('/barangmasuk/{id}/detail', [BarangController::class, 'getDetail']);
        Route::get('/export-excel', [CetakController::class, 'exportExcelUniversal']);
        Route::get('/ruangan', [BarangController::class, 'getRuangan']);
        Route::get('/ruangan/pengirim', [BarangController::class, 'getRuanganPengirim']);
        Route::get('/ruangan/penerima', [BarangController::class, 'getRuanganPenerima']);
        Route::get('/barang-by-ruang/{ruangan}', [KirimController::class, 'getBarangByRuangan']);
        Route::get('/ruangkirim', [KirimController::class, 'getRuangan']);
        Route::get('/jenisbarang', [DataController::class, 'getJenis']);
        Route::get('/departemen', [DataController::class, 'getDepartemen']);
        Route::get('/satuan', [DataController::class, 'getSatuan']);
        Route::get('/ruanganorder', [OrderController::class, 'getRuangan']);
        Route::get('/karyawanorder', [OrderController::class, 'getKaryawan']);
        Route::get('/barangorder-by-ruang/{id}', [OrderController::class, 'getBarangByRuang']);
        Route::get('/order', [OrderController::class, 'index']);
        Route::get('/order/{id}/detail', [OrderController::class, 'detail']);
        Route::get('/order/{id}/detailEdit', [OrderController::class, 'detailEdit']);
        Route::get('/order/{id}', [OrderController::class, 'show']);
        Route::get('/order/{id}/pengirim', [OrderController::class, 'getPengirim']);
        Route::get('/pending', [OrderController::class, 'Pending']);
        Route::get('/metodebayar', [BarangController::class, 'getMetode']);
        Route::get('/laporantransaksi', [LaporanController::class, 'getJualData']);
        Route::get('/detailjual', [LaporanController::class, 'getDetailJual']);
        Route::get('/metode', [JualController::class, 'getMetode']);
        Route::get('/kasir', [JualController::class, 'getKasir']);
        Route::get('/laporanbarang', [LaporanController::class, 'getJualBarang']);
        Route::get('/laporankasir', [LaporanController::class, 'getJualKasir']);
        Route::get('/barangwarning', [LaporanController::class, 'getBarangWarning']);
        Route::get('/topbarang', [HomeController::class, 'TopBarang']);
        Route::get('/getPembelian', [HomeController::class, 'getPembelian']);
        Route::get('/getPenjualan', [HomeController::class, 'getPenjualan']);

        //POST
        Route::post('/barang', [DataController::class, 'storeBarang']);
        Route::post('/barang/masuk', [BarangController::class, 'simpanBarangMasuk']);
        Route::post('/kirim', [KirimController::class,'store']);
        Route::post('/jenisbarang', [DataController::class, 'storeJenis']);
        Route::post('/ruangan', [DataController::class, 'storeRuangan']);
        Route::post('/departemen', [DataController::class, 'storeDepartemen']);
        Route::post('/satuan', [DataController::class, 'storeSatuan']);
        Route::post('/order', [OrderController::class, 'store']);
        Route::post('/order/konfirmasi', [OrderController::class, 'konfirmasi']);
        Route::post('/penjualan', [JualController::class, 'store']);
        Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth:api');


        // PUT
        Route::put('/barang/{id}', [BarangController::class, 'update']);
        Route::put('/order/{id}/kirim', [OrderController::class, 'kirim']);
        Route::put('/order/{id}', [OrderController::class, 'update']); 

        // DELETE
        Route::delete('/barang/{id}', [BarangController::class, 'destroy']);
        Route::delete('/barangmasuk/{id}', [BarangController::class, 'destroybarangmasuk']);

        // GET BARANG

        Route::get('/stock-barang', [KirimController::class, 'getStockBarang']);
});
