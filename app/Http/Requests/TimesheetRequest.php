<?php

namespace App\Http\Requests;

use App\Models\Task;
use App\Models\Timesheet;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Validasi laporan harian / timesheet (fitur wajib 08).
 */
class TimesheetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->role === 'engineer';
    }

    public function rules(): array
    {
        $earliest = today()->subDays(config('nashtatrack.backdate_days'))->toDateString();

        return [
            'work_date' => [
                'required', 'date', 'before_or_equal:today', "after_or_equal:{$earliest}",
            ],
            'note' => ['nullable', 'string', 'max:150'],
            'action' => ['required', Rule::in(['draft', 'submit'])],
            'lines' => ['required', 'array', 'min:1', 'max:10'],
            'lines.*.task_id' => [
                'required', 'integer', 'distinct',
                Rule::exists('tasks', 'id')->where('assignee_id', $this->user()->id)->whereNot('status', Task::VERIFIED),
            ],
            'lines.*.activity' => ['required', 'string', 'min:5', 'max:200'],
        ];
    }

    public function messages(): array
    {
        return [
            'work_date.before_or_equal' => 'Tanggal kerja tidak boleh di masa depan.',
            'work_date.after_or_equal' => 'Timesheet hanya dapat diisi maksimal '.config('nashtatrack.backdate_days').' hari ke belakang.',
            'lines.*.task_id.distinct' => 'Tugas yang sama tidak boleh muncul di dua baris. Gabungkan aktivitasnya.',
            'lines.*.task_id.exists' => 'Tugas tidak valid atau sudah terverifikasi.',
        ];
    }

    /** Aturan tambahan: satu laporan per tanggal */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                // Satu Engineer hanya boleh punya satu timesheet per tanggal
                $duplicate = Timesheet::where('user_id', $this->user()->id)
                    ->whereDate('work_date', (string) $this->input('work_date'))
                    ->when($this->route('timesheet'), fn ($q, $ts) => $q->whereKeyNot($ts->id))
                    ->exists();
                if ($duplicate) {
                    $validator->errors()->add('work_date', 'Sudah ada timesheet untuk tanggal ini. Silakan ubah timesheet tersebut.');
                }
            },
        ];
    }
}
