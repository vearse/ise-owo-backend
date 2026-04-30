<?php

namespace App\Http\Controllers\Api\V1\Artisan;

use App\Http\Controllers\Controller;
use App\Http\Requests\Artisan\BulkStoreSuggestedArtisanToolsRequest;
use App\Http\Requests\Artisan\StoreArtisanToolRequest;
use App\Http\Requests\Artisan\UpdateArtisanToolRequest;
use App\Models\ArtisanTool;
use App\Services\Artisan\ArtisanToolService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ArtisanToolController extends Controller
{
    public function __construct(
        private ArtisanToolService $tools,
    ) {}

    public function suggestions(Request $request): JsonResponse
    {
        $profile = $request->user()->artisanProfile;
        if (! $profile) {
            return response()->badRequest('No artisan profile.');
        }

        return response()->success($this->tools->suggestedTools($profile)->values());
    }

    public function index(Request $request): JsonResponse
    {
        $profile = $request->user()->artisanProfile;
        if (! $profile) {
            return response()->badRequest('No artisan profile.');
        }

        return response()->success($this->tools->listForProfile($profile));
    }

    public function store(StoreArtisanToolRequest $request): JsonResponse
    {
        $profile = $request->user()->artisanProfile ?? $request->user()->artisanProfile()->create(['profile_status' => 'incomplete']);
        $row = $this->tools->store($profile, $request->validated());

        return response()->created($row->load('tool'));
    }

    public function bulkSuggested(BulkStoreSuggestedArtisanToolsRequest $request): JsonResponse
    {
        $profile = $request->user()->artisanProfile;
        if (! $profile) {
            return response()->badRequest('No artisan profile.');
        }
        $rows = $this->tools->bulkFromSuggestions($profile, $request->validated()['items']);

        return response()->success($rows->load('tool'), 'Tools saved.');
    }

    public function update(UpdateArtisanToolRequest $request, int $id): JsonResponse
    {
        $row = $this->resolveTool($request, $id);
        $updated = $this->tools->update($row, $request->validated());

        return response()->success($updated, 'Updated.');
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $row = $this->resolveTool($request, $id);
        $this->tools->delete($row);

        return response()->success(null, 'Removed.');
    }

    private function resolveTool(Request $request, int $id): ArtisanTool
    {
        $profile = $request->user()->artisanProfile;
        abort_if(! $profile, 400, 'No artisan profile.');

        return ArtisanTool::query()->where('artisan_profile_id', $profile->id)->findOrFail($id);
    }
}
