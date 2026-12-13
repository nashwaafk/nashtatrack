<?php

namespace App\Http\Requests;

use App\Models\Overtime;
use App\Support\OvertimePay;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Validasi pengajuan lembur (fitur wajib 08), acuan PP 35/2021 Pasal 26:
 * hari kerja maks. 4 jam/hari & 18 jam/minggu, di luar jam kerja normal.
 */
class OvertimeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->role === 'engineer';
    }

    public function rules(): array
    {
        $cfg = config('nashtatrack.overtime');

        return [
            'work_date' => ['required', 'date',
                'after_or_equal:'.today()->subDays($cfg['backdate_days'])->toDateString(),
                'before_or_equal:'.today()->addDays($cfg['advance_days'])->toDateString()],
            'public_holiday' => ['nullable', 'boolean'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'project_id' => ['nullable', 'exists:projects,id'],
            'reason' => ['required', 'string', 'min:10', 'max:300'],
        ];
    }

    public function messages(): array
    {
        $cfg = config('nashtatrack.overtime');

        return [
            'work_date.after_or_equal' => "Pengajuan susulan paling lambat {$cfg['backdate_days']} hari setelah tanggal lembur.",
            'work_date.before_or_equal' => "Lembur paling cepat diajukan {$cfg['advance_days']} hari sebelumnya.",
            'start_time.date_format' => 'Format jam mulai HH:MM, contoh 17:00.',
            'end_time.date_format' => 'Format jam selesai HH:MM, contoh 20:00.',
            'end_time.after' => 'Jam selesai harus setelah jam mulai (lembur tidak boleh melewati tengah malam).',
            'reason.min' => 'Alasan lembur minimal 10 karakter, jelaskan pekerjaan yang dikerjakan.',
        ];
    }

    public function attributes(): array
    {
        return ['work_date' => 'tanggal lembur', 'start_time' => 'jam mulai', 'end_time' => 'jam selesai', 'reason' => 'alasan'];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                // Aturan jam hanya dicek jika tanggal & jam sudah valid
                if ($validator->errors()->hasAny(['work_date', 'start_time', 'end_time', 'public_holiday'])) {
                    return;
                }

                $cfg = config('nashtatrack.overtime');
                $current = $this->route('overtime');
                $date = (string) $this->input('work_date');
                $hours = Overtime::duration($this->input('start_time'), $this->input('end_time'));
                $dayType = Overtime::dayTypeFor($date, $this->boolean('public_holiday'));

                // 1 pengajuan per tanggal
                $duplicate = Overtime::where('user_id', $this->user()->id)->whereDate('work_date', $date)
                    ->whereNotIn('status', [Overtime::CANCELLED, Overtime::REJECTED])
                    ->when($current, fn ($q) => $q->whereKeyNot($current->id))->exists();
                if ($duplicate) {
                    $validator->errors()->add('work_date', 'Sudah ada pengajuan lembur di tanggal ini.');

                    return;
                }

                if ($hours < $cfg['min_hours']) {
                    $validator->errors()->add('end_time', 'Durasi lembur minimal 30 menit.');
                }

                if ($dayType === OvertimePay::HOLIDAY) {
                    if ($hours > $cfg['max_daily_holiday']) {
                        $validator->errors()->add('end_time', "Lembur di hari libur maksimal {$cfg['max_daily_holiday']} jam.");
                    }

                    return;
                }

                // HARI KERJA
                if (Overtime::minutes($this->input('start_time')) < Overtime::minutes(config('nashtatrack.work_end'))) {
                    $validator->errors()->add('start_time',
                        'Di hari kerja, lembur dimulai setelah jam kerja normal ('.config('nashtatrack.work_end').').');
                }

                if ($hours > $cfg['max_daily']) {
                    $validator->errors()->add('end_time', "Lembur di hari kerja maksimal {$cfg['max_daily']} jam per hari (PP 35/2021). Diajukan ".jam($hours).'.');
                }

                $used = Overtime::weekWorkdayHours($this->user()->id, $date, $current?->id);
                if ($used + $hours > $cfg['max_weekly']) {
                    $left = max(0, $cfg['max_weekly'] - $used);
                    $validator->errors()->add('end_time',
                        "Melebihi batas {$cfg['max_weekly']} jam/minggu. Minggu ini sudah ".jam($used).', sisa '.jam($left).'.');
                }
            },
        ];
    }
}
