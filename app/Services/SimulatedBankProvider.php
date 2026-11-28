<?php
declare(strict_types=1);
namespace GigHub\Services;

// Local deterministic simulator. Never calls a bank or accepts bank credentials.
final class SimulatedBankProvider
{
    public function outcome(string $action): string
    {
        return match ($action) {
            'confirm' => 'succeeded',
            'decline' => 'failed',
            'cancel' => 'cancelled',
            default => throw new BankingException('Invalid simulator action.'),
        };
    }
}
