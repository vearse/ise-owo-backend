<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Collections;

use App\Enums\CustomerBundleStatus;
use App\Http\Controllers\Controller;
use App\Models\CustomerBundle;
use App\Services\Admin\AdminCustomerBundleQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class CustomerBundleController extends Controller
{
    public function __construct(
        private AdminCustomerBundleQuery $queries,
    ) {}

    public function userIndex(Request $request): Response
    {
        return Inertia::render('Admin/Collections/UserBundles/Index', [
            'bundlesPaginator' => $this->queries->paginate($request, false),
            'filters' => [
                'status' => $request->string('status')->toString(),
                'search' => $request->string('search')->toString(),
            ],
            'statusOptions' => collect(CustomerBundleStatus::cases())
                ->map(fn (CustomerBundleStatus $s) => ['value' => $s->value, 'label' => ucfirst(str_replace('_', ' ', $s->value))])
                ->values()
                ->all(),
        ]);
    }

    public function managedIndex(Request $request): Response
    {
        return Inertia::render('Admin/Collections/ManagedCollections/Index', [
            'bundlesPaginator' => $this->queries->paginate($request, true),
            'filters' => [
                'status' => $request->string('status')->toString(),
                'search' => $request->string('search')->toString(),
            ],
            'statusOptions' => collect(CustomerBundleStatus::cases())
                ->map(fn (CustomerBundleStatus $s) => ['value' => $s->value, 'label' => ucfirst(str_replace('_', ' ', $s->value))])
                ->values()
                ->all(),
        ]);
    }

    public function userShow(string $uuid): Response
    {
        $bundle = CustomerBundle::query()->where('uuid', $uuid)->where('managed_by_platform', false)->firstOrFail();

        return Inertia::render('Admin/Collections/UserBundles/Show', [
            'bundle' => $this->queries->showPayload($bundle),
        ]);
    }

    public function managedShow(string $uuid): Response
    {
        $bundle = CustomerBundle::query()->where('uuid', $uuid)->where('managed_by_platform', true)->firstOrFail();

        return Inertia::render('Admin/Collections/ManagedCollections/Show', [
            'bundle' => $this->queries->showPayload($bundle),
        ]);
    }

    public function updateNotes(Request $request, string $uuid): RedirectResponse
    {
        $bundle = CustomerBundle::query()->where('uuid', $uuid)->where('managed_by_platform', true)->firstOrFail();

        $data = $request->validate([
            'internal_notes' => ['nullable', 'string', 'max:10000'],
        ]);

        $bundle->update(['internal_notes' => $data['internal_notes'] ?? null]);

        return redirect()->back()->with('success', 'Internal notes saved.');
    }
}
