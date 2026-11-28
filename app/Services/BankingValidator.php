<?php
declare(strict_types=1);
namespace GigHub\Services;

final class BankingValidator
{
    public function __construct(private readonly DemoBankCatalogue $banks) {}

    public function intent(array $input, bool $deferCatalogueLookup = false): array
    {
        if (count($input) !== 5 || array_diff(array_keys($input), ['kind','amount','bank_code','account_reference','request_key'])) {
            throw new BankingException('Invalid banking request.');
        }
        foreach (['kind','amount','bank_code','account_reference','request_key'] as $field) {
            if (!is_string($input[$field] ?? null) || strlen($input[$field]) > 128) throw new BankingException('Invalid banking request.');
        }
        $kind = $input['kind'];
        if (!in_array($kind, ['top_up','withdrawal'], true)) throw new BankingException('Invalid transaction type.');
        try { $sen = PaymentMoney::sen($input['amount']); }
        catch (\InvalidArgumentException) { throw new BankingException('Enter a valid MYR amount.'); }
        if ($sen < ($kind === 'top_up' ? 1000 : 1) || ($kind === 'top_up' && $sen > 1000000)) {
            throw new BankingException($kind === 'top_up' ? 'Enter a top-up amount from RM10.00 to RM10,000.00.' : 'Enter a withdrawal of at least RM0.01, up to your available wallet balance.');
        }
        $alias = strtoupper(trim($input['account_reference']));
        if (!preg_match('/\ADEMO-[A-Z0-9]{8,12}\z/D', $alias)) {
            throw new BankingException('Use a synthetic DEMO- reference with 8–12 letters or digits.');
        }
        if (!preg_match('/\A[0-9a-f]{64}\z/D', $input['request_key'])) throw new BankingException('Invalid request key.');
        if (!preg_match('/\A[a-z_]{1,32}\z/D', $input['bank_code'])) throw new BankingException('Invalid demo bank.');
        $name = $deferCatalogueLookup ? '' : $this->bankName($input['bank_code']);
        $digest = hash('sha256', $alias);
        $amount = PaymentMoney::decimal($sen);
        return [
            'kind' => $kind, 'amount' => $amount, 'bank_code' => $input['bank_code'],
            'bank_name_snapshot' => $name, 'account_mask' => 'DEMO-****-'.substr($alias, -4),
            'account_fingerprint' => $digest, 'request_key' => $input['request_key'],
            'request_fingerprint' => hash('sha256', json_encode([$kind,$amount,$input['bank_code'],$digest], JSON_THROW_ON_ERROR)),
        ];
    }

    public function bankName(string $code): string { return $this->banks->name($code); }

    public function banks(): array { return $this->banks->choices(); }

    public static function format(string $decimal): string
    {
        $negative = str_starts_with($decimal, '-');
        $sen = PaymentMoney::sen($negative ? substr($decimal, 1) : $decimal);
        $canonical = PaymentMoney::decimal($sen);
        [$whole,$fraction] = explode('.', $canonical);
        return ($negative && $sen > 0 ? '-' : '').preg_replace('/\B(?=(\d{3})+(?!\d))/', ',', $whole).'.'.$fraction;
    }
}
