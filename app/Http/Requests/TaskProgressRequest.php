<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class TaskProgressRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->route('task')->assignee_id === $this->user()->id;
    }

    public function rules(): array
    {
        return [
            'progress' => ['required', 'integer', 'between:0,100', 'multiple_of:10'],
            'description' => ['required', 'string', 'min:5', 'max:500'],
            'has_issue' => ['nullable', 'boolean'],
            'issue' => ['required_if:has_issue,1', 'nullable', 'string', 'max:500'],
            'urgency' => ['required_if:has_issue,1', 'nullable', 'in:Rendah,Sedang,Tinggi'],
            'evidence' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf,xlsx,csv,docx', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return ['issue.required_if' => 'Deskripsi kendala wajib diisi jika ada kendala.'];
    }

    /** Progres 100% wajib melampirkan bukti pekerjaan */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $task = $this->route('task');
                if ((int) $this->input('progress') === 100 && ! $this->hasFile('evidence') && ! $task->evidence_path) {
                    $validator->errors()->add('evidence', 'Untuk progres 100%, lampirkan bukti pekerjaan.');
                }
            },
        ];
    }
}
