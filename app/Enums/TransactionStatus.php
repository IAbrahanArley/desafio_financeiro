<?php

namespace App\Enums;

enum TransactionStatus: string
{
    case PROCESSING = 'processing';
    case APPROVED = 'approved';
    case DENIED = 'denied';

    public function label(): string
    {
        return match($this) {
            self::PROCESSING => 'Em Processamento',
            self::APPROVED => 'Aprovada',
            self::DENIED => 'Negada',
        };
    }

    public function color(): string
    {
        return match($this) {
            self::PROCESSING => 'warning',
            self::APPROVED => 'success',
            self::DENIED => 'danger',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }
        return $options;
    }
}
