<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ClientResource;
use App\Models\Client;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Controller API Klien.
 *
 * Menyediakan endpoint JSON untuk mengambil data klien beserta ringkasan
 * proyek yang dimiliki:
 * 1. Ringkasan data → jumlah proyek dan total nilai kontrak per klien
 * 2. Filter data    → pencarian kata kunci (q), sektor (sector), per_page
 *
 * Route : GET /api/clients       → index() : daftar klien + paginasi
 *         GET /api/clients/{id}  → show()  : detail satu klien + daftar proyeknya
 */
class ClientApiController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'sector' => ['nullable', 'string', 'max:50'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $clients = Client::query()
            ->withCount('projects')
            ->withSum('projects', 'contract_value')
            ->when($filters['q'] ?? null, fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'like', "%{$s}%")
                ->orWhere('code', 'like', "%{$s}%")->orWhere('pic_name', 'like', "%{$s}%")))
            ->when($filters['sector'] ?? null, fn ($q, $s) => $q->where('sector', $s))
            ->orderBy('name')
            ->paginate($filters['per_page'] ?? 10)
            ->withQueryString();

        return ClientResource::collection($clients);
    }

    public function show(Client $client): ClientResource
    {
        return new ClientResource($client->loadCount('projects')->loadSum('projects', 'contract_value')->load('projects'));
    }
}