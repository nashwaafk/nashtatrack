@extends('layouts.app')
@section('title', $overtime->exists ? 'Ubah Pengajuan Lembur' : 'Ajukan Lembur')

@php
    $inlineErrors = true;   // error ditampilkan per kolom
    $date = old('work_date', $overtime->work_date?->toDateString());
    $holidayChecked = old('public_holiday', $overtime->exists && $overtime->isHoliday() && ! $overtime->work_date->isWeekend());
@endphp

@section('content')
<x-page-header :title="$overtime->exists ? 'Ubah '.$overtime->number : 'Ajukan lembur'"
               subtitle="Isi jadwal lembur. Durasi, batas, dan estimasi upah dihitung otomatis saat Anda mengetik." />

<form method="POST" novalidate
      action="{{ $overtime->exists ? route('engineer.overtimes.update', $overtime) : route('engineer.overtimes.store') }}">
    @csrf
    @if ($overtime->exists) @method('PUT') @endif

    <div class="grid gap-5 xl:grid-cols-[1.2fr_.8fr]">
        <div class="card">
            {{-- Langkah 1: kapan --}}
            <p class="eyebrow">Langkah 1 · Kapan lembur?</p>
            <div class="mt-2 grid gap-4 md:grid-cols-3">
                <div>
                    <label class="label" for="work_date">Tanggal *</label>
                    <input class="input" type="date" id="work_date" name="work_date" value="{{ $date }}"
                           min="{{ today()->subDays($cfg['backdate_days'])->toDateString() }}" max="{{ today()->addDays($cfg['advance_days'])->toDateString() }}">
                    @error('work_date') <p class="error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label" for="start_time">Jam mulai *</label>
                    <input class="input" type="time" id="start_time" name="start_time" step="900"
                           value="{{ old('start_time', substr((string) $overtime->start_time, 0, 5)) }}">
                    @error('start_time') <p class="error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label" for="end_time">Jam selesai *</label>
                    <input class="input" type="time" id="end_time" name="end_time" step="900"
                           value="{{ old('end_time', substr((string) $overtime->end_time, 0, 5)) }}">
                    @error('end_time') <p class="error">{{ $message }}</p> @enderror
                </div>
            </div>

            <label class="mt-4 flex items-center gap-2 text-sm font-semibold text-brand-ink">
                <input type="hidden" name="public_holiday" value="0">
                <input type="checkbox" id="public_holiday" name="public_holiday" value="1" class="h-4 w-4 accent-brand-teal" @checked($holidayChecked)>
                Tanggal ini hari libur resmi (tanggal merah)
            </label>
            <p class="mt-1 text-xs text-brand-muted">Sabtu & Minggu otomatis dihitung sebagai hari libur.</p>

            {{-- Langkah 2: untuk apa --}}
            <p class="eyebrow mt-6">Langkah 2 · Untuk pekerjaan apa?</p>
            <div class="mt-2 grid gap-4">
                <div>
                    <label class="label" for="project_id">Proyek (opsional)</label>
                    <select class="input" id="project_id" name="project_id">
                        <option value="">— Pekerjaan internal / tanpa proyek —</option>
                        @foreach ($projects as $project)
                            <option value="{{ $project->id }}" @selected((string) old('project_id', $overtime->project_id) === (string) $project->id)>{{ $project->name }} · {{ $project->code }}</option>
                        @endforeach
                    </select>
                    @error('project_id') <p class="error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label" for="reason">Alasan & pekerjaan yang dikerjakan *</label>
                    <textarea class="input" id="reason" name="reason" rows="3" maxlength="300"
                              placeholder="mis. Deploy aplikasi ke server produksi di luar jam operasional klien">{{ old('reason', $overtime->reason) }}</textarea>
                    @error('reason') <p class="error">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="mt-6 flex flex-wrap justify-end gap-2">
                <a href="{{ $overtime->exists ? route('engineer.overtimes.show', $overtime) : route('engineer.overtimes.index') }}" class="btn btn-outline">Batal</a>
                <button class="btn btn-primary">{{ $overtime->exists ? 'Simpan perubahan' : 'Ajukan ke PM' }}</button>
            </div>
        </div>

        {{-- KALKULATOR OTOMATIS (JavaScript) — rumus sama dengan App\Support\OvertimePay --}}
        <div class="space-y-5">
            <div class="card">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <p class="label">Durasi lembur</p>
                        <p class="text-3xl font-black text-brand-navy" id="calc-duration">0 jam</p>
                    </div>
                    <span id="calc-day" class="rounded-full bg-teal-50 px-2.5 py-1 text-[11px] font-extrabold text-teal-700">Hari kerja</span>
                </div>

                <div id="calc-week-box" class="mt-4">
                    <div class="flex justify-between text-xs font-semibold text-slate-500">
                        <span>Lembur hari kerja minggu ini</span><span id="calc-week-text">0 / {{ $cfg['max_weekly'] }} jam</span>
                    </div>
                    <div class="bar mt-1"><div id="calc-week-bar" class="h-full rounded-full bg-brand-teal" style="width:0%"></div></div>
                </div>

                <ul id="calc-checks" class="mt-4 space-y-1.5 text-sm"></ul>
            </div>

            <div class="card">
                <p class="label">Rincian pengali (PP 35/2021)</p>
                <div id="calc-tiers" class="mt-2 space-y-1 text-sm"></div>
                <div class="mt-4 rounded-2xl bg-brand-navy p-4 text-white">
                    @if ($hourlyRate)
                        <p class="text-xs text-white/70">Upah sejam (gaji ÷ 173) = {{ rupiah($hourlyRate) }}</p>
                        <p class="mt-1 text-xs text-white/70">Estimasi upah lembur</p>
                        <p class="text-2xl font-black" id="calc-pay">Rp 0</p>
                        <p class="mt-1 text-[11px] text-white/60">Nilai final dihitung dari jam check-out pada hari lembur.</p>
                    @else
                        <p class="text-sm">Gaji belum diisi Admin/HR. Estimasi upah belum tersedia, jam tetap tercatat.</p>
                    @endif
                </div>
            </div>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
{
    const cfg = @json($cfg);                 // batas & jam kerja normal
    const weekUsage = @json($weekUsage);     // { 'YYYY-MM-DD (Senin)': jam }
    const rate = {{ (int) $hourlyRate }};
    const tiers = { 'Hari kerja': [[1, 1.5], [Infinity, 2]], 'Hari libur': [[8, 2], [1, 3], [Infinity, 4]] };
    const $ = id => document.getElementById(id);
    const fmt = n => (Math.round(n * 100) / 100).toLocaleString('id-ID');
    const toMin = t => { const [h, m] = (t || '0:0').split(':').map(Number); return h * 60 + m; };
    const durasi = h => { const m = Math.round(h * 60), j = Math.floor(m / 60), r = m % 60;
        return m === 0 ? '0 jam' : (r === 0 ? j + ' jam' : (j === 0 ? r + ' mnt' : j + ' jam ' + r + ' mnt')); };
    const monday = d => { const x = new Date(d + 'T00:00:00'); const day = (x.getDay() + 6) % 7; x.setDate(x.getDate() - day);
        return x.getFullYear() + '-' + String(x.getMonth() + 1).padStart(2, '0') + '-' + String(x.getDate()).padStart(2, '0'); };

    function calc() {
        const date = $('work_date').value;
        const start = $('start_time').value, end = $('end_time').value;
        const hours = start && end ? Math.max(0, (toMin(end) - toMin(start)) / 60) : 0;
        const weekend = date ? [0, 6].includes(new Date(date + 'T00:00:00').getDay()) : false;
        const dayType = weekend || $('public_holiday').checked ? 'Hari libur' : 'Hari kerja';
        const holiday = dayType === 'Hari libur';

        $('calc-duration').textContent = durasi(hours);
        $('calc-day').textContent = dayType;
        $('calc-day').className = 'rounded-full px-2.5 py-1 text-[11px] font-extrabold ' + (holiday ? 'bg-orange-50 text-orange-600' : 'bg-teal-50 text-teal-700');

        // Batas mingguan (hari kerja saja)
        const used = date ? (weekUsage[monday(date)] || 0) : 0;
        const after = used + (holiday ? 0 : hours);
        $('calc-week-box').style.opacity = holiday ? .45 : 1;
        $('calc-week-text').textContent = fmt(after) + ' / ' + cfg.max_weekly + ' jam';
        $('calc-week-bar').style.width = Math.min(100, after / cfg.max_weekly * 100) + '%';
        $('calc-week-bar').className = 'h-full rounded-full ' + (after > cfg.max_weekly ? 'bg-brand-red' : after >= cfg.max_weekly * cfg.warning_pct / 100 ? 'bg-amber-400' : 'bg-brand-teal');

        // Daftar pengecekan aturan
        const checks = [];
        const ok = (pass, text) => checks.push(`<li class="${pass ? 'text-emerald-700' : 'text-red-600'}">${pass ? '✓' : '✗'} ${text}</li>`);
        ok(end && toMin(end) > toMin(start), 'Jam selesai setelah jam mulai');
        ok(hours >= cfg.min_hours, 'Durasi minimal 30 menit');
        if (holiday) {
            ok(hours <= cfg.max_daily_holiday, `Hari libur maks. ${cfg.max_daily_holiday} jam`);
        } else {
            ok(!start || toMin(start) >= toMin(cfg.work_end), `Dimulai setelah jam kerja (${cfg.work_end})`);
            ok(hours <= cfg.max_daily, `Hari kerja maks. ${cfg.max_daily} jam/hari`);
            ok(after <= cfg.max_weekly, `Total minggu ini maks. ${cfg.max_weekly} jam (sisa ${fmt(Math.max(0, cfg.max_weekly - used))} jam)`);
        }
        $('calc-checks').innerHTML = checks.join('');

        // Rincian pengali
        let left = hours, no = 1, units = 0;
        const rows = [];
        for (const [size, factor] of tiers[dayType]) {
            if (left <= 0) break;
            const take = Math.min(left, size);
            const last = no + Math.ceil(take) - 1;
            rows.push(`<div class="flex justify-between gap-2"><span>${last > no ? 'Jam ke-' + no + ' s.d. ' + last : 'Jam ke-' + no}</span><span>${fmt(take)} × ${String(factor).replace('.', ',')} = <b>${fmt(take * factor)}</b></span></div>`);
            units += take * factor; left -= take; no += size === Infinity ? 0 : size;
        }
        rows.push(`<div class="mt-1 flex justify-between border-t border-slate-100 pt-1 font-black"><span>Total pengali</span><span>${fmt(units)}</span></div>`);
        $('calc-tiers').innerHTML = hours > 0 ? rows.join('') : '<p class="muted">Isi jam mulai & selesai.</p>';
        if ($('calc-pay')) $('calc-pay').textContent = 'Rp ' + Math.round(rate * units).toLocaleString('id-ID');
    }

    ['work_date', 'start_time', 'end_time', 'public_holiday'].forEach(id => {
        $(id).addEventListener('input', calc);
        $(id).addEventListener('change', calc);
    });
    calc();
}
</script>
@endpush
