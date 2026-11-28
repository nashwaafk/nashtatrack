<?php

namespace App\Http\Requests;

use App\Models\Client;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ClientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->role === 'pm';
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:3', 'max:100', Rule::unique('clients')->ignore($this->route('client')?->id)],
            'sector' => ['required', Rule::in(Client::SECTORS)],
            'pic_name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:100'],
            'phone' => ['required', 'regex:/^[0-9+\-\s()]{8,20}$/'],
            'procurement' => ['required', Rule::in(Client::PROCUREMENTS)],
        ];
    }

    public function messages(): array
    {
        return [
            'name.unique' => 'Nama klien sudah terdaftar.',
            'phone.regex' => 'Telepon hanya berisi angka, spasi, +, -, minimal 8 karakter.',
        ];
    }
}
