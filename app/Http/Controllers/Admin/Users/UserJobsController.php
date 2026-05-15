<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Users;

use App\Enums\JobStatus;
use App\Http\Controllers\Controller;
use App\Models\Job;
use App\Models\User;
use App\Support\ApiUserFormatter;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class UserJobsController extends Controller
{
    public function index(Request $request, User $user): Response
    {
        $perspectiveRaw = $request->string('perspective')->toString();
        $perspective = $perspectiveRaw === 'artisan' ? 'artisan' : 'customer';

        $perPage = (int) $request->input('per_page', 20);
        $perPage = max(5, min(100, $perPage));

        $base = Job::query()
            ->operational()
            ->with([
                'customer:id,name,phone,avatar',
                'artisan:id,name,phone,avatar',
                'service:id,name',
                'serviceCategory:id,name',
            ]);

        if ($perspective === 'artisan') {
            $base->where('artisan_id', $user->id);
        } else {
            $base->where('customer_id', $user->id);
        }

        /** @phpstan-ignore-next-line */
        $paginator = $base->orderByDesc('id')->paginate($perPage)->withQueryString();

        /** @phpstan-ignore-next-line */
        $paginator->through(function (Job $job) use ($perspective): array {
            $status = $job->status instanceof JobStatus ? $job->status : JobStatus::Pending;

            $counterparty = $perspective === 'customer'
                ? [
                    'label' => 'Artisan',
                    'name' => $job->artisan?->name ?? '—',
                    'user_id' => $job->artisan_id,
                ]
                : [
                    'label' => 'Customer',
                    'name' => $job->customer?->name ?? '—',
                    'user_id' => $job->customer_id,
                ];

            return [
                'id' => $job->id,
                'uuid' => $job->uuid,
                'title' => $job->title,
                'primary_label' => $job->title ?? '#'.$job->id,
                'secondary_line' => trim(($job->service?->name ?? '—').' · '.str_replace('_', ' ', $status->value)),
                'avatar_url' => ApiUserFormatter::publicAvatarUrl(
                    $perspective === 'customer' ? ($job->artisan?->avatar ?? null) : ($job->customer?->avatar ?? null)
                ),
                'customer' => ['id' => $job->customer_id, 'name' => $job->customer?->name],
                'artisan' => ['id' => $job->artisan_id, 'name' => $job->artisan?->name],
                'service' => ['name' => $job->service?->name],
                'status' => $status->value,
                'status_label' => str_replace('_', ' ', $status->value),
                'agreed_price' => $job->agreed_price !== null ? (string) $job->agreed_price : null,
                'created_at' => optional($job->created_at)->toIso8601String(),
                'counterparty' => $counterparty,
            ];
        });

        $user->loadMissing('artisanProfile:id,user_id');

        return Inertia::render('Admin/Users/Jobs', [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
            ],
            'perspective' => $perspective,
            'has_artisan_profile' => $user->artisanProfile !== null,
            'jobsPaginator' => $paginator,
            'filters' => [
                'perspective' => $perspective,
                'per_page' => $perPage,
            ],
        ]);
    }
}
