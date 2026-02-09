<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Profile;
use App\Models\Keluarga;
use App\Models\RiwayatJabatan;
use App\Models\RiwayatPendidikan;
use App\Models\RiwayatTugasTambahan;
use App\Models\DokumenKeluarga;
use App\Models\DokumenJabatan;
use App\Models\DokumenPendidikan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DashboardAdminController extends Controller
{
    /**
     * Fallback method untuk root route dashboard
     */
    public function index()
    {
        return $this->overview();
    }

    /**
     * GET: Overview statistik dashboard admin
     * READ-ONLY: Hanya untuk melihat data
     */
    public function overview()
    {
        try {
            // Statistik Utama
            $totalPegawai = Profile::count();
            $totalKeluarga = Keluarga::count();
            $totalRiwayatJabatan = RiwayatJabatan::count();
            $totalRiwayatPendidikan = RiwayatPendidikan::count();
            $totalTugasTambahan = RiwayatTugasTambahan::count();

            // Dokumen
            $totalDokumenKeluarga = DokumenKeluarga::count();
            $totalDokumenJabatan = DokumenJabatan::count();
            $totalDokumenPendidikan = DokumenPendidikan::count();

            $data = [
                'statistics' => [
                    'pegawai' => [
                        'total' => $totalPegawai,
                    ],
                    'keluarga' => [
                        'total' => $totalKeluarga,
                        'suami' => Keluarga::where('hubungan', 'suami')->count(),
                        'istri' => Keluarga::where('hubungan', 'istri')->count(),
                        'anak' => Keluarga::where('hubungan', 'anak')->count(),
                    ],
                    'riwayat' => [
                        'jabatan' => $totalRiwayatJabatan,
                        'pendidikan' => $totalRiwayatPendidikan,
                        'tugas_tambahan' => $totalTugasTambahan,
                    ],
                    'dokumen' => [
                        'keluarga' => $totalDokumenKeluarga,
                        'jabatan' => $totalDokumenJabatan,
                        'pendidikan' => $totalDokumenPendidikan,
                        'total' => $totalDokumenKeluarga + $totalDokumenJabatan + $totalDokumenPendidikan,
                    ],
                ],
                'summary' => [
                    'pegawai_terdaftar' => $totalPegawai,
                    'anggota_keluarga' => $totalKeluarga,
                    'riwayat_tercatat' => $totalRiwayatJabatan + $totalRiwayatPendidikan + $totalTugasTambahan,
                    'dokumen_terupload' => $totalDokumenKeluarga + $totalDokumenJabatan + $totalDokumenPendidikan,
                ],
            ];

            return response()->json([
                'success' => true,
                'message' => 'Data overview dashboard berhasil diambil.',
                'data' => $data
            ], 200);

        } catch (\Throwable $e) {
            \Log::error('Dashboard Overview Error', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengambil data dashboard.',
                'debug' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    /**
     * GET: Statistik pegawai berdasarkan unit kerja
     * READ-ONLY: Hanya untuk melihat data
     */
    public function statistikUnitKerja(Request $request)
    {
        try {
            $limit = $request->query('limit', 10);

            // Periksa apakah tabel unit_kerja ada
            if (!Schema::hasTable('unit_kerja')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tabel unit_kerja tidak ditemukan.',
                    'debug' => 'Pastikan tabel unit_kerja sudah dibuat di database.'
                ], 500);
            }

            $statistik = DB::table('pegawai')
                ->select(
                    'unit_kerja_id',
                    DB::raw('unit_kerja.nama_unit as nama_unit_kerja'),
                    DB::raw('COUNT(*) as total_pegawai')
                )
                ->join('unit_kerja', 'pegawai.unit_kerja_id', '=', 'unit_kerja.id')
                ->whereNotNull('unit_kerja_id')
                ->groupBy('unit_kerja_id', 'unit_kerja.nama_unit')
                ->orderBy('total_pegawai', 'desc')
                ->limit($limit)
                ->get();

            // Total keseluruhan
            $totalPegawai = DB::table('pegawai')->count();

            return response()->json([
                'success' => true,
                'message' => 'Statistik pegawai berdasarkan unit kerja berhasil diambil.',
                'data' => [
                    'statistik' => $statistik,
                    'total_pegawai' => $totalPegawai,
                    'total_unit' => $statistik->count(),
                ]
            ], 200);

        } catch (\Throwable $e) {
            \Log::error('Dashboard Statistik Unit Kerja Error', [
                'message' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengambil data statistik.',
                'debug' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    /**
     * GET: Statistik pegawai berdasarkan status kepegawaian
     * READ-ONLY: Hanya untuk melihat data
     */
    public function statistikStatusKepegawaian()
    {
        try {
            if (!Schema::hasTable('status_kepegawaian')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tabel status_kepegawaian tidak ditemukan.'
                ], 500);
            }

            $statistik = DB::table('pegawai')
                ->select(
                    'status_kepegawaian_id',
                    DB::raw('status_kepegawaian.nama_status as nama_status_kepegawaian'),
                    DB::raw('COUNT(*) as total_pegawai')
                )
                ->join('status_kepegawaian', 'pegawai.status_kepegawaian_id', '=', 'status_kepegawaian.id')
                ->whereNotNull('status_kepegawaian_id')
                ->groupBy('status_kepegawaian_id', 'status_kepegawaian.nama_status')
                ->orderBy('total_pegawai', 'desc')
                ->get();

            return response()->json([
                'success' => true,
                'message' => 'Statistik pegawai berdasarkan status kepegawaian berhasil diambil.',
                'data' => $statistik
            ], 200);

        } catch (\Throwable $e) {
            \Log::error('Dashboard Statistik Status Kepegawaian Error', [
                'message' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengambil data statistik.',
                'debug' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    /**
     * GET: Statistik pegawai berdasarkan golongan
     * READ-ONLY: Hanya untuk melihat data
     */
    public function statistikGolongan()
    {
        try {
            if (!Schema::hasTable('golongan')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tabel golongan tidak ditemukan.'
                ], 500);
            }

            $statistik = DB::table('pegawai')
                ->select(
                    'golongan_id',
                    DB::raw('golongan.nama_golongan as nama_golongan'),
                    DB::raw('COUNT(*) as total_pegawai')
                )
                ->join('golongan', 'pegawai.golongan_id', '=', 'golongan.id')
                ->whereNotNull('golongan_id')
                ->groupBy('golongan_id', 'golongan.nama_golongan')
                ->orderBy('golongan.id', 'asc')
                ->get();

            return response()->json([
                'success' => true,
                'message' => 'Statistik pegawai berdasarkan golongan berhasil diambil.',
                'data' => $statistik
            ], 200);

        } catch (\Throwable $e) {
            \Log::error('Dashboard Statistik Golongan Error', [
                'message' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengambil data statistik.',
                'debug' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    /**
     * GET: Statistik riwayat jabatan
     * READ-ONLY: Hanya untuk melihat data
     */
    public function statistikRiwayatJabatan()
    {
        try {
            $total = RiwayatJabatan::count();
            
            // Cek apakah kolom is_aktif ada
            $hasIsAktif = Schema::hasColumn('riwayat_jabatan', 'is_aktif');
            
            if ($hasIsAktif) {
                $aktif = RiwayatJabatan::where('is_aktif', true)->count();
                $tidakAktif = $total - $aktif;
            } else {
                $aktif = 0;
                $tidakAktif = $total;
            }

            // Statistik berdasarkan jabatan
            if (Schema::hasTable('jabatan')) {
                $statistikJabatan = DB::table('riwayat_jabatan')
                    ->select(
                        'jabatan_id',
                        DB::raw('jabatan.nama_jabatan as nama_jabatan'),
                        DB::raw('COUNT(*) as total')
                    )
                    ->join('jabatan', 'riwayat_jabatan.jabatan_id', '=', 'jabatan.id')
                    ->whereNotNull('jabatan_id')
                    ->groupBy('jabatan_id', 'jabatan.nama_jabatan')
                    ->orderBy('total', 'desc')
                    ->limit(10)
                    ->get();
            } else {
                $statistikJabatan = [];
            }

            return response()->json([
                'success' => true,
                'message' => 'Statistik riwayat jabatan berhasil diambil.',
                'data' => [
                    'summary' => [
                        'total' => $total,
                        'aktif' => $aktif,
                        'tidak_aktif' => $tidakAktif,
                        'persentase_aktif' => $total > 0 ? round(($aktif / $total) * 100, 2) : 0,
                    ],
                    'statistik_jabatan' => $statistikJabatan,
                ]
            ], 200);

        } catch (\Throwable $e) {
            \Log::error('Dashboard Statistik Riwayat Jabatan Error', [
                'message' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengambil data statistik.',
                'debug' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    /**
     * GET: Statistik riwayat pendidikan
     * READ-ONLY: Hanya untuk melihat data
     */
    public function statistikRiwayatPendidikan()
    {
        try {
            $total = RiwayatPendidikan::count();

            // Statistik berdasarkan tingkat pendidikan
            if (Schema::hasTable('pendidikan')) {
                $statistikPendidikan = DB::table('riwayat_pendidikan')
                    ->select(
                        'pendidikan_id',
                        DB::raw('pendidikan.nama_pendidikan as nama_pendidikan'),
                        DB::raw('COUNT(*) as total')
                    )
                    ->join('pendidikan', 'riwayat_pendidikan.pendidikan_id', '=', 'pendidikan.id')
                    ->whereNotNull('pendidikan_id')
                    ->groupBy('pendidikan_id', 'pendidikan.nama_pendidikan')
                    ->orderBy('pendidikan.id', 'asc')
                    ->get();
            } else {
                $statistikPendidikan = [];
            }

            // Statistik berdasarkan tahun lulus (5 tahun terakhir)
            $tahunSekarang = date('Y');
            $statistikTahun = [];
            for ($i = 0; $i < 5; $i++) {
                $tahun = $tahunSekarang - $i;
                $count = RiwayatPendidikan::whereYear('tahun_lulus', $tahun)->count();
                $statistikTahun[] = [
                    'tahun' => $tahun,
                    'total' => $count,
                ];
            }

            return response()->json([
                'success' => true,
                'message' => 'Statistik riwayat pendidikan berhasil diambil.',
                'data' => [
                    'total' => $total,
                    'statistik_pendidikan' => $statistikPendidikan,
                    'statistik_tahun' => array_reverse($statistikTahun),
                ]
            ], 200);

        } catch (\Throwable $e) {
            \Log::error('Dashboard Statistik Riwayat Pendidikan Error', [
                'message' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengambil data statistik.',
                'debug' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    /**
     * GET: Statistik keluarga pegawai
     * READ-ONLY: Hanya untuk melihat data
     */
    public function statistikKeluarga()
    {
        try {
            $totalKeluarga = Keluarga::count();
            $totalPegawai = Profile::count();

            // Rata-rata anggota keluarga per pegawai
            $rataRataKeluarga = $totalPegawai > 0 ? round($totalKeluarga / $totalPegawai, 2) : 0;

            // Statistik berdasarkan hubungan
            $statistikHubungan = [
                'suami' => Keluarga::where('hubungan', 'suami')->count(),
                'istri' => Keluarga::where('hubungan', 'istri')->count(),
                'anak' => Keluarga::where('hubungan', 'anak')->count(),
            ];

            // Statistik anak berdasarkan status
            $statistikAnak = [
                'kandung' => Keluarga::where('hubungan', 'anak')
                    ->where('status_anak', 'kandung')
                    ->count(),
                'tiri' => Keluarga::where('hubungan', 'anak')
                    ->where('status_anak', 'tiri')
                    ->count(),
                'angkat' => Keluarga::where('hubungan', 'anak')
                    ->where('status_anak', 'angkat')
                    ->count(),
            ];

            // Cek apakah kolom tertanggung ada
            $hasTertanggung = Schema::hasColumn('keluarga', 'tertanggung');
            
            if ($hasTertanggung) {
                $statistikTertanggung = [
                    'ya' => Keluarga::where('tertanggung', true)->count(),
                    'tidak' => Keluarga::where('tertanggung', false)->count(),
                ];
            } else {
                $statistikTertanggung = [
                    'ya' => 0,
                    'tidak' => 0,
                ];
            }

            return response()->json([
                'success' => true,
                'message' => 'Statistik keluarga pegawai berhasil diambil.',
                'data' => [
                    'summary' => [
                        'total_keluarga' => $totalKeluarga,
                        'total_pegawai' => $totalPegawai,
                        'rata_rata_keluarga_per_pegawai' => $rataRataKeluarga,
                    ],
                    'statistik_hubungan' => $statistikHubungan,
                    'statistik_anak' => $statistikAnak,
                    'statistik_tertanggung' => $statistikTertanggung,
                ]
            ], 200);

        } catch (\Throwable $e) {
            \Log::error('Dashboard Statistik Keluarga Error', [
                'message' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengambil data statistik.',
                'debug' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    /**
     * GET: Data terbaru/recent activities
     * READ-ONLY: Hanya untuk melihat data
     */
    public function recentActivities(Request $request)
    {
        try {
            $limit = $request->query('limit', 10);

            // Recent pegawai
            $recentPegawai = Profile::with(['pegawai.jabatan', 'pegawai.unitKerja'])
                ->orderBy('created_at', 'desc')
                ->limit($limit)
                ->get()
                ->map(function ($p) {
                    return [
                        'id' => $p->id,
                        'nama' => $p->nama_lengkap,
                        'nip' => $p->nip,
                        'jabatan' => optional($p->pegawai->jabatan)->nama_jabatan ?? 'N/A',
                        'unit_kerja' => optional($p->pegawai->unitKerja)->nama_unit ?? 'N/A',
                        'created_at' => $p->created_at->format('Y-m-d H:i:s'),
                    ];
                });

            // Recent riwayat jabatan
            $recentJabatan = RiwayatJabatan::with(['profile', 'jabatan'])
                ->orderBy('created_at', 'desc')
                ->limit($limit)
                ->get()
                ->map(function ($r) {
                    return [
                        'id' => $r->id,
                        'pegawai' => optional($r->profile)->nama_lengkap ?? 'N/A',
                        'jabatan' => optional($r->jabatan)->nama_jabatan ?? 'N/A',
                        'tmt' => $r->tmt_jabatan ? \Carbon\Carbon::parse($r->tmt_jabatan)->format('Y-m-d') : null,
                        'created_at' => $r->created_at->format('Y-m-d H:i:s'),
                    ];
                });

            // Recent riwayat pendidikan
            $recentPendidikan = RiwayatPendidikan::with(['profile', 'pendidikan'])
                ->orderBy('created_at', 'desc')
                ->limit($limit)
                ->get()
                ->map(function ($r) {
                    return [
                        'id' => $r->id,
                        'pegawai' => optional($r->profile)->nama_lengkap ?? 'N/A',
                        'pendidikan' => optional($r->pendidikan)->nama_pendidikan ?? 'N/A',
                        'institusi' => $r->nama_institusi,
                        'tahun_lulus' => $r->tahun_lulus,
                        'created_at' => $r->created_at->format('Y-m-d H:i:s'),
                    ];
                });

            // Recent tugas tambahan
            $recentTugasTambahan = RiwayatTugasTambahan::with(['riwayatJabatan.profile', 'tugasTambahan'])
                ->orderBy('created_at', 'desc')
                ->limit($limit)
                ->get()
                ->map(function ($r) {
                    return [
                        'id' => $r->id,
                        'pegawai' => optional($r->riwayatJabatan->profile)->nama_lengkap ?? 'N/A',
                        'tugas' => optional($r->tugasTambahan)->nama_tugas ?? 'N/A',
                        'tmt_mulai' => $r->tmt_mulai ? \Carbon\Carbon::parse($r->tmt_mulai)->format('Y-m-d') : null,
                        'tmt_selesai' => $r->tmt_selesai ? \Carbon\Carbon::parse($r->tmt_selesai)->format('Y-m-d') : null,
                        'created_at' => $r->created_at->format('Y-m-d H:i:s'),
                    ];
                });

            return response()->json([
                'success' => true,
                'message' => 'Recent activities berhasil diambil.',
                'data' => [
                    'recent_pegawai' => $recentPegawai,
                    'recent_riwayat_jabatan' => $recentJabatan,
                    'recent_riwayat_pendidikan' => $recentPendidikan,
                    'recent_tugas_tambahan' => $recentTugasTambahan,
                ]
            ], 200);

        } catch (\Throwable $e) {
            \Log::error('Dashboard Recent Activities Error', [
                'message' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengambil data recent activities.',
                'debug' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    /**
     * GET: Chart data untuk dashboard (6 bulan terakhir)
     * READ-ONLY: Hanya untuk melihat data
     */
    public function chartData()
    {
        try {
            $months = [];
            $pegawaiData = [];
            $jabatanData = [];
            $pendidikanData = [];
            $keluargaData = [];

            // Generate 6 bulan terakhir
            for ($i = 5; $i >= 0; $i--) {
                $date = \Carbon\Carbon::now()->subMonths($i);
                $monthYear = $date->format('Y-m');
                $monthName = $date->format('M Y');

                $months[] = $monthName;

                // Data pegawai per bulan
                $pegawaiData[] = Profile::whereYear('created_at', $date->year)
                    ->whereMonth('created_at', $date->month)
                    ->count();

                // Data riwayat jabatan per bulan
                $jabatanData[] = RiwayatJabatan::whereYear('created_at', $date->year)
                    ->whereMonth('created_at', $date->month)
                    ->count();

                // Data riwayat pendidikan per bulan
                $pendidikanData[] = RiwayatPendidikan::whereYear('created_at', $date->year)
                    ->whereMonth('created_at', $date->month)
                    ->count();

                // Data keluarga per bulan
                $keluargaData[] = Keluarga::whereYear('created_at', $date->year)
                    ->whereMonth('created_at', $date->month)
                    ->count();
            }

            return response()->json([
                'success' => true,
                'message' => 'Chart data berhasil diambil.',
                'data' => [
                    'labels' => $months,
                    'datasets' => [
                        'pegawai' => $pegawaiData,
                        'riwayat_jabatan' => $jabatanData,
                        'riwayat_pendidikan' => $pendidikanData,
                        'keluarga' => $keluargaData,
                    ],
                ]
            ], 200);

        } catch (\Throwable $e) {
            \Log::error('Dashboard Chart Data Error', [
                'message' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengambil chart data.',
                'debug' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    /**
     * GET: Quick stats untuk widget dashboard
     * READ-ONLY: Hanya untuk melihat data
     */
    public function quickStats()
    {
        try {
            $stats = [
                'total_pegawai' => Profile::count(),
                'total_keluarga' => Keluarga::count(),
                'total_dokumen' => DokumenKeluarga::count() +
                                   DokumenJabatan::count() +
                                   DokumenPendidikan::count(),
                'riwayat_jabatan' => RiwayatJabatan::count(),
                'riwayat_pendidikan' => RiwayatPendidikan::count(),
                'tugas_tambahan' => RiwayatTugasTambahan::count(),
            ];

            return response()->json([
                'success' => true,
                'message' => 'Quick stats berhasil diambil.',
                'data' => $stats
            ], 200);

        } catch (\Throwable $e) {
            \Log::error('Dashboard Quick Stats Error', [
                'message' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengambil quick stats.',
                'debug' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }
}