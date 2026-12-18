@props(['timesheet'])

{{-- Tabel rincian laporan harian (dipakai Engineer & PM) --}}
<div class="overflow-x-auto">
    <table class="table">
        <thead><tr><th class="w-10">NO</th><th>Proyek</th><th>Tugas</th><th>Uraian aktivitas</th></tr></thead>
        <tbody>
        @foreach ($timesheet->lines as $line)
            <tr>
                <td class="muted">{{ $loop->iteration }}</td>
                <td>{{ $line->task->project->name }}</td>
                <td>{{ $line->task->name }}</td>
                <td>{{ $line->activity }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
