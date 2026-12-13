<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->role === 'admin';
    }

    public function rules(): array
    {
        $id = $this->route('user')?->id;

        return [
            'nik' => ['required', 'string', 'max:30', Rule::unique('users')->ignore($id)],
            'name' => ['required', 'string', 'min:3', 'max:80'],
            'email' => ['required', 'email', 'max:100', Rule::unique('users')->ignore($id)],
            'username' => ['required', 'regex:/^[A-Za-z0-9._-]+$/', 'max:50', Rule::unique('users')->ignore($id)],
            'phone' => ['nullable', 'regex:/^[0-9+\-\s()]{8,22}$/'],
            'job_title' => ['required', 'string', 'max:80'],
            // Upah sebulan (gaji pokok + tunjangan tetap) — dasar upah lembur 1/173
            'salary' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
            'department' => ['required', Rule::in(User::DEPARTMENTS)],
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
            'status' => ['required', Rule::in(['Aktif', 'Nonaktif'])],
            'joined_at' => ['required', 'date', 'before_or_equal:today'],
            // Wajib saat tambah akun, opsional saat ubah
            'password' => [$id ? 'nullable' : 'required', 'confirmed', Password::min(8)->letters()->numbers()],
        ];
    }

    public function messages(): array
    {
        return [
            'salary.integer' => 'Gaji ditulis angka, contoh 8650000.',
            'username.regex' => 'Username hanya boleh berisi huruf, angka, titik, tanda hubung, dan garis bawah.',
        ];
    }

    public function prepareForValidation(): void
    {
        // "8.650.000" atau "Rp 8.650.000" → 8650000
        if ($this->filled('salary')) {
            $this->merge(['salary' => preg_replace('/\D/', '', (string) $this->input('salary'))]);
        }
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $target = $this->route('user');
                if ($target && $target->is($this->user())) {
                    if ($this->input('role') !== 'admin') {
                        $validator->errors()->add('role', 'Anda tidak dapat mencabut peran Admin/HR dari akun sendiri.');
                    }
                    if ($this->input('status') !== 'Aktif') {
                        $validator->errors()->add('status', 'Anda tidak dapat menonaktifkan akun sendiri.');
                    }
                }
            },
        ];
    }
}
