<?php

namespace App\Http\Controllers\Api\Pegawai\Keluarga;

use App\Http\Controllers\Controller;
use App\Models\Keluarga;
use App\Models\Profile;
use App\Models\DokumenKeluarga;
use App\Models\TipeDokumen;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class KeluargaController extends Controller
{
    /**
     * Otorisasi akses pegawai ke data profile
     */
    private function authorizePegawaiAccess($profileId): Profile
    {
        $user = Auth::user();

        if (! $user) {
            return response()->json(['success' => false, 'message' => 'Tidak terotentikasi.'], 401)->throwResponse();
        }
        
        if ((int) $user->role_id !== 3) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak. Hanya pegawai.'], 403)->throwResponse();
        }
        
        if (! $user->profile_id) {
            return response()->json(['success' => false, 'message' => 'Profil pegawai belum tersedia.'], 403)->throwResponse();
        }

        $profile = Profile::with('user')->find($profileId);

        if (! $profile) {
            return response()->json(['success' => false, 'message' => 'Profil tidak ditemukan.'], 404)->throwResponse();
        }
        
        if ((int) $profile->id !== (int) $user->profile_id) {
            return response()->json([
                'success' => false,
                'message' => 'Hanya boleh akses data sendiri.',
                'your_profile_id' => $user->profile_id,
                'requested_profile_id' => $profileId
            ], 403)->throwResponse();
        }

        return $profile;
    }

    // --- Metode CRUD Keluarga Asli (tidak diubah) ---
    public function index(Request $request, $profileId): JsonResponse
    {
        $profile = $this->authorizePegawaiAccess($profileId);

        $keluargaList = Keluarga::where('profile_id', $profile->id)
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $keluargaList
        ]);
    }

    public function store(Request $request, $profileId): JsonResponse
    {
        $profile = $this->authorizePegawaiAccess($profileId);

        $validator = Validator::make($request->all(), [
            'nama'              => 'required|string|max:255',
            'jenis_kelamin'     => 'nullable|in:L,P',
            'tempat_lahir'      => 'nullable|string|max:255',
            'tanggal_lahir'     => 'nullable|date',
            'pekerjaan'         => 'nullable|string|max:255',
            'hubungan'          => 'required|in:suami,istri,anak,ayah,ibu,ayah_mertua,ibu_mertua',
            'status_kawin'      => 'nullable|in:0,1',
            'status_anak'       => 'nullable|in:kandung,angkat,tiri',
            'tertanggung'       => 'required|boolean',
            'keterangan_anak'   => 'nullable|string|max:255',
            'keterangan'        => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors'  => $validator->errors()
            ], 422);
        }

        $keluarga = Keluarga::create([
            'profile_id'        => $profile->id,
            'nama'              => $request->nama,
            'jenis_kelamin'     => $request->jenis_kelamin,
            'tempat_lahir'      => $request->tempat_lahir,
            'tanggal_lahir'     => $request->tanggal_lahir,
            'pekerjaan'         => $request->pekerjaan,
            'hubungan'          => $request->hubungan,
            'status_kawin'      => $request->status_kawin,
            'status_anak'       => $request->status_anak,
            'tertanggung'       => $request->tertanggung,
            'keterangan_anak'   => $request->keterangan_anak,
            'keterangan'        => $request->keterangan,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Data keluarga berhasil ditambahkan.',
            'data' => $keluarga
        ], 201);
    }

    public function show($profileId, $id): JsonResponse
    {
        $profile = $this->authorizePegawaiAccess($profileId);

        $keluarga = Keluarga::where('profile_id', $profile->id)->find($id);

        if (! $keluarga) {
            return response()->json([
                'success' => false,
                'message' => 'Data keluarga tidak ditemukan.'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $keluarga
        ]);
    }

    public function update(Request $request, $profileId, $id): JsonResponse
    {
        $profile = $this->authorizePegawaiAccess($profileId);

        $keluarga = Keluarga::where('profile_id', $profile->id)->find($id);

        if (! $keluarga) {
            return response()->json([
                'success' => false,
                'message' => 'Data keluarga tidak ditemukan.'
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'nama'              => 'required|string|max:255',
            'jenis_kelamin'     => 'nullable|in:L,P',
            'tempat_lahir'      => 'nullable|string|max:255',
            'tanggal_lahir'     => 'nullable|date',
            'pekerjaan'         => 'nullable|string|max:255',
            'hubungan'          => 'required|in:suami,istri,anak,ayah,ibu,ayah_mertua,ibu_mertua,saudara,kakek,nenek',
            'status_kawin'      => 'nullable|in:0,1',
            'status_anak'       => 'nullable|in:kandung,angkat,tiri',
            'tertanggung'       => 'required|boolean',
            'keterangan_anak'   => 'nullable|string|max:255',
            'keterangan'        => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors'  => $validator->errors()
            ], 422);
        }

        $keluarga->update($request->only([
            'nama',
            'jenis_kelamin',
            'tempat_lahir',
            'tanggal_lahir',
            'pekerjaan',
            'hubungan',
            'status_kawin',
            'status_anak',
            'tertanggung',
            'keterangan_anak',
            'keterangan'
        ]));

        return response()->json([
            'success' => true,
            'message' => 'Data keluarga berhasil diperbarui.',
            'data' => $keluarga
        ]);
    }

    public function destroy($profileId, $id): JsonResponse
    {
        $profile = $this->authorizePegawaiAccess($profileId);

        $keluarga = Keluarga::where('profile_id', $profile->id)->find($id);

        if (! $keluarga) {
            return response()->json([
                'success' => false,
                'message' => 'Data keluarga tidak ditemukan.'
            ], 404);
        }

        $keluarga->delete();

        return response()->json([
            'success' => true,
            'message' => 'Data keluarga berhasil dihapus.'
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | DOKUMEN KELUARGA - UPLOAD
    |--------------------------------------------------------------------------
    */

    public function uploadDokumen(Request $request, $keluargaId): JsonResponse
    {
        try {
            $profile = $this->authorizePegawaiAccess(Auth::user()->profile_id);

            $keluarga = Keluarga::where('profile_id', $profile->id)->find($keluargaId);
            if (! $keluarga) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data keluarga tidak ditemukan.'
                ], 404);
            }

            $validator = Validator::make($request->all(), [
                'tipe_dokumen_id' => 'required|integer|exists:tipe_dokumen,id',
                'nomor_dokumen'   => 'nullable|string|max:100',
                'file'            => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120',
            ], [
                'tipe_dokumen_id.required' => 'Tipe dokumen wajib dipilih.',
                'tipe_dokumen_id.exists'   => 'Tipe dokumen tidak valid.',
                'file.required'            => 'File dokumen wajib diunggah.',
                'file.mimes'               => 'Format file harus PDF, JPG, JPEG, atau PNG.',
                'file.max'                 => 'Ukuran file maksimal 5 MB.',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validasi gagal.',
                    'errors'  => $validator->errors()
                ], 422);
            }

            // Simpan file
            $file = $request->file('file');
            $fileName = 'dok_keluarga_' . time() . '_' . $file->getClientOriginalName();
            $path = $file->storeAs('dokumen_keluarga', $fileName, 'public');

            // Simpan ke database
            $dokumen = DokumenKeluarga::create([
                'profile_id'      => $profile->id,
                'keluarga_id'     => $keluarga->id,
                'tipe_dokumen_id' => $request->tipe_dokumen_id,
                'nomor_dokumen'   => $request->nomor_dokumen,
                'nama_file'       => $file->getClientOriginalName(),
                'path_file'       => $path,
                'created_by'      => Auth::id()
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Dokumen keluarga berhasil diunggah.',
                'data'    => $dokumen
            ], 201);

        } catch (\Exception $e) {
            Log::error('Pegawai Upload Dokumen Error:', [
                'profile_id' => Auth::user()->profile_id ?? 'unknown',
                'keluarga_id' => $keluargaId,
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat upload dokumen.',
                'debug' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | DOKUMEN KELUARGA - LIST
    |--------------------------------------------------------------------------
    */

    public function listDokumen($keluargaId): JsonResponse
    {
        try {
            $profile = $this->authorizePegawaiAccess(Auth::user()->profile_id);

            $keluarga = Keluarga::where('profile_id', $profile->id)->find($keluargaId);
            if (! $keluarga) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data keluarga tidak ditemukan.'
                ], 404);
            }

            $dokumen = DokumenKeluarga::select(
                'id',
                'profile_id',
                'keluarga_id',
                'tipe_dokumen_id',
                'nomor_dokumen',
                'nama_file',
                'path_file',
                'created_at'
            )
            ->with(['tipeDokumen:id,nama_tipe'])
            ->where('keluarga_id', $keluarga->id)
            ->where('profile_id', $profile->id)
            ->whereNull('deleted_at')
            ->orderBy('created_at', 'desc')
            ->get();

            // Generate URL untuk setiap dokumen
            $dokumen->each(function ($item) {
                $item->url = Storage::url($item->path_file);
            });

            return response()->json([
                'success' => true,
                'data' => $dokumen
            ], 200);

        } catch (\Exception $e) {
            Log::error('Pegawai List Dokumen Error:', [
                'profile_id' => Auth::user()->profile_id ?? 'unknown',
                'keluarga_id' => $keluargaId,
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengambil data dokumen.',
                'debug' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | DOKUMEN KELUARGA - DELETE
    |--------------------------------------------------------------------------
    */

    public function deleteDokumen($keluargaId, $dokumenId): JsonResponse
    {
        try {
            $profile = $this->authorizePegawaiAccess(Auth::user()->profile_id);

            $dokumen = DokumenKeluarga::where('keluarga_id', $keluargaId)
                ->where('profile_id', $profile->id)
                ->find($dokumenId);

            if (! $dokumen) {
                return response()->json([
                    'success' => false,
                    'message' => 'Dokumen tidak ditemukan.'
                ], 404);
            }

            // Hapus file fisik jika ada
            if (Storage::disk('public')->exists($dokumen->path_file)) {
                Storage::disk('public')->delete($dokumen->path_file);
            }

            // Soft delete dengan tracking
            $dokumen->update(['deleted_by' => Auth::id()]);
            $dokumen->delete();

            return response()->json([
                'success' => true,
                'message' => 'Dokumen berhasil dihapus.'
            ], 200);

        } catch (\Exception $e) {
            Log::error('Pegawai Delete Dokumen Error:', [
                'profile_id' => Auth::user()->profile_id ?? 'unknown',
                'keluarga_id' => $keluargaId,
                'dokumen_id' => $dokumenId,
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat menghapus dokumen.',
                'debug' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | DOKUMEN KELUARGA - DOWNLOAD
    |--------------------------------------------------------------------------
    */

    public function downloadDokumen($dokumenId)
    {
        try {
            $profile = $this->authorizePegawaiAccess(Auth::user()->profile_id);

            $dokumen = DokumenKeluarga::withTrashed()
                ->where('profile_id', $profile->id)
                ->where('id', $dokumenId)
                ->first();

            if (! $dokumen || !Storage::disk('public')->exists($dokumen->path_file)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Dokumen tidak ditemukan.'
                ], 404);
            }

            return redirect()->away(Storage::url($dokumen->path_file));

        } catch (\Exception $e) {
            Log::error('Pegawai Download Dokumen Error:', [
                'profile_id' => Auth::user()->profile_id ?? 'unknown',
                'dokumen_id' => $dokumenId,
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengunduh dokumen.',
                'debug' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | DOKUMEN KELUARGA - SHOW (DETAIL)
    |--------------------------------------------------------------------------
    */

    public function showDokumen($dokumenId): JsonResponse
    {
        try {
            $profile = $this->authorizePegawaiAccess(Auth::user()->profile_id);

            $dokumen = DokumenKeluarga::with(['tipeDokumen:id,nama_tipe'])
                ->where('profile_id', $profile->id)
                ->where('id', $dokumenId)
                ->first();

            if (! $dokumen) {
                return response()->json([
                    'success' => false,
                    'message' => 'Dokumen tidak ditemukan.'
                ], 404);
            }

            $dokumen->url = Storage::url($dokumen->path_file);

            return response()->json([
                'success' => true,
                'data' => $dokumen
            ], 200);

        } catch (\Exception $e) {
            Log::error('Pegawai Show Dokumen Error:', [
                'profile_id' => Auth::user()->profile_id ?? 'unknown',
                'dokumen_id' => $dokumenId,
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengambil detail dokumen.',
                'debug' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }
}