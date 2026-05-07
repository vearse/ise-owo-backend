<?php

namespace App\Http\Resources;

use App\Models\Media;
use App\Models\SupportTicket;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin SupportTicket */
class SupportTicketResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'category' => $this->category,
            'subject' => $this->subject,
            'body' => $this->body,
            'status' => $this->status?->value ?? $this->status,
            'admin_reply' => $this->admin_reply,
            'admin_replied_at' => $this->admin_replied_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'attachments' => $this->whenLoaded(
                'attachments',
                fn () => $this->attachments->map(static fn (Media $m) => [
                    'uuid' => $m->uuid,
                    'secure_url' => $m->secure_url,
                    'public_id' => $m->public_id,
                    'format' => $m->format,
                    'bytes' => $m->bytes,
                    'resource_type' => $m->resource_type,
                ])->values()->all()
            ),
        ];
    }
}
