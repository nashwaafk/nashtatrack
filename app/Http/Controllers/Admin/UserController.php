<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UserRequest;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** CRUD master data Karyawan/Akun (fitur wajib 03) */
class UserController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q'));
        $role = $request->query('role', 'Semua');
        $sort = $request->query('sort', 'name');

        $users = User::query()
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w
                ->where('name', 'like', "%{$q}%")->orWhere('nik', 'like', "%{$q}%")
                ->orWhere('username', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%")))
            ->when($role !== 'Semua', fn ($query) => $query->where('role', $role))
            ->when($sort === 'nik', fn ($query) => $query->orderBy('nik'))
            ->when($sort === 'joined', fn ($query) => $query->orderByDesc('joined_at'))
            ->orderBy('name')
            ->paginate(10)->withQueryString();

        return view('admin.users.index', compact('users', 'q', 'role', 'sort'));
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

        // Gaji baru diisi → upah lembur yang belum punya nilai dihitung
        if ($user->wasChanged('salary')) {
            app(\App\Services\OvertimeService::class)->refreshPay($user);
        }

        return redirect()->route('admin.users.index')->with('success', 'Data akun diperbarui.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'Akun yang sedang digunakan tidak dapat dihapus.');
        }
        if ($user->tasks()->exists() || $user->timesheets()->exists() || $user->overtimes()->exists()) {
            return back()->with('error', 'Akun memiliki riwayat tugas/laporan harian/lembur. Nonaktifkan akun sebagai gantinya.');
        }

        $user->delete();

        return redirect()->route('admin.users.index')->with('success', 'Akun dihapus.');
    }
}
