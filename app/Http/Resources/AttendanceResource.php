<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AttendanceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'session_id' => $this->session_id,
            'status' => $this->status,
            'label' => $this->label(),
            'method' => $this->method,
            'checked_at' => optional($this->checked_at)?->toISOString(),
            'session' => $this->whenLoaded('session', fn () => [
                'id' => $this->session->id,
                'title' => $this->session->title,
                'course' => $this->session->course?->only(['id', 'code', 'name']),
            ]),
        ];
    }
}
