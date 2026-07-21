<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\AccountDeletionReason;
use App\Enums\AccountDeletionRequestStatus;
use App\Mail\AccountDeletionRequestSubmitted;
use App\Models\AccountDeletionRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class AccountDeletionRequestPageTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function delete_account_page_renders_without_auth(): void
    {
        $this->get('/delete-account')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('DeleteAccount')
                ->has('reasons', 4)
                ->has('supportEmail'));
    }

    #[Test]
    public function valid_submission_stores_request_and_sends_mail(): void
    {
        Mail::fake();

        $response = $this->post('/delete-account', [
            'phone' => '08012345678',
            'email' => 'user@example.com',
            'reason' => AccountDeletionReason::PrivacyConcerns->value,
            'comments' => 'Please remove my data.',
            'confirm' => '1',
        ]);

        $response
            ->assertRedirect(route('delete-account.show'))
            ->assertSessionHas(
                'success',
                'Your request has been received. Your account will be deleted within 30 days.',
            );

        $this->assertDatabaseHas('account_deletion_requests', [
            'phone' => '+2348012345678',
            'email' => 'user@example.com',
            'reason' => AccountDeletionReason::PrivacyConcerns->value,
            'comments' => 'Please remove my data.',
            'status' => AccountDeletionRequestStatus::Pending->value,
        ]);

        Mail::assertSent(AccountDeletionRequestSubmitted::class, function (AccountDeletionRequestSubmitted $mail): bool {
            return $mail->hasTo('support@iseowoapp.com');
        });
    }

    #[Test]
    public function submission_requires_phone_and_confirmation(): void
    {
        Mail::fake();

        $this->from('/delete-account')
            ->post('/delete-account', [
                'reason' => AccountDeletionReason::Other->value,
            ])
            ->assertSessionHasErrors(['phone', 'confirm']);

        Mail::assertNothingSent();
        $this->assertDatabaseCount('account_deletion_requests', 0);
    }

    #[Test]
    public function duplicate_pending_request_for_same_phone_is_rejected(): void
    {
        Mail::fake();

        AccountDeletionRequest::query()->create([
            'phone' => '+2348012345678',
            'email' => null,
            'reason' => AccountDeletionReason::Other,
            'comments' => null,
            'status' => AccountDeletionRequestStatus::Pending,
            'ip_address' => '127.0.0.1',
        ]);

        $this->from('/delete-account')
            ->post('/delete-account', [
                'phone' => '08012345678',
                'reason' => AccountDeletionReason::Other->value,
                'confirm' => '1',
            ])
            ->assertSessionHasErrors('phone');

        Mail::assertNothingSent();
        $this->assertDatabaseCount('account_deletion_requests', 1);
    }

    #[Test]
    public function honeypot_field_returns_fake_success_without_storing(): void
    {
        Mail::fake();

        $this->post('/delete-account', [
            'phone' => '08012345678',
            'reason' => AccountDeletionReason::Other->value,
            'confirm' => '1',
            'company' => 'Acme Corp',
        ])
            ->assertRedirect(route('delete-account.show'))
            ->assertSessionHas('success');

        Mail::assertNothingSent();
        $this->assertDatabaseCount('account_deletion_requests', 0);
    }
}
