<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Format JSON data proyek + hasil perhitungan otomatis (progres, kesehatan, jadwal) */
class ProjectResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $tasksLoaded = $this->relationLoaded('tasks');

        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'status' => $this->status,
            'status_label' => $this->statusLabel(),
            'start_date' => $this->start_date?->toDateString(),
            'end_date' => $this->end_date?->toDateString(),
            'contract_value' => (int) $this->contract_value,
            'client' => $this->whenLoaded('client', fn () => ['id' => $this->client->id, 'code' => $this->client->code, 'name' => $this->client->name]),
            'pm' => $this->whenLoaded('pm', fn () => $this->pm ? ['id' => $this->pm->id, 'name' => $this->pm->name] : null),
            'progress' => $this->when($tasksLoaded, fn () => $this->progress()),
            'health' => $this->when($tasksLoaded, fn () => $this->healthInfo()),
            'schedule' => $this->when($tasksLoaded, fn () => $this->scheduleInfo()),
            'tasks' => TaskResource::collection($this->whenLoaded('tasks')),
        ];
    }
}