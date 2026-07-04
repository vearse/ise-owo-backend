<?php

declare(strict_types=1);

namespace App\Services\Chat;

use App\Enums\MessageType;
use App\Models\Conversation;
use App\Models\Message;
use Illuminate\Encryption\Encrypter;
use Illuminate\Support\Facades\Crypt;
use RuntimeException;

final class MessageEncryptionService
{
    private const CIPHER = 'AES-256-CBC';

    public function generateRawKey(): string
    {
        return random_bytes(32);
    }

    public function wrapConversationKey(string $rawKey): string
    {
        return Crypt::encryptString(base64_encode($rawKey));
    }

    public function unwrapConversationKey(string $encryptedKey): string
    {
        $decoded = base64_decode(Crypt::decryptString($encryptedKey), true);

        if ($decoded === false || strlen($decoded) !== 32) {
            throw new RuntimeException('Invalid conversation encryption key.');
        }

        return $decoded;
    }

    public function encryptBody(string $plaintext, string $rawKey): string
    {
        return $this->encrypterForKey($rawKey)->encryptString($plaintext);
    }

    public function decryptBody(string $ciphertext, string $rawKey): string
    {
        return $this->encrypterForKey($rawKey)->decryptString($ciphertext);
    }

    public function encryptForConversation(Conversation $conversation, string $plaintext): string
    {
        $rawKey = $this->resolveRawKey($conversation);

        return $this->encryptBody($plaintext, $rawKey);
    }

    public function decryptMessage(Message $message, Conversation $conversation): string
    {
        $type = $message->type instanceof MessageType ? $message->type : MessageType::from((string) $message->type);

        if ($type === MessageType::System) {
            return (string) $message->body;
        }

        $rawKey = $this->resolveRawKey($conversation);

        return $this->decryptBody((string) $message->body, $rawKey);
    }

    private function resolveRawKey(Conversation $conversation): string
    {
        $conversation->loadMissing('key');

        $encrypted = $conversation->key?->encrypted_key;
        if ($encrypted === null || $encrypted === '') {
            throw new RuntimeException('Conversation encryption key is missing.');
        }

        return $this->unwrapConversationKey($encrypted);
    }

    private function encrypterForKey(string $rawKey): Encrypter
    {
        return new Encrypter($rawKey, self::CIPHER);
    }
}
