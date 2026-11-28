<?php
declare(strict_types=1);
// Pure validation tests: no configuration loading, database, network or filesystem writes.
spl_autoload_register(static function (string $name): void {
    if (str_starts_with($name, 'GigHub\\')) {
        $path = dirname(__DIR__).'/app/'.str_replace('\\','/',substr($name,7)).'.php';
        if (is_file($path)) require $path;
    }
});
use GigHub\Services\BankingException;
use GigHub\Services\BankingValidator;
use GigHub\Services\DemoBankCatalogue;
use GigHub\Services\SimulatedBankProvider;
use GigHub\Services\WalletBankingService;

$validator = new BankingValidator(new DemoBankCatalogue(require dirname(__DIR__).'/config/demo-banks.php'));
$base = ['kind'=>'top_up','amount'=>'1000.00','bank_code'=>'maybank','account_reference'=>'DEMO-ABCDEFGH','request_key'=>str_repeat('a',64)];
$passed = 0;
$check = static function (bool $ok) use (&$passed): void { if (!$ok) throw new RuntimeException('Assertion failed.'); ++$passed; };
$reject = static function (array $input) use ($validator,$check): void {
    try { $validator->intent($input); } catch (BankingException) { $check(true); return; }
    $check(false);
};
$intent = $validator->intent($base);
$check($intent['amount'] === '1000.00');
$check($intent['account_mask'] === 'DEMO-****-EFGH');
$check(!in_array('DEMO-ABCDEFGH',$intent,true));
$check($validator->intent(array_replace($base,['amount'=>'1000']))['request_fingerprint'] === $intent['request_fingerprint']);
$check($validator->intent(array_replace($base,['account_reference'=>' demo-abcdefgh ']))['request_fingerprint'] === $intent['request_fingerprint']);
$check($validator->intent(array_replace($base,['amount'=>'1001']))['request_fingerprint'] !== $intent['request_fingerprint']);
foreach (['0','-1','0.01','10000.01','1e3','NaN','1.001',' 100','01'] as $amount) $reject(array_replace($base,['amount'=>$amount]));
$check($validator->intent(array_replace($base,['kind'=>'withdrawal','amount'=>'0.01']))['amount'] === '0.01');
$check($validator->intent(array_replace($base,['kind'=>'withdrawal','amount'=>'99999999.99']))['amount'] === '99999999.99');
$reject(array_replace($base,['kind'=>'withdrawal','amount'=>'100000000']));
$reject(array_replace($base,['bank_code'=>'unlisted']));
$reject(array_replace($base,['account_reference'=>'1234567890']));
$reject(array_replace($base,['account_reference'=>'DEMO-<script>']));
$reject(array_replace($base,['request_key'=>'untrusted']));
$reject(array_replace($base,['amount'=>100]));
$reject(array_replace($base,['password'=>'not-collected']));
$check(BankingValidator::format('-1234567.89') === '-1,234,567.89');
$check(BankingValidator::format('0.01') === '0.01');
$check(strlen(WalletBankingService::requestKey()) === 64);
$provider = new SimulatedBankProvider();
$check($provider->outcome('confirm') === 'succeeded');
$check($provider->outcome('decline') === 'failed');
$check($provider->outcome('cancel') === 'cancelled');
try { $provider->outcome('succeeded'); $check(false); } catch (BankingException) { $check(true); }
echo "Banking pure tests: {$passed} passed.\n";
