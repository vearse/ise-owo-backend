<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

final class UpdateCatalogServiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin')?->can('services.update') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'icon' => ['nullable', 'string', 'max:255'],
            'price' => ['sometimes', 'required', 'numeric', 'min:0'],
            'avg_hours' => ['nullable', 'numeric', 'min:0'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'packages' => ['sometimes', 'array', 'min:1'],
            'packages.*.id' => ['nullable', 'integer'],
            'packages.*.name' => ['required_with:packages', 'string', 'max:255'],
            'packages.*.description' => ['nullable', 'string', 'max:5000'],
            'packages.*.price' => ['required_with:packages', 'numeric', 'min:0'],
            'packages.*.estimated_hours' => ['nullable', 'numeric', 'min:0'],
            'packages.*.requires_materials' => ['nullable', 'boolean'],
            'packages.*.sort_order' => ['nullable', 'integer', 'min:0'],
            'packages.*.is_active' => ['nullable', 'boolean'],
        ];
    }
}
