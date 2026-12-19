@extends('layouts.app')
@section('title', 'Kehadiran')

@section('content')
@php /** @var \Illuminate\Support\Carbon $date */ @endphp
<x-page-header title="Daily Attendance Management" subtitle="Filter kehadiran berdasarkan tanggal dan kompetensi.">
    <x-slot:actions><a href="{{ route('admin.corrections.index') }}" class="btn btn-soft">Tinjau koreksi →</a></x-slot:actions>
</x-page-header>

<div class="card">
    <form method="GET" class="nt-filter mb-4">
        <div>
            <label class="label" for="date">Tanggal</label>
            <input class="input" type="date" id="date" name="date" max="{{ today()->toDateString() }}" value="{{ $date->toDateString() }}" onchange="this.form.submit()">
        </div>
        <div>
            <label class="label" for="department">Kompetensi</label>
            <select class="input" id="department" name="department" onchange="this.form.submit()">
                @foreach (['Semua', ...$departments] as $d)
                    <option @selected($department === $d)>{{ $d }}</option>
                @endforeach
            </select>
        </div>
    </form>

    <div class="overflow-x-auto">
        <table class="table">
            <thead><tr><th>Karyawan</th><th>Bagian</th><th>Check-in</th><th>Check-out</th><th>Lokasi</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse ($rows as $row)
                <tr>
                    <td class="font-bold text-brand-navy">{{ $row['user']->name }}</td>
                    <td>{{ $row['user']->department }}</td>
                    <td>{{ \App\Models\Attendance::hm($row['attendance']?->check_in) }}</td>
                    <td>{{ \App\Models\Attendance::hm($row['attendance']?->check_out) }}</td>
                    <td class="min-w-[12rem] whitespace-normal text-xs">
                        @php $a = $row['attendance']; @endphp
                        @if ($a?->mapsUrl('in'))
                            <a href="{{ $a->mapsUrl('in') }}" target="_blank" rel="noopener" class="font-semibold text-brand-navy hover:text-brand-teal hover:underline" title="{{ $a->placeLabel('in') }}">{{ $a->shortPlace('in') }}</a>
                            <span class="text-brand-muted">Lihat peta ↗</span>
                        @else
                            {{ $a?->placeLabel('in') ?? '—' }}
                        @endif
                    </td>
                    <td><x-pill :status="$row['status']" /></td>
                    <td class="text-right">
                        @if ($a)
                            <button type="button" class="btn btn-danger btn-sm"
                                    data-delete="{{ route('admin.attendance.destroy', $a) }}" data-name="{{ $row['user']->name }}">Hapus</button>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="py-6 text-center">Tidak ada karyawan pada filter ini.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Pop-up konfirmasi hapus absensi --}}
<dialog id="delete-dialog" class="nt-dialog">
    <form method="POST" id="delete-form">
        @csrf @method('DELETE')
        <h2 class="text-lg font-black text-brand-navy">Hapus absensi <span id="delete-name"></span>?</h2>
        <p class="muted mt-1">Engineer akan menerima notifikasi untuk absen ulang.</p>
        <label class="label mt-4" for="reason">Alasan</label>
        <textarea class="input" id="reason" name="reason" rows="2" maxlength="200" required>Lokasi absensi tidak sesuai</textarea>
        <div class="mt-5 flex justify-end gap-2">
            <button type="button" class="btn btn-outline btn-sm" data-close>Batal</button>
            <button class="btn btn-danger btn-sm">Hapus absensi</button>
        </div>
    </form>
</dialog>

<style>
    .nt-dialog { margin: auto; width: min(460px, calc(100vw - 32px)); border: 0; border-radius: 1.25rem; padding: 1.5rem; color: #233956;
                 box-shadow: 0 30px 60px -20px rgba(37,70,109,.45); }
    .nt-dialog::backdrop { background: rgba(37,70,109,.35); backdrop-filter: blur(2px); }
</style>
@endsection

@push('scripts')
<script>
{
    const dlg = document.getElementById('delete-dialog');
    document.querySelectorAll('[data-delete]').forEach((btn) => btn.addEventListener('click', () => {
        document.getElementById('delete-form').action = btn.dataset.delete;
        document.getElementById('delete-name').textContent = btn.dataset.name;
        dlg.showModal();
    }));
    dlg.querySelector('[data-close]').addEventListener('click', () => dlg.close());
    dlg.addEventListener('click', (e) => { if (e.target === dlg) dlg.close(); });
}
</script>
@endpush
