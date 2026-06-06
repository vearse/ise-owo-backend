<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\AccountDeletionReason;
use App\Models\AccountDeletionRequest;
use App\Enums\AccountDeletionRequestStatus;
use App\Support\NigerianPhoneNormalizer;
use App\Support\PhoneValidation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

final class StoreAccountDeletionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $phone = trim((string) $this->input('phone', ''));
        if ($phone !== '') {
            $this->merge([
                'phone' => NigerianPhoneNormalizer::normalize($phone),
            ]);
        }

        $email = trim((string) $this->input('email', ''));
        $this->merge([
            'email' => $email !== '' ? strtolower($email) : null,
        ]);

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
        if ($this->filled('company')) {
            return [];
        }

        return [
            'phone' => ['required', 'string', 'max:32', PhoneValidation::mobileInternational()],
            'email' => ['nullable', 'string', 'email:rfc', 'max:255'],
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
            'phone.required' => 'Enter the phone number registered on your Ise Owo account.',
            'phone' => 'Enter a valid mobile phone number (e.g. 08012345678 or +2348012345678).',
            'email.email' => 'Enter a valid email address or leave this field blank.',
            'reason.required' => 'Select a reason for deleting your account.',
            'reason.enum' => 'Select a valid reason for deletion.',
            'comments.max' => 'Additional comments must not exceed 500 characters.',
            'confirm.accepted' => 'You must confirm that you understand this action is permanent.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        if ($this->filled('company')) {
            return;
        }

        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $phone = (string) $this->input('phone');
            $hasPending = AccountDeletionRequest::query()
                ->where('phone', $phone)
                ->where('status', AccountDeletionRequestStatus::Pending)
                ->exists();

            if ($hasPending) {
                $validator->errors()->add(
                    'phone',
                    'A deletion request for this phone number is already pending. Our team will process it within 30 days.',
                );
            }
        });
    }
}
