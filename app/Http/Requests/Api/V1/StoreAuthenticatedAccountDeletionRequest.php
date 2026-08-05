<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use App\Enums\AccountDeletionReason;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

final class StoreAuthenticatedAccountDeletionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $comments = trim(strip_tags((string) $this->input('comments', '')));
        $this->merge([
            'comments' => $comments !== '' ? $comments : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', Rule::enum(AccountDeletionReason::class)],
            'comments' => ['nullable', 'string', 'max:500'],
            'confirm' => ['accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reason.required' => 'Select a reason for deleting your account.',
            'reason.enum' => 'Select a valid reason for deletion.',
            'comments.max' => 'Additional comments must not exceed 500 characters.',
            'confirm.accepted' => 'You must confirm that you understand this action is permanent.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            /** @var \App\Models\User $user */
            $user = $this->user();
            try {
                app(\App\Services\AccountDeletion\AccountDeletionRequestService::class)
                    ->assertNoPendingForUser($user);
            } catch (\Illuminate\Validation\ValidationException $e) {
                foreach ($e->errors() as $key => $messages) {
                    foreach ($messages as $message) {
                        $validator->errors()->add($key, $message);
                    }
                }
            }
        });
    }
}
