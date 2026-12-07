<?php

namespace App\Http\Requests;

use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->role === 'pm';
    }

    public function rules(): array
    {
        $project = $this->route('project');

        return [
            'code' => ['required', 'regex:/^PRJ-\d{2,}$/', Rule::unique('projects')->ignore($project?->id)],
            'name' => ['required', 'string', 'min:5', 'max:100', Rule::unique('projects')->ignore($project?->id)],
            'client_id' => ['required', 'exists:clients,id'],
            'status' => ['required', Rule::in(Project::STATUSES)],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'budget_hours' => ['required', 'integer', 'min:1', 'max:100000'],
            'contract_value' => ['required', 'integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return ['code.regex' => 'Format kode proyek: PRJ-001.'];
    }

    /** Anggaran jam tidak boleh lebih kecil dari jam yang sudah terpakai */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $project = $this->route('project');
                if ($project && (int) $this->input('budget_hours') < $project->usedHours()) {
                    $validator->errors()->add('budget_hours',
                        'Anggaran jam tidak boleh lebih kecil dari jam terpakai ('.jam($project->usedHours()).').');
                }
            },
        ];
    }
}
