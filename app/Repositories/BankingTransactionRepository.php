<?php
declare(strict_types=1);
namespace GigHub\Repositories;
use PDO;

final class BankingTransactionRepository
{
    public function __construct(private readonly PDO $pdo) {}

    public function eligible(int $owner, bool $lock = false): array|false
    {
        $q = $this->pdo->prepare('SELECT id,role,status,email_verified_at FROM users WHERE id=?'.($lock ? ' FOR UPDATE' : ''));
        $q->execute([$owner]);
        $user = $q->fetch(PDO::FETCH_ASSOC);
        if (!$user || !in_array($user['role'], ['client','freelancer'], true)
            || $user['status'] !== 'active' || $user['email_verified_at'] === null) return false;
        // Fixed identifiers from an allowlist; separate SELECT establishes explicit lock order.
        $table = $user['role'] === 'client' ? 'client_profiles' : 'freelancer_profiles';
        $q = $this->pdo->prepare("SELECT user_id FROM $table WHERE user_id=?".($lock ? ' FOR UPDATE' : ''));
        $q->execute([$owner]);
        return $q->fetchColumn() === false ? false : $user;
    }

    public function byRequest(int $owner, string $kind, string $key): array|false
    {
        $q = $this->pdo->prepare('SELECT * FROM banking_transactions WHERE user_id=? AND kind=? AND request_key=? FOR UPDATE');
        $q->execute([$owner,$kind,$key]);
        return $q->fetch(PDO::FETCH_ASSOC);
    }

    public function passwordHash(int $owner): string
    {
        // Caller already holds the user row lock acquired by eligible(...,true).
        $q = $this->pdo->prepare('SELECT password_hash FROM users WHERE id=?');
        $q->execute([$owner]);
        $hash = $q->fetchColumn();
        return is_string($hash) ? $hash : '';
    }

    public function find(int $owner, string $reference, bool $lock = false): array|false
    {
        $q = $this->pdo->prepare('SELECT * FROM banking_transactions WHERE user_id=? AND public_reference=?'.($lock ? ' FOR UPDATE' : ''));
        $q->execute([$owner,$reference]);
        return $q->fetch(PDO::FETCH_ASSOC);
    }

    public function recentCount(int $owner): int
    {
        $q = $this->pdo->prepare('SELECT COUNT(*) FROM banking_transactions WHERE user_id=? AND created_at > UTC_TIMESTAMP() - INTERVAL 1 MINUTE');
        $q->execute([$owner]);
        return (int)$q->fetchColumn();
    }

    public function create(int $owner, array $intent): string
    {
        $reference = 'GH-DEMO-'.bin2hex(random_bytes(16));
        $q = $this->pdo->prepare("INSERT INTO banking_transactions (user_id,public_reference,kind,request_key,request_fingerprint,amount,currency,bank_code,bank_name_snapshot,account_mask,account_fingerprint,status,created_at,expires_at,receipt_version) VALUES (?,?,?,?,?,?,'MYR',?,?,?,?,'pending',UTC_TIMESTAMP(),UTC_TIMESTAMP()+INTERVAL 10 MINUTE,1)");
        $q->execute([$owner,$reference,$intent['kind'],$intent['request_key'],$intent['request_fingerprint'],$intent['amount'],$intent['bank_code'],$intent['bank_name_snapshot'],$intent['account_mask'],$intent['account_fingerprint']]);
        return $reference;
    }

    public function expired(int $id): bool
    {
        $q = $this->pdo->prepare('SELECT expires_at <= UTC_TIMESTAMP() FROM banking_transactions WHERE id=?');
        $q->execute([$id]);
        return (bool)$q->fetchColumn();
    }

    public function finish(int $id, string $status, ?string $failure): void
    {
        $q = $this->pdo->prepare("UPDATE banking_transactions SET status=?,failure_code=?,completed_at=UTC_TIMESTAMP() WHERE id=? AND status='pending'");
        $q->execute([$status,$failure,$id]);
        if ($q->rowCount() !== 1) throw new \RuntimeException('Banking state conflict.');
    }

    public function ledger(array $intent): void
    {
        $topUp = $intent['kind'] === 'top_up';
        $q = $this->pdo->prepare("INSERT INTO wallet_entries (wallet_user_id,escrow_id,entry_type,amount_delta,source,actor_id,operation_key,bank_transaction_id) VALUES (?,NULL,?,?,'simulated_banking',?,?,?)");
        $q->execute([(int)$intent['user_id'],$topUp ? 'bank_top_up' : 'bank_withdrawal',($topUp ? '' : '-').$intent['amount'],(int)$intent['user_id'],'bank:'.$intent['public_reference'],(int)$intent['id']]);
    }

    public function moveBalance(int $owner, string $amount, bool $topUp): bool
    {
        $sql = $topUp
            ? 'UPDATE wallets SET balance=balance+? WHERE user_id=? AND balance<=99999999.99-?'
            : 'UPDATE wallets SET balance=balance-? WHERE user_id=? AND balance>=?';
        $q = $this->pdo->prepare($sql);
        $q->execute([$amount,$owner,$amount]);
        return $q->rowCount() === 1;
    }

    public function history(int $owner, int $page): array
    {
        $q = $this->pdo->prepare("SELECT * FROM banking_transactions WHERE user_id=? AND status<>'succeeded' ORDER BY created_at DESC,id DESC LIMIT 21 OFFSET ?");
        $q->bindValue(1,$owner,PDO::PARAM_INT);
        $q->bindValue(2,($page-1)*20,PDO::PARAM_INT);
        $q->execute();
        return $q->fetchAll(PDO::FETCH_ASSOC);
    }

    public function matchingLedger(array $transaction): bool
    {
        $topUp = $transaction['kind'] === 'top_up';
        $q = $this->pdo->prepare("SELECT COUNT(*) FROM wallet_entries WHERE bank_transaction_id=? AND wallet_user_id=? AND actor_id=? AND entry_type=? AND amount_delta=? AND source='simulated_banking' AND BINARY operation_key=BINARY ? AND escrow_id IS NULL AND disbursement_id IS NULL");
        $q->execute([(int)$transaction['id'],(int)$transaction['user_id'],(int)$transaction['user_id'],
            $topUp ? 'bank_top_up' : 'bank_withdrawal',($topUp ? '' : '-').$transaction['amount'],'bank:'.$transaction['public_reference']]);
        return (int)$q->fetchColumn() === 1;
    }

    public function ledgerReferences(int $owner, array $ids): array
    {
        $ids = array_values(array_unique(array_map('intval',array_filter($ids,static fn($id) =>
            (is_int($id) && $id > 0 && $id <= 4294967295)
            || (is_string($id) && preg_match('/\A[1-9][0-9]{0,9}\z/D',$id) && (int)$id <= 4294967295)))));
        if (!$ids) return [];
        if (count($ids)>21) throw new \InvalidArgumentException('Invalid ledger page.');
        $placeholders = implode(',',array_fill(0,count($ids),'?'));
        $q = $this->pdo->prepare("SELECT e.id,b.public_reference FROM wallet_entries e JOIN banking_transactions b ON b.id=e.bank_transaction_id AND b.user_id=e.wallet_user_id WHERE e.wallet_user_id=? AND b.status='succeeded' AND e.id IN ($placeholders)");
        $q->execute(array_merge([$owner],$ids));
        return $q->fetchAll(PDO::FETCH_KEY_PAIR);
    }
}
