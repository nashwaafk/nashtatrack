<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Format JSON data kehadiran (jam + lokasi GPS) */
class AttendanceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'date' => $this->date?->toDateString(),
            'status' => $this->status,
            'check_in' => $this->check_in ? substr($this->check_in, 0, 5) : null,
            'check_out' => $this->check_out ? substr($this->check_out, 0, 5) : null,
            'on_time' => $this->check_in ? substr($this->check_in, 0, 5) <= config('nashtatrack.work_start') : null,
            'check_in_location' => $this->in_lat ? ['lat' => (float) $this->in_lat, 'lng' => (float) $this->in_lng, 'address' => $this->in_address] : null,
            'check_out_location' => $this->out_lat ? ['lat' => (float) $this->out_lat, 'lng' => (float) $this->out_lng, 'address' => $this->out_address] : null,
            'user' => $this->whenLoaded('user', fn () => ['id' => $this->user->id, 'name' => $this->user->name, 'department' => $this->user->department]),
        ];
    }
}