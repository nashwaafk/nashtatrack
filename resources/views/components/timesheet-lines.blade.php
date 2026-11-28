@props(['timesheet'])

{{-- Tabel detail transaksi timesheet + total otomatis (dipakai Engineer & PM) --}}
<div class="overflow-x-auto">
    <table class="table">
        <thead><tr><th>Proyek</th><th>Tugas</th><th>Uraian aktivitas</th><th class="text-right">Jam</th></tr></thead>
        <tbody>
        @foreach ($timesheet->lines as $line)
            <tr>
                <td>{{ $line->task->project->name }}</td>
                <td>{{ $line->task->name }}</td>
                <td>{{ $line->activity }}</td>
                <td class="text-right">{{ jam($line->hours) }}</td>
            </tr>
        @endforeach
        <tr class="bg-slate-50">
            <td colspan="3" class="text-right font-black">TOTAL</td>
            <td class="text-right font-black">{{ jam($timesheet->totalHours()) }}</td>
        </tr>
        </tbody>
    </table>
</div>
