<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Format JSON data akun (password tidak pernah ikut dikirim) */
class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nik' => $this->nik,
            'name' => $this->name,
            'email' => $this->email,
            'username' => $this->username,
            'phone' => $this->phone,
            'job_title' => $this->job_title,
            'department' => $this->department,
            'role' => $this->role,
            'status' => $this->status,
            'joined_at' => $this->joined_at?->toDateString(),
            'task_count' => $this->whenCounted('tasks'),
        ];
    }
}