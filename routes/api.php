<?php

use App\Http\Controllers\api\Dashboard;
use App\Http\Controllers\api\AuthController;
use App\Http\Controllers\api\DatasController;
use App\Http\Controllers\api\KeuanganController;
use App\Http\Controllers\api\MobileController;
use App\Http\Controllers\api\TelegramController;
use App\Http\Controllers\api\Users;
use Illuminate\Support\Facades\Route;

Route::post('login', [AuthController::class, 'login']);
Route::post('telegram/webhook', [TelegramController::class, 'webhook']);
// Admin
Route::middleware(['auth:sanctum', 'abilities:admin'])->group(function () {
    // User
    Route::get('admin/userlist', [Users::class, 'userlist']);
    Route::post('admin/createuser', [Users::class, 'createuser']);
    Route::delete('admin/del_user/{id}', [Users::class, 'del_user']);
    Route::put('admin/edit_user', [Users::class, 'edit_user']);
    Route::post('admin/resetpassword', [Users::class, 'resetpassword']);

    // Department
    Route::get('admin/deptlist', [Users::class, 'deptlist']);
    Route::post('admin/createdept', [Users::class, 'createdept']);
    Route::delete('admin/del_dept/{id}', [Users::class, 'del_dept']);
    Route::put('admin/edit_dept', [Users::class, 'edit_dept']);
    Route::get('admin/alldept', [Users::class, 'getAllDept']);

    // Permission
    Route::get('admin/permissionlist', [Users::class, 'permissionlist']);
    Route::get('admin/allpermission', [Users::class, 'getAllPermission']);
    Route::post('admin/createpermit', [Users::class, 'createpermit']);
    Route::put('admin/edit_permit', [Users::class, 'edit_permit']);
    Route::delete('admin/del_permit/{id}', [Users::class, 'del_permit']);

    // Role
    Route::get('admin/rolelist', [Users::class, 'rolelist']);
    Route::post('admin/createrole', [Users::class, 'createrole']);
    Route::put('admin/edit_role', [Users::class, 'edit_role']);
    Route::delete('admin/del_role/{id}', [Users::class, 'del_role']);
    Route::get('admin/allrole', [Users::class, 'getAllRole']);

    // Closing
    Route::get('keuangan/preview_closing', [KeuanganController::class, 'previewClosing']);
    Route::post('keuangan/proses_closing', [KeuanganController::class, 'prosesClosing']);
    Route::get('keuangan/list_beginning', [KeuanganController::class, 'listBeginning']);

    Route::delete('datas/del_warga/{id}', [DatasController::class, 'delWarga']);
    Route::delete('datas/del_anggota_keluarga/{id}', [DatasController::class, 'delAnggotaKeluarga']);
});

// Authenticated User
Route::middleware(['auth:sanctum'])->group(function () {
    Route::get('user/n_info_upd', [Users::class, 'n_info_upd']);
    Route::get('user/c_info_upd', [Users::class, 'c_info_upd']);
    Route::post('user/update-pass', [Users::class, 'update_pass']);

    Route::get('datas/list_warga', [DatasController::class, 'listWarga']);
    Route::get('datas/list_anggota_keluarga', [DatasController::class, 'listAnggotaKeluarga']);
});

// Data Warga
Route::middleware(['auth:sanctum', 'ability:admin,ins_data_warga'])->group(function () {
    Route::post('datas/ins_warga', [DatasController::class, 'insWarga']);
    Route::patch('datas/edt_warga', [DatasController::class, 'edtWarga']);
    Route::patch('datas/edt_anggota_keluarga/{id}', [DatasController::class, 'edtAnggotaKeluarga']);
});

// Keuangan - Iuran Warga
Route::middleware(['auth:sanctum'])->post(
    'keuangan/ins_iuran_warga',
    [KeuanganController::class, 'insIuranWarga']
);

Route::middleware(['auth:sanctum', 'ability:admin,ins_iuran'])->group(function () {
    Route::get('keuangan/list_iuran_warga', [KeuanganController::class, 'listIuranWarga']);
    Route::get('keuangan/detail_iuran_warga', [KeuanganController::class, 'detailIuranWarga']);
    Route::delete('keuangan/del_iuran_warga/{id}', [KeuanganController::class, 'delIuranWarga']);

    Route::post('keuangan/ins_lpj', [KeuanganController::class, 'insLpj']);
    Route::get('keuangan/get_blok', [KeuanganController::class, 'getBlok']);
    Route::get('keuangan/list_lpj', [KeuanganController::class, 'listLpj']);
});

// Public / Guest API
Route::get('dashboard/get_dataDashboard', [Dashboard::class, 'get_dataDashboard']);
Route::get('guest/list_iuran_warga', [KeuanganController::class, 'listIuranWarga']);
Route::get('guest/detail_iuran_warga', [KeuanganController::class, 'detailIuranWarga']);
Route::get('guest/get_blok', [KeuanganController::class, 'getBlok']);

// Mobile API
Route::get('/list_pengurus', [MobileController::class, 'listPengurus']);
Route::get('/list_warga', [MobileController::class, 'listWarga']);
Route::get('/list_iuran_warga', [MobileController::class, 'listIuranWarga']);
Route::get('/list_blok', [MobileController::class, 'listBlok']);
Route::get('/saldo_bulan_ini', [MobileController::class, 'saldoBulanIni']);
