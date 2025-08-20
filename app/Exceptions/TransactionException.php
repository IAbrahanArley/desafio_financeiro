<?php

namespace App\Exceptions;

use Exception;

class TransactionException extends Exception
{
    protected $code = 400;
    protected $message = 'Erro na transação';

    public static function notFound(string $id): self
    {
        return new self("Transação com ID {$id} não encontrada", 404);
    }

    public static function unauthorized(): self
    {
        return new self('Sem permissão para realizar esta ação', 403);
    }

    public static function alreadyProcessed(string $status): self
    {
        return new self("Transação já foi {$status}", 400);
    }

    public static function invalidAmount(): self
    {
        return new self('Valor da transação deve ser maior que zero', 400);
    }

    public static function invalidCpf(): self
    {
        return new self('CPF informado é inválido', 400);
    }

    public static function documentUploadFailed(): self
    {
        return new self('Falha no upload do documento', 500);
    }
}
