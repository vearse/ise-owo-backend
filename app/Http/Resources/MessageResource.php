<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Enums\MessageType;
use App\Models\Message;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Message */
class MessageResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $user = $request->user();
        $userId = $user instanceof User ? (int) $user->id : 0;

        $type = $this->type instanceof MessageType
            ? $this->type
            : MessageType::from((string) $this->type);

        $body = $this->getAttribute('decrypted_body');
        if (! is_string($body)) {
            $body = (string) $this->body;
        }

        return [
            'uuid' => $this->uuid,
            'type' => $type->value,
            'body' => $body,
            'sender_id' => $this->sender_id,
            'sender_name' => $this->relationLoaded('sender') ? $this->sender?->name : null,
            'is_mine' => $this->sender_id !== null && (int) $this->sender_id === $userId,
            'read_at' => $this->read_at,
            'created_at' => $this->created_at,
        ];
    }
}
