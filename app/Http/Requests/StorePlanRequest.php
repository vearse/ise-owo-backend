<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Validation\Rule;

class StorePlanRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'remind_at' => ['required', 'date'],
            'remindable_type' => ['required', 'string', Rule::in(['job', 'artisan_tool', 'manual'])],
            'remindable_id' => ['required_unless:remindable_type,manual', 'nullable', 'integer', 'min:1'],
            'title' => ['nullable', 'string', 'max:255'],
            'body' => ['nullable', 'string', 'max:5000'],
            'meta' => ['nullable', 'array'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v): void {
            if ($this->input('remindable_type') !== 'manual') {
                return;
            }
            $title = trim((string) ($this->input('title') ?? ''));
            $body = trim((string) ($this->input('body') ?? ''));
            if ($title === '' && $body === '') {
                $v->errors()->add('title', 'Add a title or notes for a manual reminder.');
            }
        });
    }
}
