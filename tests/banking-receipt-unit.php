<?php
declare(strict_types=1);
// No database or private configuration: fixed synthetic receipt contract only.
spl_autoload_register(static function (string $name): void {
    if (str_starts_with($name,'GigHub\\')) {
        $file = dirname(__DIR__).'/app/'.str_replace('\\','/',substr($name,7)).'.php';
        if (is_file($file)) require $file;
    }
});
$renderer = new \GigHub\Services\BankingReceiptRenderer();
$transaction = ['status'=>'succeeded','receipt_version'=>1,'kind'=>'top_up','public_reference'=>'GH-DEMO-'.str_repeat('a',32),
    'amount'=>'1234.56','completed_at'=>'2026-11-20 01:02:03','bank_name_snapshot'=>'<script>unsafe</script>',
    'account_mask'=>'DEMO-****-AB12','account_reference'=>'DEMO-PRIVATE123','balance'=>'9000.00','password'=>'never-render'];
$count = 0;
$check = static function (bool $valid) use (&$count): void { if (!$valid) throw new RuntimeException('Receipt assertion failed.'); ++$count; };
$response = $renderer->render($transaction);
$check($response['status']===200);
$check($response['type']==='application/pdf');
$check(str_starts_with($response['content_disposition'],'attachment;'));
$check(str_ends_with($response['content_disposition'],'.pdf"'));
$check(str_starts_with($response['body'],'%PDF-1.4'));
$check(str_ends_with($response['body'],"%%EOF\n"));
$check(str_contains($response['body'],'1,234.56'));
$check(str_contains($response['body'],'09:02:03 MYT'));
$check(str_contains($response['body'],'SIMULATED - NOT A REAL BANK TRANSACTION'));
foreach (['DEMO-PRIVATE123','9000.00','never-render','localhost','http:','https:'] as $forbidden) $check(!str_contains($response['body'],$forbidden));
foreach (['/JavaScript','/OpenAction','/EmbeddedFile','/URI'] as $forbidden) $check(!str_contains($response['body'],$forbidden));
$print = $renderer->render($transaction,false);
$check($print['type']==='text/html; charset=UTF-8');
$check(str_contains($print['body'],'&lt;script&gt;'));
preg_match('/<style>(.*?)<\/style>/s',$print['body'],$matches);
$check($print['receipt_style_hash']===base64_encode(hash('sha256',$matches[1],true)));
$check(str_starts_with($print['content_disposition'],'inline;'));
preg_match('/startxref\n(\d+)\n%%EOF/',$response['body'],$matches);
$check(substr($response['body'],(int)$matches[1],4)==='xref');
$escaped = $renderer->render(array_replace($transaction,['bank_name_snapshot'=>'Demo (Bank) \\ Test']));
$check(str_contains($escaped['body'],'Demo \\(Bank\\) \\\\ Test'));
foreach ([['status'=>'pending'],['receipt_version'=>2],['public_reference'=>'bad"header']] as $invalid) {
    try { $renderer->render(array_replace($transaction,$invalid)); $check(false); }
    catch (\GigHub\Services\BankingException) { $check(true); }
}
if (isset($argv[1]) && str_starts_with($argv[1],'--pdf-output=')) {
    $fixture = array_replace($transaction,['bank_name_snapshot'=>'Maybank']);
    file_put_contents(substr($argv[1],strlen('--pdf-output=')),$renderer->render($fixture)['body']);
}
echo "Banking receipt pure tests: {$count} passed.\n";
