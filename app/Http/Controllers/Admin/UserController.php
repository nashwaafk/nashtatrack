<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UserRequest;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Controller Admin Master Data Karyawan / Akun.
 *
 * Menyediakan manajemen CRUD data karyawan/akun (fitur wajib 03) dengan
 * fitur pencarian, filter, validasi pembaruan kata sandi, dan proteksi hapus:
 * 1. Pencarian & filter → q (nama, NIK, username, email), role (default: Semua) + paginasi 10/halaman
 * 2. Pembaruan aman     → kata sandi tidak diubah jika kolom password dikosongkan saat update
 * 3. Proteksi hapus     → mencegah hapus akun yang sedang dipakai atau yang masih memiliki riwayat tugas
 *
 * Route : GET    /admin/users              → index()   : daftar karyawan + pencarian, filter & paginasi
 *         GET    /admin/users/create       → create()  : form tambah akun baru (nilai default engineer/Aktif)
 *         POST   /admin/users              → store()   : simpan akun baru
 *         GET    /admin/users/{user}       → show()    : detail akun + ringkasan jumlah tugas
 *         GET    /admin/users/{user}/edit  → edit()    : form ubah data akun
 *         PUT    /admin/users/{user}       → update()  : perbarui data akun
 *         DELETE /admin/users/{user}       → destroy() : hapus akun (dengan validasi proteksi)
 */
class UserController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q'));
        $role = $request->query('role', 'Semua');

        $users = User::query()
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w
                ->where('name', 'like', "%{$q}%")->orWhere('nik', 'like', "%{$q}%")
                ->orWhere('username', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%")))
            ->when($role !== 'Semua', fn ($query) => $query->where('role', $role))
            ->orderBy('name')
            ->paginate(10)->withQueryString();

        return view('admin.users.index', compact('users', 'q', 'role'));
    }

    public function create(): View
    {
        return view('admin.users.form', ['user' => new User(['role' => 'engineer', 'status' => 'Aktif', 'department' => 'Infrastructure', 'joined_at' => today()])]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        User::create($request->validated());

        return redirect()->route('admin.users.index')->with('success', 'Akun baru berhasil ditambahkan.');
    }

    public function show(User $user): View
    {
        return view('admin.users.show', [
            'user' => $user,
            'taskCount' => $user->tasks()->count(),
            'activeTaskCount' => $user->tasks()->where('status', '!=', Task::VERIFIED)->count(),
        ]);
    }

    public function edit(User $user): View
    {
        return view('admin.users.form', compact('user'));
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();
        if (empty($data['password'])) {
            unset($data['password']);   // kata sandi tidak diubah jika dikosongkan
        }

        $user->update($data);

        return redirect()->route('admin.users.index')->with('success', 'Data akun diperbarui.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'Akun yang sedang digunakan tidak dapat dihapus.');
        }

        if ($user->tasks()->exists()) {
            return back()->with('error', 'Akun memiliki riwayat tugas. Nonaktifkan akun sebagai gantinya.');
        }
        $user->delete();

        return redirect()->route('admin.users.index')->with('success', 'Akun dihapus.');
    }
}
