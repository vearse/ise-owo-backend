<?php

namespace App\Http\Requests\Artisan;

use App\Enums\ArtisanToolStatus;
use App\Http\Requests\BaseRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Validation\Rule;

class StoreArtisanToolRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'tool_id' => ['nullable', 'integer', 'exists:tools,id'],
            'name' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::enum(ArtisanToolStatus::class)],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v): void {
            $toolId = $this->input('tool_id');
            $name = $this->input('name');
            $hasTool = $toolId !== null && $toolId !== '' && (int) $toolId > 0;
            $hasName = is_string($name) && trim($name) !== '';

            if ($hasTool && $hasName) {
                $v->errors()->add('name', 'Omit name when adding a catalog tool by tool_id.');
            }
            if (! $hasTool && ! $hasName) {
                $v->errors()->add('tool_id', 'Provide tool_id for a catalog tool or name for a manual tool.');
            }
        });
    }
}
