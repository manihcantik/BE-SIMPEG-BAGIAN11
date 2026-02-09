<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;

use App\Http\Controllers\Api\SuperAdmin\ManajemenAkses\RoleController;
use App\Http\Controllers\Api\SuperAdmin\ManajemenAkses\UserController;
use App\Http\Controllers\Api\SuperAdmin\ManajemenAdmin\ManajemenAdminController;
use App\Http\Controllers\Api\SuperAdmin\Reference\ReferenceController; 
use App\Http\Controllers\Api\SuperAdmin\StrukturOrganisasi\UnitKerjaController;
use App\Http\Controllers\Api\SuperAdmin\StrukturJabatan\JabatanController;
use App\Http\Controllers\Api\SuperAdmin\ManajemenDataPegawai\ProfilePegawaiController;
use App\Http\Controllers\Api\SuperAdmin\ManajemenDataPegawai\RiwayatPendidikanPegawaiController;
use App\Http\Controllers\Api\SuperAdmin\ManajemenDataPegawai\RiwayatJabatanPegawaiController;
use App\Http\Controllers\Api\SuperAdmin\ManajemenDataPegawai\KeluargaController;
use App\Http\Controllers\Api\SuperAdmin\DashboardController;
use App\Http\Controllers\Api\SuperAdmin\ManajemenTugasTambahan\TugasTambahanController;
use App\Http\Controllers\Api\SuperAdmin\ManajemenDataPegawai\RiwayatTugasTambahanController;


// admin
use App\Http\Controllers\Api\SuperAdmin\ManajemenDataPegawai\ProfilePegawaiController as AdminProfilePegawaiController;
use App\Http\Controllers\Api\SuperAdmin\ManajemenDataPegawai\RiwayatPendidikanPegawaiController as AdminRiwayatPendidikanPegawaiController;
use App\Http\Controllers\Api\SuperAdmin\ManajemenDataPegawai\RiwayatJabatanPegawaiController as AdminRiwayatJabatanPegawaiController;
use App\Http\Controllers\Api\SuperAdmin\ManajemenDataPegawai\KeluargaController as AdminKeluargaController;
use App\Http\Controllers\Api\SuperAdmin\ManajemenDataPegawai\RiwayatTugasTambahanController as AdminRiwayatTugasTambahanController;
use App\Http\Controllers\Api\Admin\DashboardAdminController;


// pegawai
use App\Http\Controllers\Api\Pegawai\Profile\UmumController;
use App\Http\Controllers\Api\Pegawai\Profile\AlamatController;
use App\Http\Controllers\Api\Pegawai\Profile\PekerjaanController;
use App\Http\Controllers\Api\Pegawai\Pendidikan\RiwayatPendidikanController;
use App\Http\Controllers\Api\Pegawai\Keluarga\KeluargaController as PegawaiKeluargaController;
use App\Http\Controllers\Api\Pegawai\Jabatan\RiwayatJabatanController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// ===========================
// PUBLIC
// ===========================
Route::post('/login', [AuthController::class, 'login']);

// ===========================
// PROTECTED (AUTH)
// ===========================
Route::middleware('auth:sanctum')->group(function () {

    // =======================
    // AUTH
    // =======================
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/dashboard', [AuthController::class, 'dashboard']);

    // =======================
    // SUPER ADMIN
    // =======================
    Route::prefix('super-admin')
        ->middleware('role:super_admin')
        ->group(function () {

        
            // ===================
            // DASHBOARD 
            // ===================
            Route::get('dashboard', [DashboardController::class, 'index']);

            // ===================
            // REFERENCE DATA (Read-Only)
            // ===================
            Route::prefix('reference')->group(function () {
                Route::get('/roles', [ReferenceController::class, 'roles']);
                Route::get('/agama', [ReferenceController::class, 'agama']);
                Route::get('/pendidikan', [ReferenceController::class, 'pendidikan']);
                Route::get('/status-kawin', [ReferenceController::class, 'statusKawin']);
                Route::get('/golongan-darah', [ReferenceController::class, 'golonganDarah']);
                Route::get('/jenis-jabatan', [ReferenceController::class, 'jenisJabatan']);
                Route::get('/golongan', [ReferenceController::class, 'golongan']);
                Route::get('/pangkat', [ReferenceController::class, 'pangkat']);
                Route::get('/tipe-dokumen', [ReferenceController::class, 'tipeDokumen']);
                Route::get('/jenis-pegawai', [ReferenceController::class, 'jenisPegawai']);
                Route::get('/status-kepegawaian', [ReferenceController::class, 'statusKepegawaian']);
                Route::get('/jenis-cuti', [ReferenceController::class, 'jenisCuti']);
            });

            // ===================
            // MANAJEMEN USER
            // ===================
            Route::get('users', [UserController::class, 'index']);
            Route::get('users/{id}', [UserController::class, 'show']);
            Route::post('users', [UserController::class, 'store']);
            Route::post('admin-users', [UserController::class, 'storeAdmin']);
            Route::put('users/{id}', [UserController::class, 'update']);
            Route::delete('users/{id}', [UserController::class, 'destroy']);
            Route::post('users/{id}/reset-password', [UserController::class, 'resetPassword']);
            Route::patch('users/{id}/toggle-active', [UserController::class, 'toggleActive']);

            // ===================
            // MANAJEMEN ADMIN
            // ===================
            Route::get('manajemen-admin', [ManajemenAdminController::class, 'index']);
            Route::get('manajemen-admin/{id}', [ManajemenAdminController::class, 'show']);
            Route::put('manajemen-admin/{id}', [ManajemenAdminController::class, 'update']);
            Route::delete('manajemen-admin/{id}', [ManajemenAdminController::class, 'destroy']);
            Route::post('manajemen-admin/{id}/restore', [ManajemenAdminController::class, 'restore']);

            // ===================
            // MASTER UNIT KERJA
            // ===================
            Route::get('unit-kerja', [UnitKerjaController::class, 'index']);
            Route::post('unit-kerja', [UnitKerjaController::class, 'store']);
            Route::get('unit-kerja/{id}', [UnitKerjaController::class, 'show']);
            Route::put('unit-kerja/{id}', [UnitKerjaController::class, 'update']);
            Route::delete('unit-kerja/{id}', [UnitKerjaController::class, 'destroy']);

            // ===================
            // JABATAN
            // ===================
            Route::get('jabatan', [JabatanController::class, 'index']);
            Route::post('jabatan', [JabatanController::class, 'store']);
            Route::get('jabatan/{id}', [JabatanController::class, 'show']);
            Route::put('jabatan/{id}', [JabatanController::class, 'update']);
            Route::delete('jabatan/{id}', [JabatanController::class, 'destroy']);

            // ===================
            // MANAJEMEN PROFILE PEGAWAI
            // ===================
            Route::get('profile-pegawai', [ProfilePegawaiController::class, 'index']);
            Route::get('profile-pegawai/{id}', [ProfilePegawaiController::class, 'show']);
            Route::post('profile-pegawai', [ProfilePegawaiController::class, 'store']);
            Route::put('profile-pegawai/{id}', [ProfilePegawaiController::class, 'update']);
            Route::delete('profile-pegawai/{id}', [ProfilePegawaiController::class, 'destroy']);

            // ===================
            // MANAJEMEN RIWAYAT PENDIDIKAN
            // ===================
            Route::get('riwayat-pendidikan', [RiwayatPendidikanPegawaiController::class, 'index']);
            Route::get('riwayat-pendidikan/{id}', [RiwayatPendidikanPegawaiController::class, 'show']);
            Route::post('riwayat-pendidikan', [RiwayatPendidikanPegawaiController::class, 'store']);
            Route::put('riwayat-pendidikan/{id}', [RiwayatPendidikanPegawaiController::class, 'update']);
            Route::delete('riwayat-pendidikan/{id}', [RiwayatPendidikanPegawaiController::class, 'destroy']);

            // Dokumen Riwayat Pendidikan
            Route::post('riwayat-pendidikan/{id}/dokumen', [RiwayatPendidikanPegawaiController::class, 'uploadDokumen']);
            Route::get('riwayat-pendidikan/{id}/dokumen', [RiwayatPendidikanPegawaiController::class, 'listDokumen']);
            Route::delete('riwayat-pendidikan/{id}/dokumen/{dokumenId}', [RiwayatPendidikanPegawaiController::class, 'deleteDokumen']);

            // ===================
            // MANAJEMEN RIWAYAT JABATAN
            // ===================
            Route::get('riwayat-jabatan', [RiwayatJabatanPegawaiController::class, 'index']);
            Route::get('riwayat-jabatan/{id}', [RiwayatJabatanPegawaiController::class, 'show']);
            Route::post('riwayat-jabatan', [RiwayatJabatanPegawaiController::class, 'store']);
            Route::put('riwayat-jabatan/{id}', [RiwayatJabatanPegawaiController::class, 'update']);
            Route::delete('riwayat-jabatan/{id}', [RiwayatJabatanPegawaiController::class, 'destroy']);

            // Aktivasi/Deaktivasi Jabatan
            Route::put('riwayat-jabatan/{id}/activate', [RiwayatJabatanPegawaiController::class, 'activate']);
            Route::put('riwayat-jabatan/{id}/deactivate', [RiwayatJabatanPegawaiController::class, 'deactivate']);

            // Dokumen Riwayat Jabatan
            Route::post('riwayat-jabatan/{id}/dokumen', [RiwayatJabatanPegawaiController::class, 'uploadDokumen']);
            Route::get('riwayat-jabatan/{id}/dokumen', [RiwayatJabatanPegawaiController::class, 'listDokumen']);
            Route::delete('riwayat-jabatan/{id}/dokumen/{dokumenId}', [RiwayatJabatanPegawaiController::class, 'deleteDokumen']);

            // ===================
            // MANAJEMEN KELUARGA
            // ===================
            Route::get('keluarga', [KeluargaController::class, 'index']);
            Route::get('keluarga/{id}', [KeluargaController::class, 'show']);
            Route::post('keluarga', [KeluargaController::class, 'store']);
            Route::put('keluarga/{id}', [KeluargaController::class, 'update']);
            Route::delete('keluarga/{id}', [KeluargaController::class, 'destroy']);

            // Dokumen Keluarga
            Route::post('keluarga/{keluargaId}/dokumen', [KeluargaController::class, 'uploadDokumen']);
            Route::get('keluarga/{keluargaId}/dokumen', [KeluargaController::class, 'listDokumen']);
            Route::delete('keluarga/{keluargaId}/dokumen/{dokumenId}', [KeluargaController::class, 'deleteDokumen']);

            // ===================
            // TUGAS TAMBAHAN
            // ===================
            Route::get('tugas-tambahan', [TugasTambahanController::class, 'index']);
            Route::post('tugas-tambahan', [TugasTambahanController::class, 'store']);
            Route::get('tugas-tambahan/{id}', [TugasTambahanController::class, 'show']);
            Route::put('tugas-tambahan/{id}', [TugasTambahanController::class, 'update']);
            Route::delete('tugas-tambahan/{id}', [TugasTambahanController::class, 'destroy']);

            // ===================
            // RIWAYAT TUGAS TAMBAHAN
            // ===================
            Route::get('riwayat-tugas-tambahan', [RiwayatTugasTambahanController::class, 'index']);
            Route::post('riwayat-tugas-tambahan', [RiwayatTugasTambahanController::class, 'store']);
            Route::get('riwayat-tugas-tambahan/{id}', [RiwayatTugasTambahanController::class, 'show']);
            Route::put('riwayat-tugas-tambahan/{id}', [RiwayatTugasTambahanController::class, 'update']);
            Route::delete('riwayat-tugas-tambahan/{id}', [RiwayatTugasTambahanController::class, 'destroy']);
            Route::get('riwayat-tugas-tambahan/riwayat-jabatan/{riwayatJabatanId}', [RiwayatTugasTambahanController::class, 'byRiwayatJabatan']);
            Route::get('riwayat-tugas-tambahan/tugas-tambahan/{tugasTambahanId}', [RiwayatTugasTambahanController::class, 'byTugasTambahan']);

            
            
    });

    // =======================
    // ADMIN (Sibling Group)
    // =======================
    Route::prefix('admin')
        ->middleware('role:admin')
        ->group(function () {

            // Dashboard
            Route::get('/dashboard', [DashboardAdminController::class, 'index']);
            Route::get('/dashboard/statistik-ringkas', [DashboardAdminController::class, 'statistikRingkas']);
            

            // ===================
            // MANAJEMEN PROFILE PEGAWAI
            // ===================
            Route::get('profile-pegawai', [AdminProfilePegawaiController::class, 'index']);
            Route::get('profile-pegawai/{id}', [AdminProfilePegawaiController::class, 'show']);
            
            // ===================
            // MANAJEMEN RIWAYAT PENDIDIKAN
            // ===================
            Route::get('riwayat-pendidikan', [AdminRiwayatPendidikanPegawaiController::class, 'index']);
            Route::get('riwayat-pendidikan/{id}', [AdminRiwayatPendidikanPegawaiController::class, 'show']);
            
            // Dokumen Riwayat Pendidikan
            Route::post('riwayat-pendidikan/{id}/dokumen', [AdminRiwayatPendidikanPegawaiController::class, 'uploadDokumen']);
            Route::get('riwayat-pendidikan/{id}/dokumen', [AdminRiwayatPendidikanPegawaiController::class, 'listDokumen']);
            Route::delete('riwayat-pendidikan/{id}/dokumen/{dokumenId}', [AdminRiwayatPendidikanPegawaiController::class, 'deleteDokumen']);

            // ===================
            // MANAJEMEN RIWAYAT JABATAN
            // ===================
            Route::get('riwayat-jabatan', [AdminRiwayatJabatanPegawaiController::class, 'index']);
            Route::get('riwayat-jabatan/{id}', [AdminRiwayatJabatanPegawaiController::class, 'show']);
            
            // Dokumen Riwayat Jabatan
            Route::get('riwayat-jabatan/{id}/dokumen', [AdminRiwayatJabatanPegawaiController::class, 'listDokumen']);
            
            // ===================
            // MANAJEMEN KELUARGA
            // ===================
            Route::get('keluarga', [AdminKeluargaController::class, 'index']);
            Route::get('keluarga/{id}', [AdminKeluargaController::class, 'show']);
          
            // Dokumen Keluarga
            Route::post('keluarga/{keluargaId}/dokumen', [AdminKeluargaController::class, 'uploadDokumen']);
            Route::get('keluarga/{keluargaId}/dokumen', [AdminKeluargaController::class, 'listDokumen']);
            Route::delete('keluarga/{keluargaId}/dokumen/{dokumenId}', [AdminKeluargaController::class, 'deleteDokumen']);

            // ===================
            // RIWAYAT TUGAS TAMBAHAN
            // ===================
            Route::get('riwayat-tugas-tambahan', [AdminRiwayatTugasTambahanController::class, 'index']);
            Route::post('riwayat-tugas-tambahan', [AdminRiwayatTugasTambahanController::class, 'store']);
            Route::get('riwayat-tugas-tambahan/{id}', [AdminRiwayatTugasTambahanController::class, 'show']);
            Route::put('riwayat-tugas-tambahan/{id}', [AdminRiwayatTugasTambahanController::class, 'update']);
            Route::delete('riwayat-tugas-tambahan/{id}', [AdminRiwayatTugasTambahanController::class, 'destroy']);
            Route::get('riwayat-tugas-tambahan/riwayat-jabatan/{riwayatJabatanId}', [AdminRiwayatTugasTambahanController::class, 'byRiwayatJabatan']);
            Route::get('riwayat-tugas-tambahan/tugas-tambahan/{tugasTambahanId}', [AdminRiwayatTugasTambahanController::class, 'byTugasTambahan']);

            

            
        });

    // =======================
    // PEGAWAI (Sibling Group)
    // =======================
    Route::prefix('pegawai')
        ->middleware('role:pegawai')
        ->group(function () {

            // =======================
            // PROFIL UMUM
            // =======================
            Route::get('profile/umum/{id}', [UmumController::class, 'show']);
            Route::put('profile/umum/{id}', [UmumController::class, 'update']);

            // =======================
            // ALAMAT PROFIL
            // =======================
            Route::get('profile/alamat/{id}', [AlamatController::class, 'show']);
            Route::put('profile/alamat/{id}', [AlamatController::class, 'update']);

            // =======================
            // DATA PEKERJAAN
            // =======================
            Route::get('profile/pekerjaan/{id}', [PekerjaanController::class, 'show']);

           
            // =======================
            // DATA PENDIDIKAN
            // =======================
            Route::get('profile/pendidikan/{id}', [RiwayatPendidikanController::class, 'index']);
            Route::post('profile/pendidikan/{id}', [RiwayatPendidikanController::class, 'store']);
            Route::get('profile/pendidikan/{id}/{pendidikanId}', [RiwayatPendidikanController::class, 'show']);
            Route::put('profile/pendidikan/{id}/{pendidikanId}', [RiwayatPendidikanController::class, 'update']);
            Route::delete('profile/pendidikan/{id}/{pendidikanId}', [RiwayatPendidikanController::class, 'destroy']);

            //  DOKUMEN PENDIDIKAN 
            Route::post('pendidikan/{riwayatPendidikanId}/dokumen', [RiwayatPendidikanController::class, 'uploadDokumen']);
            Route::get('pendidikan/{riwayatPendidikanId}/dokumen', [RiwayatPendidikanController::class, 'listDokumen']);
            Route::delete('pendidikan/{riwayatPendidikanId}/dokumen/{dokumenId}', [RiwayatPendidikanController::class, 'deleteDokumen']);
            Route::get('pendidikan/dokumen/{dokumenId}/download', [RiwayatPendidikanController::class, 'downloadDokumen']);
            Route::get('pendidikan/dokumen/{dokumenId}', [RiwayatPendidikanController::class, 'showDokumen']);
            
            // =======================
            // DATA KELUARGA
            // =======================
            Route::get('profile/keluarga/{id}', [PegawaiKeluargaController::class, 'index']);
            Route::post('profile/keluarga/{id}', [PegawaiKeluargaController::class, 'store']);
            Route::get('profile/keluarga/{id}/{keluargaId}', [PegawaiKeluargaController::class, 'show']);
            Route::put('profile/keluarga/{id}/{keluargaId}', [PegawaiKeluargaController::class, 'update']);
            Route::delete('profile/keluarga/{id}/{keluargaId}', [PegawaiKeluargaController::class, 'destroy']);

            // Dokumen Keluarga
            Route::post('keluarga/{keluargaId}/dokumen',        [PegawaiKeluargaController::class, 'uploadDokumen']);
            Route::get('keluarga/{keluargaId}/dokumen',         [PegawaiKeluargaController::class, 'listDokumen']);
            Route::delete('keluarga/{keluargaId}/dokumen/{dokumenId}', [PegawaiKeluargaController::class, 'deleteDokumen']);
            Route::get('keluarga/dokumen/{dokumenId}/download', [PegawaiKeluargaController::class, 'downloadDokumen']);

            // =======================
            // DATA RIWAYAT JABATAN (BARU!)
            // =======================
            Route::get('profile/riwayat-jabatan/{id}', [RiwayatJabatanController::class, 'index']);
            Route::get('profile/riwayat-jabatan/{id}/{riwayatJabatanId}', [RiwayatJabatanController::class, 'show']);
            Route::get('profile/riwayat-jabatan/{id}/aktif', [RiwayatJabatanController::class, 'jabatanAktif']);
            Route::get('profile/riwayat-jabatan/{id}/unit-kerja/{unitKerjaId}', [RiwayatJabatanController::class, 'byUnitKerja']);
            Route::get('profile/riwayat-jabatan/{id}/statistik', [RiwayatJabatanController::class, 'statistik']);
    
        });
});