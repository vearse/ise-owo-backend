<?php

namespace Tests\Unit;

use App\Support\Identity\NinVerificationUserMessage;
use PHPUnit\Framework\TestCase;

class NinVerificationUserMessageTest extends TestCase
{
    public function test_maps_not_found_to_friendly_message(): void
    {
        $msg = NinVerificationUserMessage::failure(['message' => 'NIN record not found']);

        $this->assertSame('This NIN was not found. Confirm the 11-digit number and try again.', $msg);
    }

    public function test_falls_back_when_message_is_technical(): void
    {
        $msg = NinVerificationUserMessage::failure(['message' => str_repeat('x', 200)]);

        $this->assertSame(
            'We could not verify your NIN. Check the number and try again, or contact support if the problem continues.',
            $msg,
        );
    }

    public function test_name_mismatch_message_is_actionable(): void
    {
        $this->assertStringContainsString('profile name', NinVerificationUserMessage::nameMismatch());
    }
}
