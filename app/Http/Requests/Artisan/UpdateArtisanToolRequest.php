<?php

namespace App\Http\Requests\Artisan;

use App\Enums\ArtisanToolStatus;
use App\Http\Requests\BaseRequest;
use Illuminate\Validation\Rule;

class UpdateArtisanToolRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'status' => ['sometimes', Rule::enum(ArtisanToolStatus::class)],
            'name' => ['sometimes', 'string', 'max:255'],
        ];
    }
}
