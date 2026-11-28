<?php
declare(strict_types=1);
namespace GigHub\Services;
use GigHub\Repositories\BankingTransactionRepository;
use GigHub\Repositories\WalletRepository;
use PDO;
use Throwable;

final class WalletBankingService
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly BankingTransactionRepository $transactions,
        private readonly WalletRepository $wallets,
        private readonly BankingValidator $validator,
        private readonly SimulatedBankProvider $provider,
        private readonly array $settings = []
    ) {}

    public static function requestKey(): string { return bin2hex(random_bytes(32)); }

    public function start(int $owner, array $input): array
    {
        $intent = $this->validator->intent($input, true);
        return $this->atomic(function () use ($owner,$intent): array {
            $user = $this->authorize($owner, true);
            if ($intent['kind'] === 'top_up' && $user['role'] !== 'client') throw new BankingException('Top-up is available only to Clients.', 403);
            $existing = $this->transactions->byRequest($owner,$intent['kind'],$intent['request_key']);
            if ($existing) {
                if (!hash_equals($existing['request_fingerprint'],$intent['request_fingerprint'])) throw new BankingException('Request key was already used for different details.', 409);
                return $existing;
            }
            // Normal disable blocks new intents only; emergency suspension blocks new money movement.
            if (($this->settings['enabled'] ?? false) !== true || ($this->settings['suspended'] ?? true) !== false) {
                throw new BankingException('Simulated banking is unavailable.', 503);
            }
            $intent['bank_name_snapshot'] = $this->validator->bankName($intent['bank_code']);
            $limit = $this->settings['intents_per_minute'] ?? 5;
            if (!is_int($limit) || $limit < 1 || $limit > 100 || $this->transactions->recentCount($owner) >= $limit) throw new BankingException('Please wait before starting another banking transaction.', 429);
            if ($intent['kind'] === 'withdrawal') {
                // No wallet initialization or reservation at Review. User lock serializes its spenders;
                // final confirmation still acquires/rechecks the actual wallet row under lock.
                $balance = (string)($this->wallets->getWallet($owner)['balance'] ?? '0.00');
                if (PaymentMoney::sen($intent['amount']) > PaymentMoney::sen($balance)) {
                    throw new BankingException('Insufficient available balance. You can withdraw up to RM'.BankingValidator::format($balance).'.',422);
                }
            }
            $reference = $this->transactions->create($owner,$intent);
            return $this->required($owner,$reference,true);
        });
    }

    public function find(int $owner, string $reference): array
    {
        $this->authorize($owner, false);
        return $this->required($owner,$reference,false);
    }

    public function cancel(int $owner, string $reference): array { return $this->confirm($owner,$reference,'cancel'); }

    public function balance(int $owner): string
    {
        $this->authorize($owner,false);
        return (string)($this->wallets->getWallet($owner)['balance'] ?? '0.00');
    }

    public function banks(): array { return $this->validator->banks(); }

    public function ledgerReferences(int $owner, array $ids): array
    {
        $this->authorize($owner,false);
        return $this->transactions->ledgerReferences($owner,$ids);
    }

    public function history(int $owner, int $page = 1): array
    {
        $this->authorize($owner,false);
        if ($page < 1 || $page > 100000) throw new BankingException('Invalid history page.');
        $rows = $this->transactions->history($owner,$page);
        return ['attempts'=>array_slice($rows,0,20),'has_next'=>count($rows)>20,'page'=>$page];
    }

    public function receipt(int $owner, string $reference): array
    {
        $row = $this->find($owner,$reference);
        if ($row['status'] !== 'succeeded') throw new BankingException('Receipts are available only for successful transactions.',409);
        if (!$this->transactions->matchingLedger($row)) throw new BankingException('Receipt integrity could not be verified.',503);
        return $row;
    }

    public function confirm(int $owner, string $reference, string $action = 'confirm'): array
    {
        // Trusted Top Up fixture API; Withdrawal money movement always requires a password.
        return $this->confirmTransaction($owner,$reference,$action,null);
    }

    public function confirmWithPassword(int $owner, string $reference, mixed $password): array
    {
        if (!is_string($password) || $password === '' || strlen($password)>4096) throw new BankingException('Enter your GigHub login password.',422);
        return $this->confirmTransaction($owner,$reference,'confirm',$password);
    }

    private function confirmTransaction(int $owner, string $reference, string $action, ?string $password): array
    {
        $outcome = $this->provider->outcome($action);
        return $this->atomic(function () use ($owner,$reference,$outcome,$password): array {
            $user = $this->authorize($owner, true);
            $intent = $this->required($owner,$reference,true);
            if ($intent['kind'] === 'top_up' && $user['role'] !== 'client') throw new BankingException('Top-up is available only to Clients.', 403);
            if ($intent['status'] !== 'pending') return $intent;
            $id = (int)$intent['id'];
            if ($this->transactions->expired($id)) {
                $this->transactions->finish($id,'expired',null);
            } elseif ($outcome === 'cancelled') {
                $this->transactions->finish($id,'cancelled',null);
            } else {
                // Suspension preserves cancel/status/history but rejects confirm/decline until lifted.
                if (($this->settings['suspended'] ?? true) !== false) throw new BankingException('Simulated banking is suspended. You may cancel this transaction.', 503);
                if ($outcome === 'failed') {
                    $this->transactions->finish($id,'failed','SIMULATED_DECLINE');
                } else {
                    $amountSen = PaymentMoney::sen($intent['amount']);
                    if ($amountSen < ($intent['kind'] === 'top_up' ? 1000 : 1)
                        || ($intent['kind'] === 'top_up' && $amountSen > 1000000)) {
                        throw new BankingException('The saved transaction amount is outside the permitted limits.',422);
                    }
                    if ($password !== null || $intent['kind'] === 'withdrawal') {
                        if ($password === null) throw new BankingException('Enter your GigHub login password.',422);
                        $directory = $this->settings['password_throttle_directory'] ?? '';
                        (new BankingPasswordThrottle(is_string($directory) ? $directory : ''))->consume($owner);
                        if (!password_verify($password,$this->transactions->passwordHash($owner))) {
                            throw new BankingException('Your GigHub login password was incorrect. Please try again.',422);
                        }
                    }
                    $this->wallets->ensureWallet($owner);
                    if (!$this->wallets->getWallet($owner,true)) throw new \RuntimeException('Wallet initialization failed.');
                    $topUp = $intent['kind'] === 'top_up';
                    if (!$this->transactions->moveBalance($owner,$intent['amount'],$topUp)) {
                        $this->transactions->finish($id,'failed',$topUp ? 'BALANCE_LIMIT' : 'INSUFFICIENT_BALANCE');
                    } else {
                        $this->transactions->ledger($intent);
                        $this->transactions->finish($id,'succeeded',null);
                    }
                }
            }
            return $this->required($owner,$reference,true);
        });
    }

    private function authorize(int $owner, bool $lock): array
    {
        $user = $owner > 0 ? $this->transactions->eligible($owner,$lock) : false;
        if (!$user) throw new BankingException('This account cannot access simulated banking.',403);
        return $user;
    }

    private function required(int $owner, string $reference, bool $lock): array
    {
        if (!preg_match('/\AGH-DEMO-[0-9a-f]{32}\z/D',$reference)) throw new BankingException('Transaction not found.',404);
        $row = $this->transactions->find($owner,$reference,$lock);
        if (!$row) throw new BankingException('Transaction not found.',404);
        return $row;
    }

    private function atomic(callable $operation): array
    {
        // Own the complete unit. Avoid committing an outer financial transaction or ambiguous savepoint retries.
        if ($this->pdo->inTransaction()) throw new BankingException('Banking requires an independent transaction.',409);
        try {
            $this->pdo->beginTransaction();
            $result = $operation();
            $this->pdo->commit();
            return $result;
        } catch (Throwable $error) {
            try {
                if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            } catch (Throwable) {
                // A lost connection can also prevent rollback; never expose the driver exception.
                throw new BankingException('Banking status could not be confirmed. Check the transaction before retrying.',503);
            }
            if ($error instanceof BankingException) throw $error;
            // No driver text, request secrets, automatic retry or replacement request key.
            throw new BankingException('Banking status could not be confirmed. Check the transaction before retrying.',503);
        }
    }
}
