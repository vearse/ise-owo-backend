<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Models\Tool;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

final class AdminToolController extends Controller
{
    public function index(): JsonResponse
    {
        $tools = Tool::query()->orderBy('name')->get();

        return response()->success($tools);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:191'],
            'slug' => ['nullable', 'string', 'max:191'],
            'description' => ['nullable', 'string', 'max:10000'],
            'icon' => ['nullable', 'string', 'max:191'],
            'category' => ['nullable', 'string', 'max:191'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $slug = $data['slug'] ?? Str::slug($data['name']);
        abort_if(Tool::query()->where('slug', $slug)->exists(), 422, 'Tool slug already exists.');

        $tool = Tool::query()->create([
            'name' => $data['name'],
            'slug' => $slug,
            'description' => $data['description'] ?? null,
            'icon' => $data['icon'] ?? null,
            'category' => $data['category'] ?? null,
            'is_active' => $data['is_active'] ?? true,
        ]);

        return response()->success($tool, 'Tool created.', 201);
    }

    public function update(Request $request, Tool $tool): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:191'],
            'description' => ['sometimes', 'nullable', 'string', 'max:10000'],
            'icon' => ['sometimes', 'nullable', 'string', 'max:191'],
            'category' => ['sometimes', 'nullable', 'string', 'max:191'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $tool->fill($data);
        $tool->save();

        return response()->success($tool->fresh(), 'Tool updated.');
    }

    /** Sync pivot rows service_tools */
    public function syncService(Request $request, Service $service): JsonResponse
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

        $service->load('tools');

        return response()->success($service->tools, 'Service tools synced.');
    }

    public function toolsForService(Service $service): JsonResponse
    {
        return response()->success($service->tools()->orderBy('name')->get());
    }
}
