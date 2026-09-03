<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Artisan;

use App\Enums\ArtisanGuarantorType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StoreArtisanGuarantorRequest extends FormRequest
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
            'first_name' => ['required', 'string', 'min:2', 'max:80'],
            'last_name' => ['required', 'string', 'min:2', 'max:80'],
            'phone' => ['required', 'string', 'min:10', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'guarantor_type' => ['required', 'string', Rule::in(ArtisanGuarantorType::values())],
            'relationship_note' => ['nullable', 'string', 'max:500'],
            'consent_confirmed' => ['required', 'accepted'],
        ];
    }
}
