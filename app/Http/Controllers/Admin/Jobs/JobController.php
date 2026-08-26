<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Jobs;

use App\Enums\CancellationParty;
use App\Enums\JobEventName;
use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\AuditLog;
use App\Models\Job;
use App\Models\JobSosAlert;
use App\Models\ServiceCategory;
use App\Services\Admin\AdminJobCancellationService;
use App\Services\Admin\AdminJobCompletionService;
use App\Services\Admin\AdminJobIndexQuery;
use App\Services\Admin\JobManualDispatchService;
use App\Services\Audit\AuditLogQueryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

final class JobController extends Controller
{
    public function __construct(
        private AdminJobCancellationService $cancellations,
        private AdminJobCompletionService $completions,
        private AuditLogQueryService $auditQuery,
        private JobManualDispatchService $dispatches,
    ) {}

    public function index(Request $request, AdminJobIndexQuery $queries): Response
    {
        $paginator = $queries->paginate($request);

        return Inertia::render('Admin/Jobs/Index', [
            'jobsPaginator' => $paginator,
            'filters' => [
                'search' => $request->input('search'),
                'status' => $request->input('status'),
                'active_scope' => $request->input('active_scope'),
                'assignment' => $request->input('assignment'),
                'publication_status' => $request->input('publication_status'),
                'service_category_id' => $request->input('service_category_id'),
                'date_from' => $request->input('date_from'),
                'date_to' => $request->input('date_to'),
                'per_page' => $request->input('per_page', 20),
            ],
            'serviceCategories' => ServiceCategory::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function show(Request $request, Job $job): Response
    {
        $job->loadMissing([
            'customer',
            'artisan.artisanProfile',
            'service',
            'servicePackage',
            'serviceCategory',
            'country',
            'state',
            'lga',
            'userLocation',
            'events' => function ($q): void {
                $q->orderBy('created_at')->with('actor:id,name,user_type');
            },
            'cancellation.cancelledByUser:id,name',
            'disputes',
            'review',
            'dispatches' => function ($q): void {
                $q->orderByDesc('id')->limit(40)->with(['artisan:id,name,phone']);
            },
            'cancelledByUser:id,name',
            'targetArtisan:id,name,phone',
        ]);

        /** @var Admin|null $admin */
        $admin = Auth::guard('admin')->user();

        $payload = [
            'job' => $job,
            'jobTimeline' => $job->events->map(fn ($e): array => [
                'id' => $e->id,
                'created_at' => $e->created_at?->toIso8601String(),
                'event' => $e->event,
                'event_label' => self::timelineEventLabel($e->event),
                'from_status' => $e->from_status,
                'to_status' => $e->to_status,
                'metadata' => $e->metadata ?? [],
                'actor' => $e->actor ? [
                    'id' => $e->actor->id,
                    'name' => $e->actor->name,
                    'user_type' => $e->actor->user_type?->value ?? (string) $e->actor->user_type,
                ] : null,
            ])->values()->all(),
            'cancellation' => self::cancellationPayload($job),
            'disputesSummary' => $job->disputes->sortByDesc('id')->values()->map(fn ($d): array => [
                'uuid' => $d->uuid,
                'title' => $d->title,
                'status' => $d->status instanceof \BackedEnum ? $d->status->value : (string) $d->status,
                'created_at' => $d->created_at?->toIso8601String(),
            ])->values()->all(),
            'reviewSummary' => $job->review ? [
                'rating' => $job->review->rating,
                'comment' => $job->review->comment,
                'artisan_response' => $job->review->artisan_response,
                'created_at' => $job->review->created_at?->toIso8601String(),
            ] : null,
            'dispatchOffers' => $job->dispatches->map(fn ($d): array => [
                'id' => $d->id,
                'status' => $d->status instanceof \BackedEnum ? $d->status->value : (string) $d->status,
                'sent_at' => $d->sent_at?->toIso8601String(),
                'responded_at' => $d->responded_at?->toIso8601String(),
                'expires_at' => $d->expires_at?->toIso8601String(),
                'rejection_reason' => $d->rejection_reason,
                'artisan' => [
                    'id' => $d->artisan_id,
                    'name' => $d->artisan?->name ?? '—',
                    'phone' => $d->artisan?->phone,
                ],
            ])->values()->all(),
            'sosAlerts' => self::serializeSosAlerts($job->id)->all(),
            'canAdminCancel' => $admin !== null
                && $admin->can('jobs.override')
                && $this->cancellations->canAdminCancel($job),
            'canAdminComplete' => $admin !== null
                && $admin->can('jobs.override')
                && $this->completions->canAdminComplete($job),
            'canAdminRestore' => $admin !== null
                && $admin->can('jobs.override')
                && $this->cancellations->canAdminRestore($job),
        ];

        if ($admin !== null && $admin->can('activity_logs.view')) {
            $logs = $this->auditQuery
                ->forAuditable($job)
                ->with(['actor', 'auditable'])
                ->latest('created_at')
                ->limit(80)
                ->get();

            $payload['auditLogs'] = $this->auditQuery->formatForAdminUi($logs);
        }

        return Inertia::render('Admin/Jobs/Show', $payload);
    }

    public function cancel(Request $request, Job $job): RedirectResponse
    {
        $data = $request->validate([
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();

        $this->cancellations->cancelByAdmin($job, $admin, $data['note'] ?? null);

        return redirect()
            ->route('admin.jobs.show', $job)
            ->with('success', 'Booking cancelled. Customer and artisan have been notified where applicable.');
    }

    public function complete(Request $request, Job $job): RedirectResponse
    {
        $data = $request->validate([
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();

        $this->completions->completeByAdmin($job, $admin, $data['note'] ?? null);

        return redirect()
            ->route('admin.jobs.show', $job)
            ->with('success', 'Booking marked complete. Customer and artisan have been notified where applicable.');
    }

    public function restore(Request $request, Job $job): RedirectResponse
    {
        $data = $request->validate([
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();

        $this->cancellations->restoreCancelledByAdmin($job, $admin, $data['note'] ?? null);

        return redirect()
            ->route('admin.jobs.show', $job)
            ->with('success', 'Booking restored silently. No customer or artisan notifications were sent.');
    }

    public function redispatch(Job $job): RedirectResponse
    {
        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();

        $this->dispatches->redispatch($job, $admin);

        return redirect()
            ->route('admin.jobs.show', $job)
            ->with('success', 'Booking reopened for fresh dispatch offers.');
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private static function serializeSosAlerts(int $jobId): Collection
    {
        return JobSosAlert::query()
            ->where('job_id', $jobId)
            ->with([
                'raisedBy:id,name,phone',
                'acknowledgedByAdmin:id,name',
                'locations' => function ($q): void {
                    $q->orderByDesc('recorded_at')->limit(50);
                },
            ])
            ->orderByDesc('started_at')
            ->get()
            ->map(function (JobSosAlert $a): array {
                return [
                    'uuid' => $a->uuid,
                    'role' => $a->role,
                    'started_at' => $a->started_at?->toIso8601String(),
                    'ended_at' => $a->ended_at?->toIso8601String(),
                    'last_latitude' => $a->last_latitude,
                    'last_longitude' => $a->last_longitude,
                    'last_accuracy' => $a->last_accuracy,
                    'admin_notes' => $a->admin_notes,
                    'acknowledged_at' => $a->acknowledged_at?->toIso8601String(),
                    'acknowledged_by_admin' => $a->acknowledgedByAdmin ? [
                        'name' => $a->acknowledgedByAdmin->name,
                    ] : null,
                    'raised_by' => $a->raisedBy ? [
                        'name' => $a->raisedBy->name,
                        'phone' => $a->raisedBy->phone,
                    ] : null,
                    'locations' => $a->locations->map(fn ($loc) => [
                        'latitude' => $loc->latitude,
                        'longitude' => $loc->longitude,
                        'accuracy' => $loc->accuracy,
                        'recorded_at' => $loc->recorded_at?->toIso8601String(),
                    ]),
                ];
            });
    }

    private static function timelineEventLabel(string $event): string
    {
        $try = JobEventName::tryFrom($event);

        return match ($try) {
            JobEventName::JobCreated => 'Job created',
            JobEventName::DraftSaved => 'Draft saved',
            JobEventName::Published => 'Published',
            JobEventName::BroadcastStarted => 'Broadcast started',
            JobEventName::DispatchSent => 'Dispatch sent',
            JobEventName::DispatchAccepted => 'Dispatch accepted',
            JobEventName::DispatchRejected => 'Dispatch rejected',
            JobEventName::DispatchExpired => 'Dispatch expired',
            JobEventName::DispatchCancelled => 'Dispatch cancelled',
            JobEventName::Assigned => 'Assigned (manual/auto)',
            JobEventName::Rescheduled => 'Rescheduled',
            JobEventName::StatusChanged => 'Status changed',
            JobEventName::Cancelled => 'Cancelled',
            JobEventName::Completed => 'Completed',
            JobEventName::ReviewSubmitted => 'Review submitted',
            JobEventName::ArtisanArrived => 'Artisan arrived',
            JobEventName::CounterOfferSubmitted => 'Counter offer submitted',
            default => str_replace('_', ' ', $event),
        };
    }

    private static function cancellationPayload(Job $job): ?array
    {
        $c = $job->cancellation;
        if ($c === null) {
            return null;
        }

        $party = $c->cancellation_party instanceof CancellationParty
            ? $c->cancellation_party
            : CancellationParty::tryFrom((string) ($c->cancellation_party ?? ''));

        $partyValue = $party?->value ?? (string) ($c->cancellation_party ?? '');
        $userName = $c->cancelledByUser?->name;
        $adminName = self::adminCancelledByName($job, $party);

        return [
            'cancellation_reason' => $c->cancellation_reason,
            'cancellation_reason_code' => $c->cancellation_reason_code instanceof \BackedEnum
                ? $c->cancellation_reason_code->value
                : (string) ($c->cancellation_reason_code ?? ''),
            'cancellation_party' => $partyValue,
            'cancellation_note' => $c->cancellation_note,
            'cancelled_at' => $c->cancelled_at?->toIso8601String(),
            'cancelled_by_name' => $userName,
            'cancelled_by_display' => self::cancellationActorDisplay($party, $userName, $adminName),
            'cancelled_by_source' => self::cancellationActorSource($party),
            'initiated_by_label' => self::cancellationInitiatedByLabel($party),
            'admin_cancelled_by_name' => $adminName,
        ];
    }

    private static function adminCancelledByName(Job $job, ?CancellationParty $party): ?string
    {
        if ($party !== CancellationParty::Admin) {
            return null;
        }

        $auditLog = AuditLog::query()
            ->where('auditable_type', Job::class)
            ->where('auditable_id', $job->id)
            ->where('action', 'job.admin_cancelled')
            ->where('actor_type', Admin::class)
            ->latest('id')
            ->with('actor')
            ->first();

        if ($auditLog?->actor instanceof Admin) {
            return $auditLog->actor->name;
        }

        return null;
    }

    private static function cancellationActorDisplay(
        ?CancellationParty $party,
        ?string $userName,
        ?string $adminName,
    ): string {
        if ($userName !== null && trim($userName) !== '') {
            return trim($userName);
        }

        return match ($party) {
            CancellationParty::Customer => 'Customer',
            CancellationParty::Artisan => 'Artisan',
            CancellationParty::Admin => $adminName !== null && trim($adminName) !== ''
                ? trim($adminName).' (platform admin)'
                : 'Platform admin',
            CancellationParty::System => 'System (automatic)',
            default => 'Unknown',
        };
    }

    private static function cancellationActorSource(?CancellationParty $party): string
    {
        return match ($party) {
            CancellationParty::Customer, CancellationParty::Artisan => 'user',
            CancellationParty::Admin => 'admin',
            CancellationParty::System => 'system',
            default => 'unknown',
        };
    }

    private static function cancellationInitiatedByLabel(?CancellationParty $party): string
    {
        return match ($party) {
            CancellationParty::Customer => 'Customer',
            CancellationParty::Artisan => 'Artisan',
            CancellationParty::Admin => 'Platform',
            CancellationParty::System => 'System',
            default => '—',
        };
    }
}
