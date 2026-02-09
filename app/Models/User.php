<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    protected $table = 'users';
    protected $primaryKey = 'id';

    /**
     * Kolom yang bisa diisi massal
     */
    protected $fillable = [
        'profile_id',
        'username',
        'email',
        'password',
        'role_id',
        'is_active',
    ];

    /**
     * Kolom tersembunyi saat serialisasi
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Casting kolom
     */
    protected $casts = [
        'is_active'  => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    /**
     * ==========================
     * RELATIONS
     * ==========================
     */

    // Role user
    public function role()
    {
        return $this->belongsTo(Role::class, 'role_id', 'id');
    }

    // User → Profile
    public function profile()
    {
        return $this->belongsTo(Profile::class, 'profile_id', 'id');
    }

    /**
     * User → Pegawai (LEWAT Profile)
     *
     * users.profile_id  → profiles.id
     * profiles.id       → pegawai.profile_id
     */
    public function pegawai()
    {
        return $this->hasOneThrough(
            Pegawai::class,   // Model tujuan
            Profile::class,   // Model perantara
            'id',             // profiles.id
            'profile_id',     // pegawai.profile_id
            'profile_id',     // users.profile_id
            'id'              // profiles.id
        );
    }

    /**
     * Helper cek role user
     */
    public function hasRole(string $roleKode): bool
    {
        return strtolower(optional($this->role)->kode_role ?? '') === strtolower($roleKode);
    }
}
