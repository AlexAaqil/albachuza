<?php

namespace Modules\Expense\Enums;

enum PaymentMethodEnum: string
{
    case MPESA         = 'mpesa';
    case CASH          = 'cash';
    case BANK_TRANSFER = 'bank_transfer';
    case PAYPAL        = 'paypal';
    case CARD          = 'card';
    case CHEQUE        = 'cheque';
    case OTHER         = 'other';

    public function label(): string
    {
        return match ($this) {
            self::MPESA         => 'M-Pesa',
            self::CASH          => 'Cash',
            self::BANK_TRANSFER => 'Bank Transfer',
            self::PAYPAL        => 'PayPal',
            self::CARD          => 'Card',
            self::CHEQUE        => 'Cheque',
            self::OTHER         => 'Other',
        };
    }

    /** @return string[] */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /** @return array<int, array{value: string, label: string}> */
    public static function options(): array
    {
        return array_map(
            fn (self $c) => ['value' => $c->value, 'label' => $c->label()],
            self::cases()
        );
    }

    public static function labelFor(?string $value): string
    {
        if ($value === null) {
            return '—';
        }
        return self::tryFrom($value)?->label() ?? $value;
    }
}