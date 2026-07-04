<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Audit;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\Audit\AuditRedactor;
use App\Services\Audit\AuditService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

final class AuditServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_log_captures_actor_auditable_and_request_context(): void
    {
        $user = User::factory()->create();
        $request = Request::create('/api/v1/test', 'POST', server: [
            'REMOTE_ADDR' => '203.0.113.10',
            'HTTP_USER_AGENT' => 'PHPUnit',
        ]);
        $request->setUserResolver(fn () => $user);

        $service = new AuditService($request);

        $log = $service->log(
            action: 'job.published',
            auditable: $user,
            actor: $user,
            oldValues: ['status' => 'draft'],
            newValues: ['status' => 'published'],
            metadata: ['job_id' => 1],
        );

        $this->assertInstanceOf(AuditLog::class, $log);
        $this->assertSame('job.published', $log->action);
        $this->assertSame(User::class, $log->actor_type);
        $this->assertSame($user->id, $log->actor_id);
        $this->assertSame('203.0.113.10', $log->ip_address);
        $this->assertSame('PHPUnit', $log->user_agent);
    }

    public function test_log_auth_sets_actor_as_auditable(): void
    {
        $user = User::factory()->create();
        $request = Request::create('/api/v1/auth/login', 'POST');
        $request->setUserResolver(fn () => $user);

        $service = new AuditService($request);
        $log = $service->logAuth('auth.login', $user, ['method' => 'password']);

        $this->assertSame(User::class, $log->auditable_type);
        $this->assertSame($user->id, $log->auditable_id);
        $this->assertSame(['method' => 'password'], $log->metadata);
    }

    public function test_redactor_strips_sensitive_keys(): void
    {
        $redacted = AuditRedactor::redact([
            'password' => 'secret',
            'pin_hash' => 'abc',
            'name' => 'Jane',
        ]);

        $this->assertSame('[REDACTED]', $redacted['password']);
        $this->assertSame('[REDACTED]', $redacted['pin_hash']);
        $this->assertSame('Jane', $redacted['name']);
    }
}
