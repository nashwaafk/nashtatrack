<?php

namespace App\Http\Requests;

use App\Models\Timesheet;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Penugasan tugas oleh PM */
class TaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->role === 'pm';
    }

    public function rules(): array
    {
        $project = $this->route('project');
        $task = $this->route('task');

        return [
            'name' => ['required', 'string', 'min:5', 'max:100',
                Rule::unique('tasks')->where('project_id', $project->id)->ignore($task?->id)],
            'assignee_id' => ['required',
                Rule::exists('users', 'id')->where('role', 'engineer')->where('status', 'Aktif')],
            'due_date' => ['required', 'date',
                'after_or_equal:'.$project->start_date->toDateString(),
                'before_or_equal:'.$project->end_date->toDateString()],
            'est_hours' => ['required', 'numeric', 'min:1', 'max:200'],
            'description' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.unique' => 'Nama tugas sudah ada di proyek ini.',
            'due_date.after_or_equal' => 'Tenggat harus berada dalam periode proyek.',
            'due_date.before_or_equal' => 'Tenggat harus berada dalam periode proyek.',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $task = $this->route('task');
                if (! $task || (int) $this->input('assignee_id') === $task->assignee_id) {
                    return;
                }
                $pending = $task->lines()->whereHas('timesheet', fn ($q) => $q->where('status', Timesheet::SUBMITTED))->exists();
                if ($pending) {
                    $validator->errors()->add('assignee_id',
                        'Engineer tidak dapat dipindah: masih ada timesheet menunggu persetujuan untuk tugas ini.');
                }
            },
        ];
    }
}
