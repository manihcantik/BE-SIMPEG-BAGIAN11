<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Models\Role;

class CheckRole
{
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        $user = $request->user();

        // Tidak login
        if (! $user) {
            return response()->json([
                'message' => 'Unauthenticated'
            ], 401);
        }

        // Cek apakah user punya role_id
        if (empty($user->role_id)) {
            return response()->json([
                'message' => 'Akses ditolak - User tidak memiliki role'
            ], 403);
        }

        // Query langsung ke tabel roles berdasarkan role_id
        $role = Role::where('id', $user->role_id)->first();

        // Jika role tidak ditemukan di database
        if (! $role) {
            return response()->json([
                'message' => 'Akses ditolak - Role tidak valid'
            ], 403);
        }

        // Ambil kode_role dan ubah ke lowercase
        $userRole = strtolower($role->kode_role ?? '');

        // Jika kode_role kosong
        if (empty($userRole)) {
            return response()->json([
                'message' => 'Akses ditolak - Role tidak memiliki kode_role'
            ], 403);
        }

        // Ubah daftar role yang diizinkan ke lowercase juga
        $allowedRoles = array_map('strtolower', $roles);

        // Cek apakah role user termasuk dalam daftar yang diizinkan
        if (! in_array($userRole, $allowedRoles, true)) {
            return response()->json([
                'message' => "Akses ditolak - Role '{$userRole}' tidak diizinkan. Role yang diizinkan: " . implode(', ', $allowedRoles)
            ], 403);
        }

        return $next($request);
    }
}