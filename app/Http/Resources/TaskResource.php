<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Format JSON data tugas */
class TaskResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'status' => $this->status,
            'progress' => (int) $this->progress,
            'due_date' => $this->due_date?->toDateString(),
            'note' => $this->issue,
            'urgency' => $this->urgency,
            'evidence_url' => $this->evidence_path ? asset('storage/'.$this->evidence_path) : null,
            'review_note' => $this->review_note,
            'last_activity_at' => $this->last_activity_at?->toDateTimeString(),
            'project' => $this->whenLoaded('project', fn () => ['id' => $this->project->id, 'code' => $this->project->code, 'name' => $this->project->name]),
            'assignee' => $this->whenLoaded('assignee', fn () => $this->assignee ? ['id' => $this->assignee->id, 'name' => $this->assignee->name] : null),
        ];
    }
}