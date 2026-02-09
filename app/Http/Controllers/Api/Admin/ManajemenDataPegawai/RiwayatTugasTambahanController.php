<?php

namespace App\Http\Controllers\Api\Admin\ManajemenDataPegawai;

use App\Http\Controllers\Controller;
use App\Models\RiwayatTugasTambahan;
use App\Models\RiwayatJabatan;
use App\Models\TugasTambahan;
use Illuminate\Http\Request;

class RiwayatTugasTambahanController extends Controller
{
    /**
     * Tampilkan semua data riwayat tugas tambahan (dengan relasi).
     * READ-ONLY: Hanya untuk melihat data
     */
    public function index()
    {
        $riwayat = RiwayatTugasTambahan::with(['riwayatJabatan.profile', 'tugasTambahan.unitKerja'])
            ->orderBy('id', 'desc')
            ->get()
            ->map(function ($r) {
                return [
                    'id'                    => $r->id,
                    'riwayat_jabatan_id'    => $r->riwayat_jabatan_id,
                    'pegawai_nama'          => optional($r->riwayatJabatan->profile)->nama_lengkap ?? optional($r->riwayatJabatan->profile)->nama ?? null,
                    'pegawai_nip'           => optional($r->riwayatJabatan->profile)->nip ?? null,
                    'jabatan_nama'          => optional($r->riwayatJabatan->jabatan)->nama_jabatan ?? null,
                    'tugas_tambahan_id'     => $r->tugas_tambahan_id,
                    'nama_tugas'            => optional($r->tugasTambahan)->nama_tugas,
                    'nama_unit'             => optional($r->tugasTambahan->unitKerja)->nama_unit ?? null,
                    'tmt_mulai'             => $r->tmt_mulai ? \Carbon\Carbon::parse($r->tmt_mulai)->format('Y-m-d') : null,
                    'tmt_selesai'           => $r->tmt_selesai ? \Carbon\Carbon::parse($r->tmt_selesai)->format('Y-m-d') : null,
                    'keterangan'            => $r->keterangan,
                    'created_at'            => optional($r->created_at)->format('Y-m-d H:i:s'),
                    'updated_at'            => optional($r->updated_at)->format('Y-m-d H:i:s'),
                ];
            });

        return response()->json([
            'success' => true,
            'message' => 'Data riwayat tugas tambahan berhasil ditampilkan.',
            'data'    => $riwayat
        ], 200);
    }

    /**
     * Detail riwayat tugas tambahan berdasarkan ID.
     * READ-ONLY: Hanya untuk melihat data
     */
    public function show($id)
    {
        $riwayat = RiwayatTugasTambahan::with(['riwayatJabatan.profile', 'tugasTambahan.unitKerja'])->find($id);

        if (!$riwayat) {
            return response()->json([
                'success' => false,
                'message' => 'Data riwayat tugas tambahan tidak ditemukan.'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Detail riwayat tugas tambahan berhasil ditampilkan.',
            'data'    => [
                'id'                    => $riwayat->id,
                'riwayat_jabatan_id'    => $riwayat->riwayat_jabatan_id,
                'pegawai_nama'          => optional($riwayat->riwayatJabatan->profile)->nama_lengkap ?? optional($riwayat->riwayatJabatan->profile)->nama ?? null,
                'pegawai_nip'           => optional($riwayat->riwayatJabatan->profile)->nip ?? null,
                'jabatan_nama'          => optional($riwayat->riwayatJabatan->jabatan)->nama_jabatan ?? null,
                'tugas_tambahan_id'     => $riwayat->tugas_tambahan_id,
                'nama_tugas'            => optional($riwayat->tugasTambahan)->nama_tugas,
                'nama_unit'             => optional($riwayat->tugasTambahan->unitKerja)->nama_unit ?? null,
                'tmt_mulai'             => $riwayat->tmt_mulai ? \Carbon\Carbon::parse($riwayat->tmt_mulai)->format('Y-m-d') : null,
                'tmt_selesai'           => $riwayat->tmt_selesai ? \Carbon\Carbon::parse($riwayat->tmt_selesai)->format('Y-m-d') : null,
                'keterangan'            => $riwayat->keterangan,
                'created_at'            => optional($riwayat->created_at)->format('Y-m-d H:i:s'),
                'updated_at'            => optional($riwayat->updated_at)->format('Y-m-d H:i:s'),
            ]
        ], 200);
    }

    /**
     * Filter riwayat tugas tambahan berdasarkan riwayat_jabatan_id.
     * READ-ONLY: Hanya untuk melihat data
     */
    public function byRiwayatJabatan($riwayatJabatanId)
    {
        $riwayat = RiwayatTugasTambahan::with(['tugasTambahan.unitKerja'])
            ->where('riwayat_jabatan_id', $riwayatJabatanId)
            ->whereNull('deleted_at')
            ->orderBy('tmt_mulai', 'desc')
            ->get()
            ->map(function ($r) {
                return [
                    'id'                    => $r->id,
                    'riwayat_jabatan_id'    => $r->riwayat_jabatan_id,
                    'tugas_tambahan_id'     => $r->tugas_tambahan_id,
                    'nama_tugas'            => optional($r->tugasTambahan)->nama_tugas,
                    'nama_unit'             => optional($r->tugasTambahan->unitKerja)->nama_unit ?? null,
                    'tmt_mulai'             => $r->tmt_mulai ? \Carbon\Carbon::parse($r->tmt_mulai)->format('Y-m-d') : null,
                    'tmt_selesai'           => $r->tmt_selesai ? \Carbon\Carbon::parse($r->tmt_selesai)->format('Y-m-d') : null,
                    'keterangan'            => $r->keterangan,
                    'created_at'            => optional($r->created_at)->format('Y-m-d H:i:s'),
                    'updated_at'            => optional($r->updated_at)->format('Y-m-d H:i:s'),
                ];
            });

        return response()->json([
            'success' => true,
            'message' => 'Data riwayat tugas tambahan berhasil ditampilkan.',
            'data'    => $riwayat
        ], 200);
    }

    /**
     * Filter riwayat tugas tambahan berdasarkan tugas_tambahan_id.
     * READ-ONLY: Hanya untuk melihat data
     */
    public function byTugasTambahan($tugasTambahanId)
    {
        $riwayat = RiwayatTugasTambahan::with(['riwayatJabatan.profile'])
            ->where('tugas_tambahan_id', $tugasTambahanId)
            ->whereNull('deleted_at')
            ->orderBy('tmt_mulai', 'desc')
            ->get()
            ->map(function ($r) {
                return [
                    'id'                    => $r->id,
                    'riwayat_jabatan_id'    => $r->riwayat_jabatan_id,
                    'pegawai_nama'          => optional($r->riwayatJabatan->profile)->nama_lengkap ?? optional($r->riwayatJabatan->profile)->nama ?? null,
                    'pegawai_nip'           => optional($r->riwayatJabatan->profile)->nip ?? null,
                    'jabatan_nama'          => optional($r->riwayatJabatan->jabatan)->nama_jabatan ?? null,
                    'tugas_tambahan_id'     => $r->tugas_tambahan_id,
                    'tmt_mulai'             => $r->tmt_mulai ? \Carbon\Carbon::parse($r->tmt_mulai)->format('Y-m-d') : null,
                    'tmt_selesai'           => $r->tmt_selesai ? \Carbon\Carbon::parse($r->tmt_selesai)->format('Y-m-d') : null,
                    'keterangan'            => $r->keterangan,
                    'created_at'            => optional($r->created_at)->format('Y-m-d H:i:s'),
                    'updated_at'            => optional($r->updated_at)->format('Y-m-d H:i:s'),
                ];
            });

        return response()->json([
            'success' => true,
            'message' => 'Data riwayat tugas tambahan berhasil ditampilkan.',
            'data'    => $riwayat
        ], 200);
    }
}