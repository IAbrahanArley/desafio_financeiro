<?php

namespace App\Enums;

enum TransactionStatus: string
{
    case PROCESSING = 'processing';
    case APPROVED = 'approved';
    case DENIED = 'denied';

    /**
     * Retorna o label em português para o status.
     */
    public function label(): string
    {
        return match($this) {
            self::PROCESSING => 'Em Processamento',
            self::APPROVED => 'Aprovada',
            self::DENIED => 'Negada',
        };
    }

    /**
     * Retorna a cor CSS para o status.
     */
    public function color(): string
    {
        return match($this) {
            self::PROCESSING => 'warning',
            self::APPROVED => 'success',
            self::DENIED => 'danger',
        };
    }

    /**
     * Retorna todos os valores possíveis.
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Retorna todos os casos com labels.
     */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }
        return $options;
    }
}
