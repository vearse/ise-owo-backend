<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Artisan;

use App\Enums\ArtisanGuarantorType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateArtisanGuarantorRequest extends FormRequest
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
            'first_name' => ['sometimes', 'string', 'min:2', 'max:80'],
            'last_name' => ['sometimes', 'string', 'min:2', 'max:80'],
            'phone' => ['sometimes', 'string', 'min:10', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'guarantor_type' => ['sometimes', 'string', Rule::in(ArtisanGuarantorType::values())],
            'relationship_note' => ['nullable', 'string', 'max:500'],
        ];
    }
}
