<?php

namespace App\Http\Requests;

class UpdatePlanRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'remind_at' => ['sometimes', 'date'],
            'title' => ['nullable', 'string', 'max:255'],
            'body' => ['nullable', 'string', 'max:5000'],
            'meta' => ['nullable', 'array'],
        ];
    }
}
