<?php

namespace App\Http\Controllers\Api\Pegawai\Profile;

use App\Http\Controllers\Controller;
use App\Models\Profile;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpKernel\Exception\HttpException;

class PekerjaanController extends Controller
{
    /**
     * Otorisasi akses pegawai dan load profile dengan relasi
     * 
     * @param int $profileId
     * @return Profile
     */
    private function authorizePegawaiAccess($profileId): Profile
    {
        $user = Auth::user();

        // Validasi autentikasi
        if (!$user) {
            abort(401, 'Tidak terotentikasi.');
        }

        // Hanya role pegawai (role_id = 3) yang boleh akses
        if ((int) $user->role_id !== 3) {
            abort(403, 'Akses ditolak. Hanya pegawai.');
        }

        // Validasi profile_id user
        if (!$user->profile_id) {
            abort(403, 'Profil pegawai belum tersedia.');
        }

        // Load profile dengan semua relasi yang dibutuhkan
        $profile = Profile::with([
            'pegawai.jenisPegawai',
            'pegawai.statusKepegawaian',
            'pegawai.golongan',
            'pegawai.pangkat',
            'pegawai.jabatan',
            'pegawai.unitKerja',
        ])->find($profileId);

        // Validasi keberadaan profile
        if (!$profile) {
            abort(404, 'Profil tidak ditemukan.');
        }

        // Validasi kepemilikan data (hanya akses data sendiri)
        if ((int) $profile->id !== (int) $user->profile_id) {
            abort(403, 'Hanya boleh akses data sendiri.');
        }

        return $profile;
    }

    /**
     * Menampilkan data pekerjaan/kepegawaian pegawai
     * 
     * @param int $id Profile ID
     * @return JsonResponse
     */
    public function show($id): JsonResponse
    {
        try {
            // Otorisasi dan load data
            $profile = $this->authorizePegawaiAccess($id);

            // Cek keberadaan data pegawai
            if (!$profile->pegawai) {
                return response()->json([
                    'success' => true,
                    'data' => null,
                    'message' => 'Data kepegawaian belum tersedia.'
                ]);
            }

            // Alias untuk kemudahan akses
            $p = $profile->pegawai;

            // Format respons data
            return response()->json([
                'success' => true,
                'data' => [
                    'jenis_pegawai' => $p->jenis_pegawai_id ? [
                        'id'   => $p->jenis_pegawai_id,
                        'nama' => optional($p->jenisPegawai)->nama ?? null,
                    ] : null,

                    'status_kepegawaian' => $p->status_kepegawaian_id ? [
                        'id'   => $p->status_kepegawaian_id,
                        'nama' => optional($p->statusKepegawaian)->nama_status ?? null,
                    ] : null,

                    'golongan' => $p->golongan_id ? [
                        'id'   => $p->golongan_id,
                        'nama' => optional($p->golongan)->nama_golongan ?? null,
                    ] : null,

                    'pangkat' => $p->pangkat_id ? [
                        'id'          => $p->pangkat_id,
                        'kode_pangkat' => optional($p->pangkat)->kode_pangkat ?? null,
                        'nama'        => optional($p->pangkat)->nama_pangkat ?? null,
                    ] : null,

                    'jabatan' => $p->jabatan_id ? [
                        'id'   => $p->jabatan_id,
                        'nama' => optional($p->jabatan)->nama_jabatan ?? null,
                    ] : null,

                    'unit_kerja' => $p->unit_kerja_id ? [
                        'id'   => $p->unit_kerja_id,
                        'nama' => optional($p->unitKerja)->nama_unit ?? null,
                    ] : null,
                ]
            ]);

        } catch (HttpException $e) {
            // Biarkan HTTP exception diproses oleh Laravel handler
            throw $e;

        } catch (\Throwable $e) {
            // Log error teknis (500)
            \Log::error('PekerjaanController@show error', [
                'message' => $e->getMessage(),
                'trace'   => $e->getTraceAsString(),
                'user_id' => Auth::id(),
                'profile_id' => $id,
            ]);

            // Respons error 500
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat memuat data pekerjaan.',
                'debug'   => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }
}