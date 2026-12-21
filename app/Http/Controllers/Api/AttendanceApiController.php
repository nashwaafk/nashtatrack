<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AttendanceResource;
use App\Models\Attendance;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** API Kehadiran — GET /api/attendances dan GET /api/attendances/{id}. Engineer hanya bisa melihat miliknya sendiri. */
class AttendanceApiController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $attendances = Attendance::query()
            ->with('user')
            ->when($request->user()->role === 'engineer', fn ($q) => $q->where('user_id', $request->user()->id))
            ->when($filters['user_id'] ?? null, fn ($q, $u) => $q->where('user_id', $u))
            ->when($filters['date'] ?? null, fn ($q, $d) => $q->whereDate('date', $d))
            ->when($filters['from'] ?? null, fn ($q, $d) => $q->whereDate('date', '>=', $d))
            ->when($filters['to'] ?? null, fn ($q, $d) => $q->whereDate('date', '<=', $d))
            ->orderByDesc('date')
            ->paginate($filters['per_page'] ?? 10)
            ->withQueryString();

        return AttendanceResource::collection($attendances);
    }

    public function show(Request $request, Attendance $attendance): AttendanceResource
    {
        abort_if($request->user()->role === 'engineer' && $attendance->user_id !== $request->user()->id, 404);

        return new AttendanceResource($attendance->load('user'));
    }
}