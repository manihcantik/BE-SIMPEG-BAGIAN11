<?php

namespace App\Http\Controllers\Api\Admin\ManajemenDataPegawai;

use App\Http\Controllers\Controller;
use App\Models\Keluarga;
use App\Models\Profile;
use App\Models\DokumenKeluarga;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class KeluargaController extends Controller
{

    /**
     * Menampilkan daftar data keluarga
     * READ-ONLY: Hanya untuk melihat data
     */
    public function index(Request $request)
    {
        $profileId = $request->query('profile_id');

        if ($profileId && !Profile::find($profileId)) {
            return response()->json([
                'success' => false,
                'message' => 'Profile tidak ditemukan.'
            ], 404);
        }

        $query = Keluarga::select(
            'id',
            'profile_id',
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
            'keterangan',
            'created_at'
        )->with(['profile:id,nama_lengkap']);

        if ($profileId) {
            $query->where('profile_id', $profileId);
        }

        $perPage = $request->query('per_page', 15);
        $keluarga = $query->orderBy('id', 'desc')->paginate($perPage);

        return response()->json([
            'success' => true,
            'data'    => $keluarga
        ], 200);
    }


    /**
     * Menampilkan detail data keluarga berdasarkan ID
     * READ-ONLY: Hanya untuk melihat data
     */
    public function show($id)
    {
        $keluarga = Keluarga::with(['profile:id,nama_lengkap'])->find($id);

        if (!$keluarga) {
            return response()->json([
                'success' => false,
                'message' => 'Data keluarga tidak ditemukan.'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data'    => $keluarga
        ], 200);
    }


    /**
     * METHOD DINONAKTIFKAN - READ-ONLY MODE
     * Menambah data keluarga
     */
    public function store(Request $request)
    {
        return response()->json([
            'success' => false,
            'message' => 'Fitur tambah data keluarga dinonaktifkan. Mode read-only.',
            'info' => 'Controller ini hanya untuk melihat data.'
        ], 403);
    }

    /**
     * METHOD DINONAKTIFKAN - READ-ONLY MODE
     * Mengupdate data keluarga
     */
    public function update(Request $request, $id)
    {
        return response()->json([
            'success' => false,
            'message' => 'Fitur update data keluarga dinonaktifkan. Mode read-only.',
            'info' => 'Controller ini hanya untuk melihat data.'
        ], 403);
    }


    /**
     * METHOD DINONAKTIFKAN - READ-ONLY MODE
     * Menghapus data keluarga
     */
    public function destroy($id)
    {
        return response()->json([
            'success' => false,
            'message' => 'Fitur hapus data keluarga dinonaktifkan. Mode read-only.',
            'info' => 'Controller ini hanya untuk melihat data.'
        ], 403);
    }

    /**
     * Menampilkan data keluarga berdasarkan profile ID
     * READ-ONLY: Hanya untuk melihat data
     */
    public function getByProfile($profileId)
    {
        if (!Profile::find($profileId)) {
            return response()->json([
                'success' => false,
                'message' => 'Profile tidak ditemukan.'
            ], 404);
        }

        $keluarga = Keluarga::select(
            'id',
            'profile_id',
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
            'keterangan',
            'created_at'
        )
        ->where('profile_id', $profileId)
        ->whereNull('deleted_at')
        ->orderBy('hubungan')
        ->orderBy('tanggal_lahir')
        ->get();

        return response()->json([
            'success' => true,
            'data'    => $keluarga
        ], 200);
    }

    /**
     * Menampilkan statistik data keluarga berdasarkan profile ID
     * READ-ONLY: Hanya untuk melihat data
     */
    public function getStatistics($profileId)
    {
        if (!Profile::find($profileId)) {
            return response()->json([
                'success' => false,
                'message' => 'Profile tidak ditemukan.'
            ], 404);
        }

        $keluarga = Keluarga::where('profile_id', $profileId)
            ->whereNull('deleted_at')
            ->get();

        $statistics = [
            'total'             => $keluarga->count(),
            'suami'             => $keluarga->where('hubungan', 'suami')->count(),
            'istri'             => $keluarga->where('hubungan', 'istri')->count(),
            'anak'              => $keluarga->where('hubungan', 'anak')->count(),
            'tertanggung'       => $keluarga->where('tertanggung', true)->count(),
            'belum_tertanggung' => $keluarga->where('tertanggung', false)->count(),
            'anak_kandung'      => $keluarga->where('hubungan', 'anak')->where('status_anak', 'kandung')->count(),
            'anak_tiri'         => $keluarga->where('hubungan', 'anak')->where('status_anak', 'tiri')->count(),
            'anak_angkat'       => $keluarga->where('hubungan', 'anak')->where('status_anak', 'angkat')->count()
        ];

        return response()->json([
            'success' => true,
            'data'    => $statistics
        ], 200);
    }

    /*
    |--------------------------------------------------------------------------
    | DOKUMEN KELUARGA - READ-ONLY
    |--------------------------------------------------------------------------
    */

    /**
     * METHOD DINONAKTIFKAN - READ-ONLY MODE
     * Upload dokumen keluarga
     */
    public function uploadDokumen(Request $request, $keluargaId)
    {
        return response()->json([
            'success' => false,
            'message' => 'Fitur upload dokumen keluarga dinonaktifkan. Mode read-only.',
            'info' => 'Controller ini hanya untuk melihat data.'
        ], 403);
    }


    /**
     * Menampilkan daftar dokumen keluarga
     * READ-ONLY: Hanya untuk melihat data
     */
    public function listDokumen($keluargaId)
    {
        $keluarga = Keluarga::find($keluargaId);
        if (!$keluarga) {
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
        ->where('keluarga_id', $keluargaId)
        ->whereNull('deleted_at')
        ->orderBy('created_at', 'desc')
        ->get();

        $dokumen->each(function ($item) {
            $item->url = Storage::url($item->path_file);
        });

        return response()->json([
            'success' => true,
            'data'    => $dokumen
        ], 200);
    }


    /**
     * METHOD DINONAKTIFKAN - READ-ONLY MODE
     * Menghapus dokumen keluarga
     */
    public function deleteDokumen($keluargaId, $dokumenId)
    {
        return response()->json([
            'success' => false,
            'message' => 'Fitur hapus dokumen keluarga dinonaktifkan. Mode read-only.',
            'info' => 'Controller ini hanya untuk melihat data.'
        ], 403);
    }


    /**
     * Mendownload dokumen keluarga
     * READ-ONLY: Hanya untuk melihat/mendownload data
     */
    public function downloadDokumen($dokumenId)
    {
        $dokumen = DokumenKeluarga::withTrashed()
            ->where('id', $dokumenId)
            ->first();

        if (!$dokumen || !Storage::disk('public')->exists($dokumen->path_file)) {
            return response()->json([
                'success' => false,
                'message' => 'Dokumen tidak ditemukan.'
            ], 404);
        }

        return redirect()->away(Storage::url($dokumen->path_file));
    }
}