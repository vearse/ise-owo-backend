<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\PreBookings;

use App\Http\Controllers\Controller;
use App\Models\PreBookingInquiry;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class PreBookingInquiryController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user('admin')?->can('jobs.view'), 403);

        $filters = [
            'search' => $request->string('search')->trim()->toString(),
            'status' => $request->string('status')->trim()->toString(),
            'date_from' => $request->string('date_from')->trim()->toString(),
            'date_to' => $request->string('date_to')->trim()->toString(),
        ];

        $paginator = $this->paginate($request);

        return Inertia::render('Admin/PreBookings/Index', [
            'filters' => $filters,
            'inquiriesPaginator' => $paginator,
        ]);
    }

    /**
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    private function paginate(Request $request): LengthAwarePaginator
    {
        $perPage = max(5, min(100, (int) $request->input('per_page', 20)));

        $query = PreBookingInquiry::query()
            ->with([
                'customer:id,name,phone',
                'artisan:id,name,phone',
                'service:id,name',
                'serviceCategory:id,name',
            ])
            ->orderByDesc('id');

        $this->applyFilters($query, $request);

        /** @var LengthAwarePaginator<PreBookingInquiry> $paginator */
        $paginator = $query->paginate($perPage)->withQueryString();

        /** @phpstan-ignore-next-line */
        return $paginator->through(fn (PreBookingInquiry $inquiry): array => [
            'id' => $inquiry->id,
            'uuid' => $inquiry->uuid,
            'status' => $inquiry->status instanceof \BackedEnum ? $inquiry->status->value : (string) $inquiry->status,
            'customer_name' => $inquiry->customer?->name ?? '—',
            'artisan_name' => $inquiry->artisan?->name ?? '—',
            'service_name' => $inquiry->service?->name ?? $inquiry->serviceCategory?->name ?? '—',
            'customer_area' => $inquiry->customer_area,
            'customer_exchange_count' => $inquiry->customer_exchange_count,
            'artisan_reply_count' => $inquiry->artisan_reply_count,
            'created_at' => $inquiry->created_at?->toIso8601String(),
            'expires_at' => $inquiry->expires_at?->toIso8601String(),
            'converted_job_id' => $inquiry->converted_job_id,
        ]);
    }

    private function applyFilters(Builder $query, Request $request): void
    {
        $status = $request->string('status')->trim()->toString();
        if ($status !== '') {
            $query->where('status', $status);
        }

        $dateFrom = $request->string('date_from')->trim()->toString();
        if ($dateFrom !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
            $query->whereDate('created_at', '>=', $dateFrom);
        }

        $dateTo = $request->string('date_to')->trim()->toString();
        if ($dateTo !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
            $query->whereDate('created_at', '<=', $dateTo);
        }

        $search = $request->string('search')->trim()->toString();
        if ($search !== '') {
            $escaped = sprintf('%%%s%%', addcslashes($search, '\\%_'));
            $query->where(function (Builder $inner) use ($escaped): void {
                $inner->where('uuid', 'like', $escaped)
                    ->orWhereHas('customer', fn (Builder $q) => $q->whereRaw('LOWER(name) LIKE LOWER(?)', [$escaped])
                        ->orWhere('phone', 'like', $escaped))
                    ->orWhereHas('artisan', fn (Builder $q) => $q->whereRaw('LOWER(name) LIKE LOWER(?)', [$escaped])
                        ->orWhere('phone', 'like', $escaped));
            });
        }
    }
}
