<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Enums\AdminAssignableRole;
use App\Models\Admin;
use App\Rules\AdminEmailDomain;
use App\Rules\StrongPassword;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateAdminAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin') !== null;
    }

    protected function prepareForValidation(): void
    {
        if ($this->input('password') === '') {
            $this->merge(['password' => null]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Admin $subject */
        $subject = $this->route('admin');
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('admins', 'email')->ignore($subject->id), new AdminEmailDomain],
            'password' => ['nullable', 'string', 'confirmed', new StrongPassword],
            'is_active' => ['sometimes', 'boolean'],
        ];

        if (! $subject->hasRole('super_admin')) {
            $rules['role'] = ['required', Rule::enum(AdminAssignableRole::class)];
        }

        return $rules;
    }
}
