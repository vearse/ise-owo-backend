<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Enums\JobStatus;
use App\Enums\UserType;
use App\Models\ArtisanProfile;
use App\Models\Job;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class AdminReportExportService
{
    public function jobsCsv(CarbonInterface $from, CarbonInterface $to): StreamedResponse
    {
        $fromStr = $from instanceof Carbon ? $from->toDateTimeString() : (string) $from;
        $toStr = $to instanceof Carbon ? $to->toDateTimeString() : (string) $to;

        $filename = 'jobs-'.$from->format('Y-m-d').'_to_'.$to->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($fromStr, $toStr): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fputcsv($handle, [
                'id',
                'uuid',
                'status',
                'customer_id',
                'customer_name',
                'customer_phone',
                'artisan_id',
                'artisan_name',
                'service',
                'agreed_price',
                'created_at',
                'completed_at',
            ]);

            Job::query()
                ->operational()
                ->with(['customer:id,name,phone', 'artisan:id,name', 'service:id,name'])
                ->whereBetween('created_at', [$fromStr, $toStr])
                ->orderBy('id')
                ->chunk(500, function ($jobs) use ($handle): void {
                    foreach ($jobs as $job) {
                        $status = $job->status instanceof JobStatus ? $job->status->value : (string) $job->status;
                        fputcsv($handle, [
                            $job->id,
                            $job->uuid,
                            $status,
                            $job->customer_id,
                            $job->customer?->name ?? '',
                            $job->customer?->phone ?? '',
                            $job->artisan_id,
                            $job->artisan?->name ?? '',
                            $job->service?->name ?? '',
                            $job->agreed_price !== null ? (string) $job->agreed_price : '',
                            optional($job->created_at)?->toIso8601String() ?? '',
                            optional($job->completed_at)?->toIso8601String() ?? '',
                        ]);
                    }
                });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function artisansCsv(CarbonInterface $from, CarbonInterface $to): StreamedResponse
    {
        $filename = 'artisans-'.$from->format('Y-m-d').'_to_'.$to->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($from, $to): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fputcsv($handle, [
                'profile_id',
                'user_id',
                'name',
                'phone',
                'profile_status',
                'tier',
                'base_state',
                'base_lga',
                'services_count',
                'created_at',
                'updated_at',
            ]);

            ArtisanProfile::query()
                ->with(['user:id,name,phone', 'baseState:id,name', 'baseLga:id,name'])
                ->withCount('services')
                ->where(function (Builder $q) use ($from, $to): void {
                    $q->whereBetween('created_at', [$from, $to])
                        ->orWhereBetween('updated_at', [$from, $to]);
                })
                ->orderBy('id')
                ->chunk(500, function ($profiles) use ($handle): void {
                    foreach ($profiles as $p) {
                        fputcsv($handle, [
                            $p->id,
                            $p->user_id,
                            $p->user?->name ?? '',
                            $p->user?->phone ?? '',
                            is_string($p->profile_status) ? $p->profile_status : (string) $p->profile_status,
                            $p->tier ?? '',
                            $p->baseState?->name ?? '',
                            $p->baseLga?->name ?? '',
                            $p->services_count,
                            optional($p->created_at)?->toIso8601String() ?? '',
                            optional($p->updated_at)?->toIso8601String() ?? '',
                        ]);
                    }
                });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Customer accounts created in range.
     */
    public function customersCsv(CarbonInterface $from, CarbonInterface $to): StreamedResponse
    {
        $filename = 'customers-'.$from->format('Y-m-d').'_to_'.$to->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($from, $to): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fputcsv($handle, [
                'id',
                'name',
                'phone',
                'email',
                'default_state',
                'default_lga',
                'created_at',
                'last_seen_at',
            ]);

            User::query()
                ->where('user_type', UserType::User)
                ->with(['locations' => fn ($q) => $q->where('is_default', true)->with(['state:id,name', 'lga:id,name'])])
                ->whereBetween('created_at', [$from, $to])
                ->orderBy('id')
                ->chunk(500, function ($users) use ($handle): void {
                    foreach ($users as $u) {
                        $loc = $u->locations->first();
                        fputcsv($handle, [
                            $u->id,
                            $u->name,
                            $u->phone ?? '',
                            $u->email ?? '',
                            $loc?->state?->name ?? '',
                            $loc?->lga?->name ?? '',
                            optional($u->created_at)?->toIso8601String() ?? '',
                            optional($u->last_seen_at)?->toIso8601String() ?? '',
                        ]);
                    }
                });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
