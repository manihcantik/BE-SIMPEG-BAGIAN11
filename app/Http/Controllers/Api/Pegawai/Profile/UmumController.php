<?php

namespace App\Http\Controllers\Api\Pegawai\Profile;

use App\Http\Controllers\Controller;
use App\Models\Profile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\JsonResponse;

class UmumController extends Controller
{
    /**
     * Validasi: hanya pegawai & hanya data sendiri
     */
    private function authorizePegawaiAccess($profileId): Profile
    {
        $user = Auth::user();

        // Pastikan login
        if (! $user) {
            abort(401, 'Tidak terotentikasi.');
        }

        
        if ((int) $user->role_id !== 3) {
            abort(403, 'Akses ditolak. Hanya pegawai.');
        }

        // Pastikan user punya profile
        if (! $user->profile_id) {
            abort(403, 'Profil pegawai belum tersedia.');
        }

        // Ambil profil dari URL
        $profile = Profile::find($profileId);

        if (! $profile) {
            abort(404, 'Profil tidak ditemukan.');
        }

        // HANYA BOLEH DATA SENDIRI
        if ((int) $profile->id !== (int) $user->profile_id) {
            abort(403, 'Anda hanya boleh mengakses profil Anda sendiri.');
        }

        return $profile;
    }

    /**
     * GET /api/pegawai/profile/umum/{id}
     */
    public function show($id): JsonResponse
    {
        $profile = $this->authorizePegawaiAccess($id);

        return response()->json([
            'success' => true,
            'data' => [
                'id'             => $profile->id,
                'gelar_depan_1'  => $profile->gelar_depan_1,
                'gelar_depan_2'  => $profile->gelar_depan_2,
                'nama_lengkap'   => $profile->nama_lengkap,
                'gelar_belakang' => $profile->gelar_belakang,
                'tempat_lahir'   => $profile->tempat_lahir,
                'tanggal_lahir'  => $profile->tanggal_lahir,
                'jenis_kelamin'  => $profile->jenis_kelamin,

                // HASIL DARI FOREIGN KEY
                'agama' => [
                    'id'   => $profile->agama_id,
                    'nama' => $profile->agama?->nama_agama,
                ],  

                'status_kawin' => [
                    'id'   => $profile->status_kawin_id,
                    'nama' => $profile->statusKawin?->status,
                ],
            ]
        ]);

    }

    /**
     * PUT /api/pegawai/profile/umum/{id}
     */
    public function update(Request $request, $id): JsonResponse
    {
        $profile = $this->authorizePegawaiAccess($id);

        $validator = Validator::make($request->all(), [
            'jenis_kelamin'   => 'required|in:L,P',
            'agama_id'        => 'required|exists:agama,id',
            'status_kawin_id' => 'required|exists:status_kawin,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors'  => $validator->errors()
            ], 422);
        }

        $profile->update($request->only([
            'jenis_kelamin',
            'agama_id',
            'status_kawin_id'
        ]));

        return response()->json([
            'success' => true,
            'message' => 'Profil berhasil diperbarui.',
            'data' => $profile
        ]);
    }
}
