<?php

namespace App\Http\Controllers\Api\Admin\ManajemenDataPegawai;

use App\Http\Controllers\Controller;
use App\Models\RiwayatPendidikan;
use App\Models\DokumenPendidikan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class RiwayatPendidikanPegawaiController extends Controller
{
    // =================== RIWAYAT PENDIDIKAN (READ-ONLY) ===================

    /**
     * GET: List riwayat pendidikan 
     * READ-ONLY: Hanya untuk melihat data
     */
    public function index(Request $request)
    {
        try {
            $query = RiwayatPendidikan::with([
                'profile',
                'pendidikan',
                'dokumenPendidikan.tipeDokumen'
            ]);

            // Filter by profile_id (optional query parameter)
            if ($request->has('profile_id')) {
                $query->where('profile_id', $request->profile_id);
            }

            // Filter by pendidikan_id (optional)
            if ($request->has('pendidikan_id')) {
                $query->where('pendidikan_id', $request->pendidikan_id);
            }

            // Search by nama_institusi (optional)
            if ($request->has('search')) {
                $query->where('nama_institusi', 'like', '%' . $request->search . '%');
            }

            $riwayatPendidikan = $query->orderBy('tahun_lulus', 'desc')->get();

            return response()->json([
                'success' => true,
                'data' => $riwayatPendidikan
            ]);
        } catch (\Throwable $e) {
            \Log::error('Index Riwayat Pendidikan Error', [
                'message' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengambil data',
                'debug' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    /**
     * GET: Detail riwayat pendidikan by ID
     * READ-ONLY: Hanya untuk melihat data
     */
    public function show($id)
    {
        $riwayatPendidikan = RiwayatPendidikan::with([
            'profile',
            'pendidikan',
            'dokumenPendidikan.tipeDokumen'
        ])->find($id);

        if (!$riwayatPendidikan) {
            return response()->json([
                'success' => false,
                'message' => 'Riwayat pendidikan tidak ditemukan.'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $riwayatPendidikan
        ]);
    }

    /**
     * GET: List semua dokumen untuk riwayat pendidikan 
     * READ-ONLY: Hanya untuk melihat data
     */
    public function listDokumen($id)
    {
        $riwayatPendidikan = RiwayatPendidikan::find($id);
        if (!$riwayatPendidikan) {
            return response()->json([
                'success' => false,
                'message' => 'Riwayat pendidikan tidak ditemukan.'
            ], 404);
        }

        try {
            $dokumenList = DokumenPendidikan::with('tipeDokumen')
                ->where('riwayat_pendidikan_id', $id)
                ->whereNull('deleted_at')
                ->get();

            // Tambahkan URL untuk download
            $dokumenList->each(function ($item) {
                $item->url = Storage::url($item->path_file);
            });

            return response()->json([
                'success' => true,
                'data' => $dokumenList
            ]);

        } catch (\Exception $e) {
            \Log::error('List Dokumen Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengambil data dokumen.',
                'debug' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }
}