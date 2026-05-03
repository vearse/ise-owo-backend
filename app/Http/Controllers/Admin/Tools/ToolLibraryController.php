<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Tools;

use App\Http\Controllers\Api\V1\Admin\AdminToolController;
use App\Http\Controllers\Controller;
use App\Models\Tool;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

final class ToolLibraryController extends Controller
{
    /** Order aligns with domains in database/seeders/ToolSeeder.php (used by ServiceToolSeeder). */
    private const TOOL_CATEGORY_ORDER = [
        'Electrical',
        'Plumbing',
        'Carpentry',
        'Welding',
        'Painting',
        'Masonry',
        'Cleaning',
        'Gardening',
        'Automotive',
        'Tech',
        'Photography',
        'Videography',
        'Beauty',
        'Tailoring',
        'Leather',
        'Moving',
        'Appliances',
        'Kitchen',
        'Catering',
        'Training',
        'Fitness',
        'HVAC',
        'Tiling',
        'Pool',
        'Driving',
        'Events',
        'Printing',
        'Framing',
        'General',
    ];

    public function index(): Response
    {
        $tools = Tool::query()->orderBy('name')->get();

        $grouped = [];
        foreach ($tools as $tool) {
            $label = trim((string) ($tool->category ?? ''));
            if ($label === '') {
                $label = 'Uncategorized';
            }
            $grouped[$label][] = $tool;
        }

        uksort($grouped, static function (string $a, string $b): int {
            return self::categoryRank($a) <=> self::categoryRank($b);
        });

        $toolsByCategory = [];
        foreach ($grouped as $label => $items) {
            $toolsByCategory[] = [
                'categoryLabel' => $label,
                'tools' => array_values($items),
            ];
        }

        return Inertia::render('Admin/Tools/Index', [
            'toolsByCategory' => $toolsByCategory,
        ]);
    }

    /** @return array{0: int, 1: int|string} */
    private static function categoryRank(string $label): array
    {
        if ($label === 'Uncategorized') {
            return [2, ''];
        }

        $idx = array_search($label, self::TOOL_CATEGORY_ORDER, true);
        if ($idx !== false) {
            return [0, $idx];
        }

        return [1, mb_strtolower($label)];
    }

    /** @see AdminToolController::store */
    public function store(Request $request): RedirectResponse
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

        if (Tool::query()->where('slug', $slug)->exists()) {
            return redirect()->back()->with('error', 'That tool slug already exists.');
        }

        Tool::query()->create([
            'name' => $data['name'],
            'slug' => $slug,
            'description' => $data['description'] ?? null,
            'icon' => $data['icon'] ?? null,
            'category' => $data['category'] ?? null,
            'is_active' => $data['is_active'] ?? true,
        ]);

        return redirect()->back()->with('success', 'Tool created.');
    }

    /** @see AdminToolController::update */
    public function update(Request $request, Tool $tool): RedirectResponse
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

        return redirect()->back()->with('success', 'Tool updated.');
    }
}
