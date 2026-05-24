<?php

namespace App\Services\Artisan;

use App\Enums\ArtisanToolStatus;
use App\Enums\PlanStatus;
use App\Models\ArtisanProfile;
use App\Models\ArtisanTool;
use App\Models\Plan;
use App\Models\Tool;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ArtisanToolService
{
    public const BULK_MAX = 50;

    /**
     * Distinct catalog tools linked to any service this artisan offers.
     *
     * @return Collection<int, Tool>
     */
    public function suggestedTools(ArtisanProfile $profile): Collection
    {
        $serviceIds = $profile->services()->pluck('service_id')->unique()->filter()->values();
        if ($serviceIds->isEmpty()) {
            return new Collection;
        }

        return Tool::query()
            ->where('is_active', true)
            ->whereHas('services', fn ($q) => $q->whereIn('services.id', $serviceIds))
            ->with(['services' => fn ($q) => $q->whereIn('services.id', $serviceIds)])
            ->orderBy('name')
            ->get()
            ->unique('id')
            ->values();
    }

    /**
     * @return Collection<int, ArtisanTool>
     */
    public function listForProfile(ArtisanProfile $profile): Collection
    {
        $rows = $profile->artisanTools()
            ->with(['tool.services'])
            ->orderBy('name')
            ->get();

        if ($rows->isEmpty()) {
            return $rows;
        }

        $userId = $profile->user_id;
        $ids = $rows->pluck('id')->all();
        $nextPlans = Plan::query()
            ->select(['id', 'remindable_id', 'remind_at', 'body'])
            ->where('user_id', $userId)
            ->where('remindable_type', (new ArtisanTool)->getMorphClass())
            ->whereIn('remindable_id', $ids)
            ->where('status', PlanStatus::Pending)
            ->orderBy('remind_at')
            ->get()
            ->groupBy('remindable_id');

        foreach ($rows as $row) {
            $plansForTool = $nextPlans->get($row->id);
            $hit = $plansForTool?->first();
            $raw = $hit?->remind_at;
            $row->setAttribute(
                'next_plan_remind_at',
                $raw !== null ? Carbon::parse($raw)->toIso8601String() : null
            );
            $row->setAttribute('next_plan_id', $hit?->id);
        }

        return $rows;
    }

    /**
     * @param  array{tool_id?: ?int, name?: ?string, status: string}  $data
     */
    public function store(ArtisanProfile $profile, array $data): ArtisanTool
    {
        $status = ArtisanToolStatus::from($data['status']);
        $toolId = isset($data['tool_id']) ? (int) $data['tool_id'] : null;

        if ($toolId !== null && $toolId > 0) {
            $tool = Tool::query()->whereKey($toolId)->where('is_active', true)->first();
            if (! $tool) {
                throw ValidationException::withMessages(['tool_id' => ['Invalid or inactive tool.']]);
            }

            return $this->upsertCatalogRow($profile, $tool, $status);
        }

        $name = trim((string) ($data['name'] ?? ''));
        if ($name === '') {
            throw ValidationException::withMessages(['name' => ['Name is required for a manual tool.']]);
        }

        $this->assertUniqueManualName($profile, $name);

        return $profile->artisanTools()->create([
            'tool_id' => null,
            'name' => $name,
            'status' => $status,
        ]);
    }

    /**
     * @param  list<array{tool_id: int, status: string}>  $items
     * @return Collection<int, ArtisanTool>
     */
    public function bulkFromSuggestions(ArtisanProfile $profile, array $items): Collection
    {
        if (count($items) > self::BULK_MAX) {
            throw ValidationException::withMessages(['items' => ['At most '.self::BULK_MAX.' tools per request.']]);
        }

        $suggestedIds = $this->suggestedTools($profile)->pluck('id')->all();

        return DB::transaction(function () use ($profile, $items, $suggestedIds): Collection {
            $out = new Collection;
            foreach ($items as $i => $row) {
                $tid = (int) ($row['tool_id'] ?? 0);
                if (! in_array($tid, $suggestedIds, true)) {
                    throw ValidationException::withMessages([
                        "items.{$i}.tool_id" => ['This tool is not in your suggestions for the services you offer.'],
                    ]);
                }
                $tool = Tool::query()->whereKey($tid)->where('is_active', true)->firstOrFail();
                $status = ArtisanToolStatus::from($row['status']);
                $out->push($this->upsertCatalogRow($profile, $tool, $status));
            }

            return $out;
        });
    }

    /**
     * @param  array{status?: string, name?: ?string}  $data
     */
    public function update(ArtisanTool $row, array $data): ArtisanTool
    {
        if (array_key_exists('status', $data)) {
            $row->status = ArtisanToolStatus::from($data['status']);
        }
        if (array_key_exists('name', $data) && $row->tool_id === null) {
            $name = trim((string) $data['name']);
            if ($name === '') {
                throw ValidationException::withMessages(['name' => ['Name cannot be empty.']]);
            }
            $this->assertUniqueManualName($row->artisanProfile, $name, $row->id);
            $row->name = $name;
        } elseif (array_key_exists('name', $data) && $row->tool_id !== null) {
            throw ValidationException::withMessages(['name' => ['Cannot rename a catalog-linked tool from the API.']]);
        }
        $row->save();

        return $row->fresh()->load('tool');
    }

    public function delete(ArtisanTool $row): void
    {
        $row->delete();
    }

    private function upsertCatalogRow(ArtisanProfile $profile, Tool $tool, ArtisanToolStatus $status): ArtisanTool
    {
        return $profile->artisanTools()->updateOrCreate(
            [
                'artisan_profile_id' => $profile->id,
                'tool_id' => $tool->id,
            ],
            [
                'name' => $tool->name,
                'status' => $status,
            ]
        )->load('tool');
    }

    private function assertUniqueManualName(ArtisanProfile $profile, string $name, ?int $ignoreId = null): void
    {
        $normalized = mb_strtolower($name);
        $q = $profile->artisanTools()
            ->whereNull('tool_id')
            ->whereRaw('LOWER(name) = ?', [$normalized]);
        if ($ignoreId !== null) {
            $q->where('id', '!=', $ignoreId);
        }
        if ($q->exists()) {
            throw ValidationException::withMessages(['name' => ['You already have a manual tool with this name.']]);
        }
    }
}
