<?php
declare(strict_types=1);
namespace GigHub\Services;

final class BankingException extends \RuntimeException
{
    public function __construct(string $message, public readonly int $status = 422)
    {
        parent::__construct($message);
    }
}
