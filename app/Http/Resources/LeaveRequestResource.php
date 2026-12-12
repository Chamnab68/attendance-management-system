<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LeaveRequestResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $labels = ['pending' => 'រង់ចាំ', 'pending_admin' => 'រង់ចាំ', 'approved' => 'អនុម័ត', 'rejected' => 'បដិសេធ'];
        return [
            'id' => $this->id,
            'course' => $this->course?->only(['id', 'code', 'name']),
            'date_from' => $this->date_from?->toDateString(),
            'date_to' => $this->date_to?->toDateString(),
            'reason' => $this->reason,
            'status' => $this->status,
            'status_label' => $labels[$this->status] ?? $this->status,
        ];
    }
}
