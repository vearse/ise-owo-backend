<?php

namespace App\Http\Requests\Artisan;

use App\Enums\ArtisanToolStatus;
use App\Http\Requests\BaseRequest;
use App\Services\Artisan\ArtisanToolService;
use Illuminate\Validation\Rule;

class BulkStoreSuggestedArtisanToolsRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1', 'max:'.ArtisanToolService::BULK_MAX],
            'items.*.tool_id' => ['required', 'integer', 'exists:tools,id'],
            'items.*.status' => ['required', Rule::enum(ArtisanToolStatus::class)],
        ];
    }
}
