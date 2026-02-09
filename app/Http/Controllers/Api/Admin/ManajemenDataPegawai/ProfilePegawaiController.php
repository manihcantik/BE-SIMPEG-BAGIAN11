<?php

namespace App\Http\Controllers\Api\Admin\ManajemenDataPegawai;

use App\Http\Controllers\Controller;
use App\Models\Profile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;


class ProfilePegawaiController extends Controller
{
    /**
     * Menampilkan semua data profil pegawai
     * READ-ONLY: Hanya untuk melihat data
     */
    public function index()
    {
        try {
            $profiles = Profile::with([
                'agama', 'pendidikan', 'statusKawin',
                'alamat1', 'alamat2', 'bank', 'golonganDarah',
                'pegawai',
                'pegawai.jenisPegawai',
                'pegawai.statusKepegawaian',
                'pegawai.golongan',
                'pegawai.pangkat',
                'pegawai.jabatan',
                'pegawai.unitKerja'
            ])->orderBy('nama_lengkap')->get();

            return response()->json([
                'success' => true,
                'data' => $profiles
            ]);
        } catch (\Throwable $e) {
            \Log::error('Index Profile Error', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengambil data',
                'debug' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    /**
     * Menampilkan detail profil pegawai berdasarkan ID
     * READ-ONLY: Hanya untuk melihat data
     */
    public function show($id)
    {
        $profile = Profile::with([
            'agama', 'pendidikan', 'statusKawin',
            'alamat1', 'alamat2', 'bank', 'golonganDarah',
            'pegawai.jenisPegawai', 'pegawai.statusKepegawaian',
            'pegawai.golongan', 'pegawai.pangkat', 'pegawai.jabatan', 'pegawai.unitKerja'
        ])->find($id);

        if (!$profile) {
            return response()->json([
                'success' => false,
                'message' => 'Profil tidak ditemukan.'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Detail profil berhasil diambil.',
            'data' => $profile
        ]);
    }
}