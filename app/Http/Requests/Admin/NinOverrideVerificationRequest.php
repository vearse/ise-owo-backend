<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class NinOverrideVerificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nin_verified' => ['sometimes', 'boolean'],
            'nin_status' => ['sometimes', 'nullable', 'string', Rule::in(['not_submitted', 'pending', 'verified', 'failed'])],
            'reason' => ['required', 'string', 'max:5000'],
            'admin_details' => ['sometimes', 'nullable', 'string', 'max:10000'],
        ];
    }
}
