<?php

namespace App\Http\Controllers\Api\Pegawai\Pendidikan;

use App\Http\Controllers\Controller;
use App\Models\RiwayatPendidikan;
use App\Models\DokumenPendidikan;
use App\Models\TipeDokumen;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class RiwayatPendidikanController extends Controller
{
    /**
     * Otorisasi akses pegawai ke data profile
     */
    private function authorizePegawaiAccess($profileId)
    {
        $user = Auth::user();

        if (! $user) {
            response()->json(['success' => false, 'message' => 'Tidak terotentikasi.'], 401)->send();
            exit;
        }
        
        if ((int) $user->role_id !== 3) {
            response()->json(['success' => false, 'message' => 'Akses ditolak. Hanya pegawai.'], 403)->send();
            exit;
        }
        
        if (! $user->profile_id) {
            response()->json(['success' => false, 'message' => 'Profil pegawai belum tersedia.'], 403)->send();
            exit;
        }
        
        if ((int) $user->profile_id !== (int) $profileId) {
            response()->json([
                'success' => false,
                'message' => 'Hanya boleh akses data sendiri.',
                'your_profile_id' => $user->profile_id,
                'requested_profile_id' => $profileId
            ], 403)->send();
            exit;
        }

        return (int) $profileId;
    }

    public function index(Request $request, $profileId): JsonResponse
    {
        $this->authorizePegawaiAccess($profileId);

        $pendidikanList = RiwayatPendidikan::with('dokumenPendidikan.tipeDokumen')
            ->where('profile_id', $profileId)
            ->orderBy('tahun_lulus', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $pendidikanList
        ]);
    }

    public function store(Request $request, $profileId): JsonResponse
    {
        $this->authorizePegawaiAccess($profileId);

        $validator = Validator::make($request->all(), [
            'pendidikan_id'         => 'required|exists:pendidikan,id',
            'nama_institusi'        => 'required|string|max:255',
            'fakultas'              => 'nullable|string|max:255',
            'program_studi'         => 'nullable|string|max:255',
            'nomor_ijazah'          => 'nullable|string|max:100',
            'tahun_lulus'           => 'required|integer|min:1900|max:' . date('Y'),
            'kota_pendidikan'       => 'nullable|string|max:100',
            'penandatangan_ijazah'  => 'nullable|string|max:255',
            'keterangan'            => 'nullable|string',
        ], [
            'pendidikan_id.required' => 'Jenjang pendidikan wajib diisi.',
            'pendidikan_id.exists'   => 'Jenjang pendidikan tidak valid.',
            'nama_institusi.required' => 'Nama institusi wajib diisi.',
            'tahun_lulus.required'   => 'Tahun lulus wajib diisi.',
            'tahun_lulus.integer'    => 'Tahun lulus harus berupa angka.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors'  => $validator->errors()
            ], 422);
        }

        
        $pendidikan = RiwayatPendidikan::create([
            'profile_id'            => $profileId,
            'pendidikan_id'         => $request->pendidikan_id,
            'nama_institusi'        => $request->nama_institusi,
            'fakultas'              => $request->fakultas,
            'program_studi'         => $request->program_studi,
            'nomor_ijazah'          => $request->nomor_ijazah,
            'tahun_lulus'           => $request->tahun_lulus,
            'kota_pendidikan'       => $request->kota_pendidikan,
            'penandatangan_ijazah'  => $request->penandatangan_ijazah,
            'keterangan'            => $request->keterangan,
            'created_by'            => Auth::id() 
        ]);

        $pendidikan->load('dokumenPendidikan.tipeDokumen');

        return response()->json([
            'success' => true,
            'message' => 'Data pendidikan berhasil ditambahkan.',
            'data' => $pendidikan
        ], 201);
    }

    public function show($profileId, $id): JsonResponse
    {
        $this->authorizePegawaiAccess($profileId);

        $pendidikan = RiwayatPendidikan::with('dokumenPendidikan.tipeDokumen')
            ->where('profile_id', $profileId)
            ->find($id);

        if (! $pendidikan) {
            return response()->json([
                'success' => false,
                'message' => 'Data pendidikan tidak ditemukan.'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $pendidikan
        ]);
    }

    public function update(Request $request, $profileId, $id): JsonResponse
    {
        $this->authorizePegawaiAccess($profileId);

        $pendidikan = RiwayatPendidikan::where('profile_id', $profileId)->find($id);

        if (! $pendidikan) {
            return response()->json([
                'success' => false,
                'message' => 'Data pendidikan tidak ditemukan.'
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'pendidikan_id'         => 'required|exists:pendidikan,id',
            'nama_institusi'        => 'required|string|max:255',
            'fakultas'              => 'nullable|string|max:255',
            'program_studi'         => 'nullable|string|max:255',
            'nomor_ijazah'          => 'nullable|string|max:100',
            'tahun_lulus'           => 'required|integer|min:1900|max:' . date('Y'),
            'kota_pendidikan'       => 'nullable|string|max:100',
            'penandatangan_ijazah'  => 'nullable|string|max:255',
            'keterangan'            => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors'  => $validator->errors()
            ], 422);
        }

      
        $pendidikan->update([
            'pendidikan_id'         => $request->pendidikan_id,
            'nama_institusi'        => $request->nama_institusi,
            'fakultas'              => $request->fakultas,
            'program_studi'         => $request->program_studi,
            'nomor_ijazah'          => $request->nomor_ijazah,
            'tahun_lulus'           => $request->tahun_lulus,
            'kota_pendidikan'       => $request->kota_pendidikan,
            'penandatangan_ijazah'  => $request->penandatangan_ijazah,
            'keterangan'            => $request->keterangan,
            'updated_by'            => Auth::id() 
        ]);

        $pendidikan->load('dokumenPendidikan.tipeDokumen');

        return response()->json([
            'success' => true,
            'message' => 'Data pendidikan berhasil diperbarui.',
            'data' => $pendidikan
        ]);
    }

    public function destroy($profileId, $id): JsonResponse
    {
        $this->authorizePegawaiAccess($profileId);

        $pendidikan = RiwayatPendidikan::where('profile_id', $profileId)->find($id);

        if (! $pendidikan) {
            return response()->json([
                'success' => false,
                'message' => 'Data pendidikan tidak ditemukan.'
            ], 404);
        }

       
        $pendidikan->update(['deleted_by' => Auth::id()]);
        $pendidikan->delete();

        return response()->json([
            'success' => true,
            'message' => 'Data pendidikan berhasil dihapus.'
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | DOKUMEN PENDIDIKAN - UPLOAD
    |--------------------------------------------------------------------------
    */

    public function uploadDokumen(Request $request, $riwayatPendidikanId): JsonResponse
    {
        try {
            $profile = $this->authorizePegawaiAccess(Auth::user()->profile_id);

            $riwayatPendidikan = RiwayatPendidikan::where('profile_id', $profile)->find($riwayatPendidikanId);
            if (! $riwayatPendidikan) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data riwayat pendidikan tidak ditemukan.'
                ], 404);
            }

            $validator = Validator::make($request->all(), [
                'tipe_dokumen_id' => 'required|integer|exists:tipe_dokumen,id',
                'file'            => 'required|file|mimes:pdf,jpg,jpeg,png|max:10240',
            ], [
                'tipe_dokumen_id.required' => 'Tipe dokumen wajib dipilih.',
                'tipe_dokumen_id.exists'   => 'Tipe dokumen tidak valid.',
                'file.required'            => 'File dokumen wajib diunggah.',
                'file.mimes'               => 'Format file harus PDF, JPG, JPEG, atau PNG.',
                'file.max'                 => 'Ukuran file maksimal 10 MB.',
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
            $fileName = 'dok_pendidikan_' . time() . '_' . $file->getClientOriginalName();
            $path = $file->storeAs('dokumen_pendidikan', $fileName, 'public');

            // Simpan ke database
            $dokumen = DokumenPendidikan::create([
                'riwayat_pendidikan_id' => $riwayatPendidikanId,
                'tipe_dokumen_id'       => $request->tipe_dokumen_id,
                'nama_file'             => $file->getClientOriginalName(),
                'path_file'             => $path,
                'created_by'            => Auth::id()
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Dokumen pendidikan berhasil diunggah.',
                'data'    => $dokumen->load('tipeDokumen')
            ], 201);

        } catch (\Exception $e) {
            Log::error('Pegawai Upload Dokumen Pendidikan Error:', [
                'profile_id' => Auth::user()->profile_id ?? 'unknown',
                'riwayat_pendidikan_id' => $riwayatPendidikanId,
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
    | DOKUMEN PENDIDIKAN - LIST
    |--------------------------------------------------------------------------
    */

    public function listDokumen($riwayatPendidikanId): JsonResponse
    {
        try {
            $profile = $this->authorizePegawaiAccess(Auth::user()->profile_id);

            $riwayatPendidikan = RiwayatPendidikan::where('profile_id', $profile)->find($riwayatPendidikanId);
            if (! $riwayatPendidikan) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data riwayat pendidikan tidak ditemukan.'
                ], 404);
            }

            $dokumen = DokumenPendidikan::select(
                'id',
                'riwayat_pendidikan_id',
                'tipe_dokumen_id',
                'nama_file',
                'path_file',
                'created_at'
            )
            ->with(['tipeDokumen:id,nama_tipe'])
            ->where('riwayat_pendidikan_id', $riwayatPendidikanId)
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
            Log::error('Pegawai List Dokumen Pendidikan Error:', [
                'profile_id' => Auth::user()->profile_id ?? 'unknown',
                'riwayat_pendidikan_id' => $riwayatPendidikanId,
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
    | DOKUMEN PENDIDIKAN - DELETE
    |--------------------------------------------------------------------------
    */

    public function deleteDokumen($riwayatPendidikanId, $dokumenId): JsonResponse
    {
        try {
            $profile = $this->authorizePegawaiAccess(Auth::user()->profile_id);

            $dokumen = DokumenPendidikan::where('riwayat_pendidikan_id', $riwayatPendidikanId)
                ->find($dokumenId);

            if (! $dokumen) {
                $riwayatPendidikan = RiwayatPendidikan::where('profile_id', $profile)->find($riwayatPendidikanId);
                if (! $riwayatPendidikan) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Data riwayat pendidikan tidak ditemukan.'
                    ], 404);
                }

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
            Log::error('Pegawai Delete Dokumen Pendidikan Error:', [
                'profile_id' => Auth::user()->profile_id ?? 'unknown',
                'riwayat_pendidikan_id' => $riwayatPendidikanId,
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
    | DOKUMEN PENDIDIKAN - DOWNLOAD
    |--------------------------------------------------------------------------
    */

    public function downloadDokumen($dokumenId)
    {
        try {
            $profile = $this->authorizePegawaiAccess(Auth::user()->profile_id);

            $dokumen = DokumenPendidikan::withTrashed()
                ->where('id', $dokumenId)
                ->first();

            if (! $dokumen) {
                return response()->json([
                    'success' => false,
                    'message' => 'Dokumen tidak ditemukan.'
                ], 404);
            }

            // Cek apakah dokumen milik riwayat pendidikan pegawai ini
            $riwayatPendidikan = RiwayatPendidikan::where('profile_id', $profile)
                ->find($dokumen->riwayat_pendidikan_id);

            if (! $riwayatPendidikan) {
                return response()->json([
                    'success' => false,
                    'message' => 'Akses ditolak. Dokumen bukan milik Anda.'
                ], 403);
            }

            if (!Storage::disk('public')->exists($dokumen->path_file)) {
                return response()->json([
                    'success' => false,
                    'message' => 'File dokumen tidak ditemukan di storage.'
                ], 404);
            }

            return redirect()->away(Storage::url($dokumen->path_file));

        } catch (\Exception $e) {
            Log::error('Pegawai Download Dokumen Pendidikan Error:', [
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
    | DOKUMEN PENDIDIKAN - SHOW (DETAIL)
    |--------------------------------------------------------------------------
    */

    public function showDokumen($dokumenId): JsonResponse
    {
        try {
            $profile = $this->authorizePegawaiAccess(Auth::user()->profile_id);

            $dokumen = DokumenPendidikan::with(['tipeDokumen:id,nama_tipe'])
                ->where('id', $dokumenId)
                ->first();

            if (! $dokumen) {
                return response()->json([
                    'success' => false,
                    'message' => 'Dokumen tidak ditemukan.'
                ], 404);
            }

            // Cek apakah dokumen milik riwayat pendidikan pegawai ini
            $riwayatPendidikan = RiwayatPendidikan::where('profile_id', $profile)
                ->find($dokumen->riwayat_pendidikan_id);

            if (! $riwayatPendidikan) {
                return response()->json([
                    'success' => false,
                    'message' => 'Akses ditolak. Dokumen bukan milik Anda.'
                ], 403);
            }

            $dokumen->url = Storage::url($dokumen->path_file);

            return response()->json([
                'success' => true,
                'data' => $dokumen
            ], 200);

        } catch (\Exception $e) {
            Log::error('Pegawai Show Dokumen Pendidikan Error:', [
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