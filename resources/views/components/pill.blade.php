@props(['status'])

@php
    $s = (string) $status;
    $tone = match (true) {
        // Oranye: data yang sudah dikoreksi
        $s === 'Terkoreksi' => 'bg-orange-50 text-orange-600',

        str_starts_with($s, 'Terlambat'), str_starts_with($s, 'Lewat'),
        in_array($s, ['Revisi', 'Ditolak', 'Perlu koreksi', 'Nonaktif', 'Tinggi', 'Kritis', 'Melebihi batas']) => 'bg-red-50 text-red-600',
        in_array($s, ['Terverifikasi', 'Disetujui', 'Hadir', 'Aktif', 'Aman', 'Tepat waktu', 'Selesai', 'Sehat']) => 'bg-emerald-50 text-emerald-700',
        in_array($s, ['Menunggu Verifikasi', 'Menunggu', 'Belum absen', 'Diajukan', 'Mendekati tenggat', 'Sedang', 'Perlu perhatian', 'Mendekati batas']) => 'bg-amber-50 text-amber-700',
        in_array($s, ['Rendah', 'Belum mulai', 'Dibatalkan', 'Tidak terlaksana', 'Draft']) => 'bg-slate-100 text-slate-600',
        $s === 'Hari libur' => 'bg-orange-50 text-orange-600',
        default => 'bg-teal-50 text-teal-700',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-block whitespace-nowrap rounded-full px-2.5 py-1 text-[11px] font-extrabold {$tone}"]) }}>{{ $s }}</span>
