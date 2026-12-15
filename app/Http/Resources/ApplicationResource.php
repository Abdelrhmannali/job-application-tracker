<?php

namespace App\Http\Resources;

use App\Models\Application;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Application
 */
class ApplicationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'role' => $this->role,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'source' => $this->source,
            'job_url' => $this->job_url,
            'location' => $this->location,
            'salary' => [
                'min' => $this->salary_min,
                'max' => $this->salary_max,
                'currency' => $this->currency,
            ],
            'applied_at' => $this->applied_at?->toDateString(),
            'follow_up_date' => $this->follow_up_date?->toDateString(),
            'notes' => $this->notes,
            'company' => new CompanyResource($this->whenLoaded('company')),
            'interviews' => InterviewResource::collection($this->whenLoaded('interviews')),
            'interviews_count' => $this->whenCounted('interviews'),
            'status_history' => ApplicationStatusChangeResource::collection($this->whenLoaded('statusChanges')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
