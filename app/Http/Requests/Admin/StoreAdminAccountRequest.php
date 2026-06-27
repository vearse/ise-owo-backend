<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Enums\AdminAssignableRole;
use App\Rules\AdminEmailDomain;
use App\Rules\StrongPassword;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StoreAdminAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin') !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('admins', 'email'), new AdminEmailDomain],
            'password' => ['required', 'string', 'confirmed', new StrongPassword],
            'role' => ['required', Rule::enum(AdminAssignableRole::class)],
        ];
    }
}
