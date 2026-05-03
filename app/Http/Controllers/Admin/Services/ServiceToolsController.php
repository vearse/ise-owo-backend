<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Services;

use App\Http\Controllers\Api\V1\Admin\AdminToolController;
use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Models\Tool;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class ServiceToolsController extends Controller
{
    public function edit(Service $service): Response
    {
        $service->load(['category:id,name,group']);

        $toolsCatalog = Tool::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'slug', 'category', 'description']);

        $assigned = $service->tools()->orderBy('name')->get();

        /** @var list<array{tool_id:int, is_required:bool, is_recommended:bool, priority:int}> */
        $pivotPayload = [];

        foreach ($assigned as $t) {
            $pivot = $t->pivot;
            $pivotPayload[] = [
                'tool_id' => $t->id,
                'is_required' => (bool) $pivot->is_required,
                'is_recommended' => (bool) $pivot->is_recommended,
                'priority' => (int) $pivot->priority,
            ];
        }

        return Inertia::render('Admin/Services/Tools', [
            'service' => $service,
            'toolsCatalog' => $toolsCatalog,
            'attached' => $pivotPayload,
        ]);
    }

    /** @see AdminToolController::syncService */
    public function sync(Request $request, Service $service): RedirectResponse
    {
        $data = $request->validate([
            'tools' => ['present', 'array'],
            'tools.*.tool_id' => ['required', 'integer', 'exists:tools,id'],
            'tools.*.is_required' => ['sometimes', 'boolean'],
            'tools.*.is_recommended' => ['sometimes', 'boolean'],
            'tools.*.priority' => ['sometimes', 'integer', 'min:0', 'max:9999'],
        ]);

        $payload = [];

        foreach ($data['tools'] as $row) {
            $payload[(int) $row['tool_id']] = [
                'is_required' => (bool) ($row['is_required'] ?? false),
                'is_recommended' => (bool) ($row['is_recommended'] ?? false),
                'priority' => (int) ($row['priority'] ?? 0),
            ];
        }

        $service->tools()->sync($payload);

        return redirect()->back()->with('success', 'Tools linked to service.');
    }
}
