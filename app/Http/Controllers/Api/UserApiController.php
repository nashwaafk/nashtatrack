<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Controller API Akun Karyawan.
 *
 * Menyediakan endpoint JSON untuk mengambil data akun karyawan beserta
 * jumlah tugas yang dimiliki:
 * 1. Filter data    → pencarian kata kunci (q: nama/email/NIK), role, status, per_page
 * 2. Ringkasan data → jumlah tugas (tasks_count) pada detail akun karyawan
 *
 * Route : GET /api/users       → index() : daftar akun karyawan + paginasi
 *         GET /api/users/{id}  → show()  : detail satu akun karyawan + jumlah tugas
 */
class UserApiController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', 'in:'.implode(',', array_keys(User::ROLES))],
            'status' => ['nullable', 'in:Aktif,Nonaktif'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $users = User::query()
            ->when($filters['q'] ?? null, fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'like', "%{$s}%")
                ->orWhere('email', 'like', "%{$s}%")->orWhere('nik', 'like', "%{$s}%")))
            ->when($filters['role'] ?? null, fn ($q, $r) => $q->where('role', $r))
            ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->orderBy('name')
            ->paginate($filters['per_page'] ?? 10)
            ->withQueryString();

        return UserResource::collection($users);
    }

    public function show(User $user): UserResource
    {
        return new UserResource($user->loadCount('tasks'));
    }
}