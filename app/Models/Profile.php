<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Profile extends Model
{
    use SoftDeletes, HasFactory;

    protected $table = 'profiles';

    protected $fillable = [
        'nip',
        'gelar_depan_1',
        'gelar_depan_2',
        'nama_lengkap',
        'gelar_belakang',
        'tempat_lahir',
        'tanggal_lahir',
        'jenis_kelamin',
        'agama_id',
        'pendidikan_id',
        'status_kawin_id',
        'alamat_1_id',
        'alamat_2_id',
        'kode_pos',
        'telepon',
        'tmt_cpns',
        'tmt_pns',
        'bank_id',
        'golongan_darah_id',
        'user_id',          
        'created_by',
        'updated_by',
        'deleted_by',
    ];

    protected $casts = [
        'tanggal_lahir' => 'date',
        'tmt_cpns' => 'date',
        'tmt_pns' => 'date',
        'deleted_at' => 'datetime',
    ];

    /* ===================== RELASI UTAMA ===================== */

    /**
     * Profile dimiliki oleh satu User
     * profiles.user_id → users.id
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Relasi ke tabel pegawai
     */
    public function pegawai(): HasOne
    {
        return $this->hasOne(Pegawai::class, 'profile_id');
    }

    /**
     * Relasi ke riwayat jabatan
     * profiles.id → riwayat_jabatan.profile_id
     */
    public function riwayatJabatan(): HasMany
    {
        return $this->hasMany(RiwayatJabatan::class, 'profile_id');
    }

    /* ===================== MASTER DATA ===================== */

    public function agama(): BelongsTo
    {
        return $this->belongsTo(Agama::class, 'agama_id');
    }

    public function pendidikan(): BelongsTo
    {
        return $this->belongsTo(Pendidikan::class, 'pendidikan_id');
    }

    public function statusKawin(): BelongsTo
    {
        return $this->belongsTo(StatusKawin::class, 'status_kawin_id');
    }

    public function bank(): BelongsTo
    {
        return $this->belongsTo(Bank::class, 'bank_id');
    }

    public function golonganDarah(): BelongsTo
    {
        return $this->belongsTo(GolonganDarah::class, 'golongan_darah_id');
    }

    /* ===================== ALAMAT ===================== */

    /**
     * Alamat utama
     */
    public function alamat1(): BelongsTo
    {
        return $this->belongsTo(DesaKelurahan::class, 'alamat_1_id');
    }

    /**
     * Alamat domisili
     */
    public function alamat2(): BelongsTo
    {
        return $this->belongsTo(DesaKelurahan::class, 'alamat_2_id');
    }
}