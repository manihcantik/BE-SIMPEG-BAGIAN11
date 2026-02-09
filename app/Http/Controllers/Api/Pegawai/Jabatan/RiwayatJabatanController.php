<?php

namespace App\Http\Controllers\Api\Pegawai\Jabatan;

use App\Http\Controllers\Controller;
use App\Models\Profile;
use App\Models\RiwayatJabatan;
use App\Models\Jabatan;
use App\Models\UnitKerja;
use App\Models\Pangkat;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class RiwayatJabatanController extends Controller
{
    /**
     * Otorisasi akses pegawai ke data profile (READ-ONLY)
     */
    private function authorizePegawaiAccess($profileId): Profile
    {
        $user = Auth::user();

        if (! $user) {
            return response()->json(['success' => false, 'message' => 'Tidak terotentikasi.'], 401)->throwResponse();
        }
        
        // Hanya role_id = 3 (pegawai) yang boleh akses
        if ((int) $user->role_id !== 3) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak. Hanya pegawai yang dapat melihat riwayat jabatan.'], 403)->throwResponse();
        }
        
        if (! $user->profile_id) {
            return response()->json(['success' => false, 'message' => 'Profil pegawai belum tersedia.'], 403)->throwResponse();
        }

        $profile = Profile::find($profileId);

        if (! $profile) {
            return response()->json(['success' => false, 'message' => 'Profil tidak ditemukan.'], 404)->throwResponse();
        }
        
        // Pastikan pegawai hanya akses datanya sendiri
        if ((int) $profile->id !== (int) $user->profile_id) {
            return response()->json([
                'success' => false,
                'message' => 'Hanya boleh melihat riwayat jabatan Anda sendiri.',
                'your_profile_id' => $user->profile_id,
                'requested_profile_id' => $profileId
            ], 403)->throwResponse();
        }

        return $profile;
    }

    /*
    |--------------------------------------------------------------------------
    | RIWAYAT JABATAN - INDEX (LIST SEMUA) - READ ONLY
    |--------------------------------------------------------------------------
    */

    public function index($profileId): JsonResponse
    {
        try {
            $profile = $this->authorizePegawaiAccess($profileId);

            $riwayat = RiwayatJabatan::select(
                'riwayat_jabatan.id',
                'riwayat_jabatan.profile_id',
                'riwayat_jabatan.jabatan_id',
                'riwayat_jabatan.unit_kerja_id',
                'riwayat_jabatan.pangkat_id',
                'riwayat_jabatan.bidang_studi',
                'riwayat_jabatan.keterangan_jabatan',
                'riwayat_jabatan.is_diperbantukan',
                'riwayat_jabatan.keterangan_diperbantukan',
                'riwayat_jabatan.tunjangan_jabatan',
                'riwayat_jabatan.no_sk',
                'riwayat_jabatan.tanggal_sk',
                'riwayat_jabatan.tmt_jabatan',
                'riwayat_jabatan.tmt_selesai',
                'riwayat_jabatan.is_aktif',
                'riwayat_jabatan.created_at',
                'riwayat_jabatan.updated_at',
                'jabatan.nama_jabatan',
                'unit_kerja.nama_unit',
                'pangkat.nama_pangkat'
            )
            ->join('jabatan', 'riwayat_jabatan.jabatan_id', '=', 'jabatan.id')
            ->leftJoin('unit_kerja', 'riwayat_jabatan.unit_kerja_id', '=', 'unit_kerja.id')
            ->leftJoin('pangkat', 'riwayat_jabatan.pangkat_id', '=', 'pangkat.id')
            ->where('riwayat_jabatan.profile_id', $profile->id)
            ->whereNull('riwayat_jabatan.deleted_at')
            ->orderBy('riwayat_jabatan.tmt_jabatan', 'desc')
            ->orderBy('riwayat_jabatan.created_at', 'desc')
            ->get();

            return response()->json([
                'success' => true,
                'data' => $riwayat
            ], 200);

        } catch (\Exception $e) {
            Log::error('Pegawai Riwayat Jabatan Index Error:', [
                'profile_id' => $profileId,
                'user_id' => Auth::id() ?? 'unknown',
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengambil data riwayat jabatan.',
                'debug' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | RIWAYAT JABATAN - SHOW (DETAIL SATU DATA) - READ ONLY
    |--------------------------------------------------------------------------
    */

    public function show($profileId, $id): JsonResponse
    {
        try {
            $profile = $this->authorizePegawaiAccess($profileId);

            $riwayat = RiwayatJabatan::select(
                'riwayat_jabatan.*',
                'jabatan.nama_jabatan',
                'unit_kerja.nama_unit',
                'pangkat.nama_pangkat'
            )
            ->join('jabatan', 'riwayat_jabatan.jabatan_id', '=', 'jabatan.id')
            ->leftJoin('unit_kerja', 'riwayat_jabatan.unit_kerja_id', '=', 'unit_kerja.id')
            ->leftJoin('pangkat', 'riwayat_jabatan.pangkat_id', '=', 'pangkat.id')
            ->where('riwayat_jabatan.profile_id', $profile->id)
            ->where('riwayat_jabatan.id', $id)
            ->whereNull('riwayat_jabatan.deleted_at')
            ->first();

            if (! $riwayat) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data riwayat jabatan tidak ditemukan atau telah dihapus.'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => $riwayat
            ], 200);

        } catch (\Exception $e) {
            Log::error('Pegawai Riwayat Jabatan Show Error:', [
                'profile_id' => $profileId,
                'riwayat_id' => $id,
                'user_id' => Auth::id() ?? 'unknown',
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengambil detail riwayat jabatan.',
                'debug' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | RIWAYAT JABATAN - JABATAN AKTIF SAAT INI - READ ONLY
    |--------------------------------------------------------------------------
    */

    public function jabatanAktif($profileId): JsonResponse
    {
        try {
            $profile = $this->authorizePegawaiAccess($profileId);

            $riwayat = RiwayatJabatan::select(
                'riwayat_jabatan.*',
                'jabatan.nama_jabatan',
                'unit_kerja.nama_unit',
                'pangkat.nama_pangkat'
            )
            ->join('jabatan', 'riwayat_jabatan.jabatan_id', '=', 'jabatan.id')
            ->leftJoin('unit_kerja', 'riwayat_jabatan.unit_kerja_id', '=', 'unit_kerja.id')
            ->leftJoin('pangkat', 'riwayat_jabatan.pangkat_id', '=', 'pangkat.id')
            ->where('riwayat_jabatan.profile_id', $profile->id)
            ->where('riwayat_jabatan.is_aktif', true)
            ->whereNull('riwayat_jabatan.deleted_at')
            ->first();

            if (! $riwayat) {
                return response()->json([
                    'success' => false,
                    'message' => 'Belum ada jabatan aktif tercatat.'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => $riwayat
            ], 200);

        } catch (\Exception $e) {
            Log::error('Pegawai Riwayat Jabatan Aktif Error:', [
                'profile_id' => $profileId,
                'user_id' => Auth::id() ?? 'unknown',
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengambil jabatan aktif.',
                'debug' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | RIWAYAT JABATAN - RIWAYAT BERDASARKAN UNIT KERJA - READ ONLY
    |--------------------------------------------------------------------------
    */

    public function byUnitKerja($profileId, $unitKerjaId): JsonResponse
    {
        try {
            $profile = $this->authorizePegawaiAccess($profileId);

            $riwayat = RiwayatJabatan::select(
                'riwayat_jabatan.*',
                'jabatan.nama_jabatan',
                'unit_kerja.nama_unit',
                'pangkat.nama_pangkat'
            )
            ->join('jabatan', 'riwayat_jabatan.jabatan_id', '=', 'jabatan.id')
            ->leftJoin('unit_kerja', 'riwayat_jabatan.unit_kerja_id', '=', 'unit_kerja.id')
            ->leftJoin('pangkat', 'riwayat_jabatan.pangkat_id', '=', 'pangkat.id')
            ->where('riwayat_jabatan.profile_id', $profile->id)
            ->where('riwayat_jabatan.unit_kerja_id', $unitKerjaId)
            ->whereNull('riwayat_jabatan.deleted_at')
            ->orderBy('riwayat_jabatan.tmt_jabatan', 'desc')
            ->get();

            return response()->json([
                'success' => true,
                'data' => $riwayat
            ], 200);

        } catch (\Exception $e) {
            Log::error('Pegawai Riwayat Jabatan by Unit Kerja Error:', [
                'profile_id' => $profileId,
                'unit_kerja_id' => $unitKerjaId,
                'user_id' => Auth::id() ?? 'unknown',
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengambil riwayat jabatan per unit kerja.',
                'debug' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | RIWAYAT JABATAN - STATISTIK RINGKAS - READ ONLY
    |--------------------------------------------------------------------------
    */

    public function statistik($profileId): JsonResponse
    {
        try {
            $profile = $this->authorizePegawaiAccess($profileId);

            $totalJabatan = RiwayatJabatan::where('profile_id', $profile->id)
                ->whereNull('deleted_at')
                ->count();

            $jabatanAktif = RiwayatJabatan::where('profile_id', $profile->id)
                ->where('is_aktif', true)
                ->whereNull('deleted_at')
                ->with(['jabatan', 'unitKerja', 'pangkat'])
                ->first();

            $jabatanDiperbantukan = RiwayatJabatan::where('profile_id', $profile->id)
                ->where('is_diperbantukan', true)
                ->whereNull('deleted_at')
                ->count();

            $unitKerjaBerbeda = RiwayatJabatan::where('profile_id', $profile->id)
                ->whereNull('deleted_at')
                ->distinct('unit_kerja_id')
                ->count('unit_kerja_id');

            return response()->json([
                'success' => true,
                'data' => [
                    'total_jabatan' => $totalJabatan,
                    'jabatan_aktif' => $jabatanAktif ? [
                        'id' => $jabatanAktif->id,
                        'nama_jabatan' => $jabatanAktif->jabatan->nama_jabatan ?? null,
                        'unit_kerja' => $jabatanAktif->unitKerja->nama_unit ?? null,
                        'pangkat' => $jabatanAktif->pangkat->nama_pangkat ?? null,
                        'tmt_jabatan' => $jabatanAktif->tmt_jabatan,
                        'no_sk' => $jabatanAktif->no_sk,
                    ] : null,
                    'total_diperbantukan' => $jabatanDiperbantukan,
                    'total_unit_kerja' => $unitKerjaBerbeda,
                    'riwayat_terlama' => RiwayatJabatan::where('profile_id', $profile->id)
                        ->whereNull('deleted_at')
                        ->orderBy('tmt_jabatan', 'asc')
                        ->first(['id', 'tmt_jabatan', 'jabatan_id']),
                    'riwayat_terbaru' => RiwayatJabatan::where('profile_id', $profile->id)
                        ->whereNull('deleted_at')
                        ->orderBy('tmt_jabatan', 'desc')
                        ->first(['id', 'tmt_jabatan', 'jabatan_id']),
                ]
            ], 200);

        } catch (\Exception $e) {
            Log::error('Pegawai Riwayat Jabatan Statistik Error:', [
                'profile_id' => $profileId,
                'user_id' => Auth::id() ?? 'unknown',
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengambil statistik riwayat jabatan.',
                'debug' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }
}