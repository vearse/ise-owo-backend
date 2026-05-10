<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JobSosAlert;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class JobSosDeskController extends Controller
{
    public function index(Request $request): Response
    {
        $perPage = (int) $request->input('per_page', 20);
        $perPage = max(5, min(50, $perPage));

        $paginator = JobSosAlert::query()
            ->with([
                'job:id,uuid,title,customer_id,artisan_id,status',
                'job.customer:id,name,phone',
                'job.artisan:id,name,phone',
                'raisedBy:id,name,phone',
            ])
            ->whereNull('ended_at')
            ->orderByDesc('started_at')
            ->paginate($perPage)
            ->withQueryString()
            ->through(fn (JobSosAlert $a): array => $this->deskRow($a));

        return Inertia::render('Admin/Sos/Index', [
            'alertsPaginator' => $paginator,
        ]);
    }

    /**
     * Full alert detail: map, pings trail, booking context, triage form.
     */
    public function show(JobSosAlert $jobSosAlert): Response
    {
        $jobSosAlert->load([
            'raisedBy:id,name,phone,email',
            'acknowledgedByAdmin:id,name,email',
            'locations' => function ($q): void {
                $q->orderByDesc('recorded_at')->limit(250);
            },
            'job' => function ($q): void {
                $q->with(['customer:id,name,phone,email', 'artisan:id,name,phone,email', 'service:id,name', 'state:id,name', 'lga:id,name']);
            },
        ]);

        $job = $jobSosAlert->job;
        if ($job === null) {
            abort(404);
        }

        $status = $job->status;
        $jobStatusVal = $status instanceof \BackedEnum ? $status->value : (string) $status;

        $lat = $jobSosAlert->last_latitude !== null ? (string) $jobSosAlert->last_latitude : null;
        $lng = $jobSosAlert->last_longitude !== null ? (string) $jobSosAlert->last_longitude : null;

        return Inertia::render('Admin/Sos/Show', [
            'alert' => [
                'uuid' => $jobSosAlert->uuid,
                'role' => $jobSosAlert->role,
                'started_at' => $jobSosAlert->started_at?->toIso8601String(),
                'ended_at' => $jobSosAlert->ended_at?->toIso8601String(),
                'is_open' => $jobSosAlert->ended_at === null,
                'last_latitude' => $lat,
                'last_longitude' => $lng,
                'last_accuracy' => $jobSosAlert->last_accuracy !== null ? (string) $jobSosAlert->last_accuracy : null,
                'admin_notes' => $jobSosAlert->admin_notes,
                'acknowledged_at' => $jobSosAlert->acknowledged_at?->toIso8601String(),
                'acknowledged_by_admin' => $jobSosAlert->acknowledgedByAdmin ? [
                    'name' => $jobSosAlert->acknowledgedByAdmin->name,
                    'email' => $jobSosAlert->acknowledgedByAdmin->email,
                ] : null,
                'raised_by' => $jobSosAlert->raisedBy ? [
                    'name' => $jobSosAlert->raisedBy->name,
                    'phone' => $jobSosAlert->raisedBy->phone,
                    'email' => $jobSosAlert->raisedBy->email,
                ] : null,
                'locations' => $jobSosAlert->locations->map(fn ($loc): array => [
                    'latitude' => (string) $loc->latitude,
                    'longitude' => (string) $loc->longitude,
                    'accuracy' => $loc->accuracy !== null ? (string) $loc->accuracy : null,
                    'recorded_at' => $loc->recorded_at?->toIso8601String(),
                ]),
            ],
            'job' => [
                'id' => $job->id,
                'uuid' => $job->uuid,
                'title' => $job->title,
                'status' => $jobStatusVal,
                'street_address' => $job->street_address,
                'area' => $job->area,
                'state' => $job->state?->name,
                'lga' => $job->lga?->name,
                'service_name' => $job->service?->name,
                'customer' => $job->customer ? [
                    'name' => $job->customer->name,
                    'phone' => $job->customer->phone,
                    'email' => $job->customer->email,
                ] : null,
                'artisan' => $job->artisan ? [
                    'name' => $job->artisan->name,
                    'phone' => $job->artisan->phone,
                    'email' => $job->artisan->email,
                ] : null,
            ],
            'maps' => [
                'embed_url' => $this->embedMapUrl($lat, $lng),
                'external_url' => $lat !== null && $lng !== null
                    ? 'https://www.google.com/maps?q='.$lat.','.$lng.'&z=16'
                    : null,
            ],
        ]);
    }

    private function embedMapUrl(?string $lat, ?string $lng): ?string
    {
        if ($lat === null || $lng === null) {
            return null;
        }

        $la = (float) $lat;
        $lo = (float) $lng;

        return 'https://maps.google.com/maps?q='.rawurlencode($la.','.$lo).'&z=16&ie=UTF8&iwloc=&output=embed';
    }

    private function deskRow(JobSosAlert $a): array
    {
        $status = $a->job?->status;
        $statusVal = $status instanceof \BackedEnum ? $status->value : (string) ($status ?? '');

        return [
            'uuid' => $a->uuid,
            'started_at' => $a->started_at?->toIso8601String(),
            'role' => $a->role,
            'last_latitude' => $a->last_latitude !== null ? (string) $a->last_latitude : null,
            'last_longitude' => $a->last_longitude !== null ? (string) $a->last_longitude : null,
            'last_accuracy' => $a->last_accuracy !== null ? (string) $a->last_accuracy : null,
            'job' => $a->job === null ? null : [
                'id' => $a->job->id,
                'uuid' => $a->job->uuid,
                'title' => $a->job->title,
                'status' => $statusVal,
                'customer' => $a->job->customer?->only(['id', 'name', 'phone']),
                'artisan' => $a->job->artisan?->only(['id', 'name', 'phone']),
            ],
            'raised_by' => $a->raisedBy?->only(['id', 'name', 'phone']),
        ];
    }
}
