<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use App\Enums\AccountDeletionCancellationReason;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class CancelAuthenticatedAccountDeletionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'cancellation_reason' => [
                'required',
                'string',
                Rule::enum(AccountDeletionCancellationReason::class)
                    ->only([
                        AccountDeletionCancellationReason::ChangedMind,
                        AccountDeletionCancellationReason::StillNeedAccount,
                        AccountDeletionCancellationReason::SubmittedByMistake,
                        AccountDeletionCancellationReason::Other,
                    ]),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'cancellation_reason.required' => 'Select a reason for cancelling your deletion request.',
            'cancellation_reason.enum' => 'Select a valid cancellation reason.',
        ];
    }
}
