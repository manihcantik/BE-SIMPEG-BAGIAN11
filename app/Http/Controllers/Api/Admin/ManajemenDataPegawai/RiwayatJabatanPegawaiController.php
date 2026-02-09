<?php

namespace App\Http\Controllers\Api\Admin\ManajemenDataPegawai;

use App\Http\Controllers\Controller;
use App\Models\RiwayatJabatan;
use App\Models\DokumenJabatan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class RiwayatJabatanPegawaiController extends Controller
{
    // =================== RIWAYAT JABATAN (READ-ONLY) ===================

    /**
     * GET: List riwayat jabatan (dengan filter profile_id via query parameter)
     * READ-ONLY: Hanya untuk melihat data
     */
    public function index(Request $request)
    {
        try {
            $query = RiwayatJabatan::with([
                'profile',
                'jabatan',
                'unitKerja',
                'pangkat',
                'dokumenJabatan.tipeDokumen'
            ]);

            // Filter by profile_id (optional query parameter)
            if ($request->has('profile_id')) {
                $query->where('profile_id', $request->profile_id);
            }

            // Filter by jabatan_id (optional)
            if ($request->has('jabatan_id')) {
                $query->where('jabatan_id', $request->jabatan_id);
            }

            // Filter by unit_kerja_id (optional)
            if ($request->has('unit_kerja_id')) {
                $query->where('unit_kerja_id', $request->unit_kerja_id);
            }

            // Filter by is_aktif (optional)
            if ($request->has('is_aktif')) {
                $query->where('is_aktif', $request->is_aktif);
            }

            // Search by keterangan_jabatan (optional)
            if ($request->has('search')) {
                $query->where('keterangan_jabatan', 'like', '%' . $request->search . '%');
            }

            $riwayatJabatan = $query->orderBy('tmt_jabatan', 'desc')->get();

            return response()->json([
                'success' => true,
                'data' => $riwayatJabatan
            ]);
        } catch (\Throwable $e) {
            \Log::error('Index Riwayat Jabatan Error', [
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
     * GET: Detail riwayat jabatan by ID
     * READ-ONLY: Hanya untuk melihat data
     */
    public function show($id)
    {
        $riwayatJabatan = RiwayatJabatan::with([
            'profile',
            'jabatan',
            'unitKerja',
            'pangkat',
            'dokumenJabatan.tipeDokumen'
        ])->find($id);

        if (!$riwayatJabatan) {
            return response()->json([
                'success' => false,
                'message' => 'Riwayat jabatan tidak ditemukan.'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $riwayatJabatan
        ]);
    }

    /**
     * GET: List semua dokumen untuk riwayat jabatan tertentu
     * READ-ONLY: Hanya untuk melihat data
     */
    public function listDokumen($id)
    {
        $riwayatJabatan = RiwayatJabatan::find($id);
        if (!$riwayatJabatan) {
            return response()->json([
                'success' => false,
                'message' => 'Riwayat jabatan tidak ditemukan.'
            ], 404);
        }

        try {
            $dokumenList = DokumenJabatan::with('tipeDokumen')
                ->where('riwayat_jabatan_id', $id)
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
            \Log::error('List Dokumen Jabatan Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengambil data dokumen.',
                'debug' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }
}