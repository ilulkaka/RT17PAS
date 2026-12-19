<?php

use App\Http\Controllers\api\KeuanganController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Authentication
Route::get('/login', [PageController::class, 'login'])->middleware('guest')->name('login');
Route::get('/logout', [UserController::class, 'logout'])->name('logout');
Route::post('/postlogin', [UserController::class, 'authenticate']);

// Public / Guest Pages
Route::get('/undermaintenance', [PageController::class, 'underMaintenance']);
Route::get('guest', [PageController::class, 'guest']);
Route::get('guest/list_iuran_warga', [PageController::class, 'listIuranWarga']);
Route::get('keuangan/rpt/list_lpj', [PageController::class, 'listLpj']);

// Authenticated Pages
Route::middleware(['auth:sanctum'])->group(function () {
    Route::get('/', [PageController::class, 'home'])->name('home');
    Route::get('/profile', [PageController::class, 'profile']);
});

// Keuangan & Data Warga (Admin & Keuangan)
Route::middleware(['auth:sanctum', 'ability:admin,keuangan'])->group(function () {
    Route::get('datas/list_warga', [PageController::class, 'listWarga']);
    Route::get('keuangan/frm_lpj', [PageController::class, 'frmLpj']);
    Route::get('keuangan/rpt/cetak_lpj/{tgl_awal}/{tgl_akhir}', [KeuanganController::class, 'cetakLpj']);

    Route::get('keuangan/frm_iuran_warga', [PageController::class, 'frmIuranWarga']);
    Route::get('keuangan/pdf_list_iuran/{periode}', [PageController::class, 'pdfListIuran']);
    Route::get('keuangan/closing', [PageController::class, 'closing']);
});

// Admin
Route::middleware(['checkability:admin'])->group(function () {
    Route::get('admin/userlist', [PageController::class, 'userlist'])->name('userlist');
    Route::get('admin/register', [PageController::class, 'register']);
});
