<?php

declare(strict_types=1);

namespace App\Enums;

enum AdminAssignableRole: string
{
    case OperationsAdmin = 'operations_admin';
    case VerificationAdmin = 'verification_admin';
    case SupportAdmin = 'support_admin';
    case FinanceAdmin = 'finance_admin';

    public function label(): string
    {
        return match ($this) {
            self::OperationsAdmin => 'Operations admin',
            self::VerificationAdmin => 'Verification admin',
            self::SupportAdmin => 'Support admin',
            self::FinanceAdmin => 'Finance admin',
        };
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function selectOptions(): array
    {
        return array_values(array_map(
            fn (self $r) => ['value' => $r->value, 'label' => $r->label()],
            self::cases(),
        ));
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
