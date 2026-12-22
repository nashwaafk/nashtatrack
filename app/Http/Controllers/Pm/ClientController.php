<?php

namespace App\Http\Controllers\Pm;

use App\Http\Controllers\Controller;
use App\Http\Requests\ClientRequest;
use App\Models\Client;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Controller CRUD master data Klien (fitur wajib 03) — khusus peran Project Manager.
 *
 * Route (Route::resource 'clients', tanpa show) dengan prefix /pm:
 *   GET    /pm/clients              → index()   : daftar klien + cari & filter
 *   GET    /pm/clients/create       → create()  : form tambah klien
 *   POST   /pm/clients              → store()   : simpan klien baru        (Create)
 *   GET    /pm/clients/{id}/edit    → edit()    : form ubah klien
 *   PUT    /pm/clients/{id}         → update()  : simpan perubahan         (Update)
 *   DELETE /pm/clients/{id}         → destroy() : hapus klien              (Delete)
 */
class ClientController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q'));
        $sector = $request->query('sector', 'Semua');

        $clients = Client::query()
            ->withCount('projects')
            ->withSum('projects', 'contract_value')
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w
                ->where('code', 'like', "%{$q}%")
                ->orWhere('name', 'like', "%{$q}%")
                ->orWhere('pic_name', 'like', "%{$q}%")
                ->orWhere('email', 'like', "%{$q}%")))
            ->when($sector !== 'Semua', fn ($query) => $query->where('sector', $sector))
    
            ->orderBy('name')
            ->paginate(10)->withQueryString();

        return view('pm.clients.index', compact('clients', 'q', 'sector'));
    }

    public function create(): View
    {
        return view('pm.clients.form', ['client' => new Client(['sector' => 'Pemerintahan', 'procurement' => 'LPSE'])]);
    }

    public function store(ClientRequest $request): RedirectResponse
    {
        Client::create($request->validated() + ['code' => Client::nextCode()]);

        return redirect()->route('pm.clients.index')->with('success', 'Klien baru ditambahkan.');
    }

    public function edit(Client $client): View
    {
        return view('pm.clients.form', compact('client'));
    }

    public function update(ClientRequest $request, Client $client): RedirectResponse
    {
        $client->update($request->validated());

        return redirect()->route('pm.clients.index')->with('success', 'Data klien diperbarui.');
    }

    public function destroy(Client $client): RedirectResponse
    {
        if ($client->projects()->exists()) {
            return back()->with('error', 'Klien masih dipakai oleh proyek sehingga tidak dapat dihapus.');
        }

        $client->delete();

        return redirect()->route('pm.clients.index')->with('success', 'Klien dihapus.');
    }
}
