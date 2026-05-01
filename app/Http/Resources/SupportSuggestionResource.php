<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\SupportSuggestion */
class SupportSuggestionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'topic' => $this->topic,
            'subject' => $this->subject,
            'message' => $this->message,
            'status' => $this->status?->value ?? $this->status,
            'admin_response' => $this->admin_response,
            'admin_responded_at' => $this->admin_responded_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
