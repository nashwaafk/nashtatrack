<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Format JSON data klien */
class ClientResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'sector' => $this->sector,
            'pic_name' => $this->pic_name,
            'email' => $this->email,
            'phone' => $this->phone,
            'procurement' => $this->procurement,
            'project_count' => $this->whenCounted('projects'),
            'total_contract_value' => $this->when(isset($this->projects_sum_contract_value), fn () => (int) $this->projects_sum_contract_value),
            'projects' => ProjectResource::collection($this->whenLoaded('projects')),
        ];
    }
}