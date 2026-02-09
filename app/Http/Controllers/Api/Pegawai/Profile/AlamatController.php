<?php

namespace App\Http\Controllers\Api\Pegawai\Profile;

use App\Http\Controllers\Controller;
use App\Models\Profile;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class AlamatController extends Controller
{
    /**
     * Pastikan pegawai hanya akses profil miliknya sendiri
     */
    private function authorizePegawaiAccess(int $profileId): Profile
    {
        $user = Auth::user();

        if (! $user) {
            abort(401, 'Tidak terotentikasi.');
        }

        if (! $user->profile_id) {
            abort(403, 'Profil pegawai belum tersedia.');
        }

        $profile = Profile::with([
            'alamat1.kecamatan.kabupatenKota.provinsi',
            'alamat2.kecamatan.kabupatenKota.provinsi'
        ])->find($profileId);

        if (! $profile) {
            abort(404, 'Profil tidak ditemukan.');
        }

        if ((int) $profile->id !== (int) $user->profile_id) {
            abort(403, 'Hanya boleh mengakses data sendiri.');
        }

        return $profile;
    }

    /**
     * Format alamat lengkap (null-safe)
     */
    private function formatAlamatLengkap($desa): ?array
    {
        if (! $desa) return null;

        $kec  = $desa->kecamatan;
        $kab  = $kec?->kabupatenKota;
        $prov = $kab?->provinsi;

        return [
            'desa_kelurahan_id' => $desa->id,
            'desa_kelurahan'    => $desa->nama_desa_kelurahan,

            'kecamatan_id'      => $kec?->id,
            'kecamatan'         => $kec?->nama_kecamatan,

            'kabupaten_kota_id' => $kab?->id,
            'kabupaten_kota'    => $kab?->nama_kabupaten_kota,

            'provinsi_id'       => $prov?->id,
            'provinsi'          => $prov?->nama_provinsi,
        ];
    }

    /**
     * Tampilkan alamat pegawai
     */
    public function show($id): JsonResponse
    {
        try {
            $profile = $this->authorizePegawaiAccess((int) $id);
            $user = Auth::user(); // Ambil user langsung dari auth

            return response()->json([
                'success' => true,
                'data' => [
                    'alamat_utama'    => $this->formatAlamatLengkap($profile->alamat1),
                    'alamat_domisili' => $this->formatAlamatLengkap($profile->alamat2),
                    'kode_pos'        => $profile->kode_pos,
                    'telepon'         => $profile->telepon,
                    'email'           => $user->email, // ← Dari Auth::user()
                ]
            ]);

        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], $e instanceof \Symfony\Component\HttpKernel\Exception\HttpException
                ? $e->getStatusCode()
                : 500);
        }
    }

    /**
     * Update alamat pegawai + email user
     */
    public function update(Request $request, $id): JsonResponse
    {
        try {
            $profile = $this->authorizePegawaiAccess((int) $id);
            $user = Auth::user(); // ← Dapatkan user yang sedang login

            $validator = Validator::make($request->all(), [
                'alamat_utama.desa_kelurahan_id'    => 'required|exists:desa_kelurahan,id',
                'alamat_domisili.desa_kelurahan_id'=> 'nullable|exists:desa_kelurahan,id',
                'kode_pos'                         => 'required|string|max:10',
                'telepon'                          => 'required|string|max:20',
                'email'                            => [
                    'required',
                    'email',
                    Rule::unique('users', 'email')->ignore($user->id),
                ],
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'errors'  => $validator->errors()
                ], 422);
            }

            // Update profil
            $profile->update([
                'alamat_1_id' => $request->input('alamat_utama.desa_kelurahan_id'),
                'alamat_2_id' => $request->input('alamat_domisili.desa_kelurahan_id'),
                'kode_pos'    => $request->kode_pos,
                'telepon'     => $request->telepon,
            ]);

         
            $user->update(['email' => $request->email]);

            return response()->json([
                'success' => true,
                'message' => 'Data alamat berhasil diperbarui.',
                'data' => [
                    'alamat_utama'    => $this->formatAlamatLengkap($profile->alamat1),
                    'alamat_domisili' => $this->formatAlamatLengkap($profile->alamat2),
                    'kode_pos'        => $profile->kode_pos,
                    'telepon'         => $profile->telepon,
                    'email'           => $user->email,
                ]
            ]);

        } catch (\Throwable $e) {
            \Log::error('AlamatController@update error', [
                'message' => $e->getMessage(),
                'trace'   => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan internal server.',
                'debug'   => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }
}