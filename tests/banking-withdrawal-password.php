<?php
declare(strict_types=1);
// Only the previously authorized synthetic Banking database. Never load normal local.php.
if (PHP_SAPI !== 'cli' || !in_array('--run-isolated', $argv, true)) exit(2);
$configPath = getenv('GIGHUB_BANKING_TEST_CONFIG');
$evidence = getenv('GIGHUB_WITHDRAWAL_EVIDENCE');
$root = getenv('GIGHUB_BANKING_SOURCE_ROOT') ?: dirname(__DIR__);
if (!$configPath || !$evidence || !is_dir($evidence) || !str_starts_with(strtolower(str_replace('\\','/',realpath($evidence))), 'c:/mariadb_recovery/gighub_clean_test/private/')) throw new RuntimeException('Private test inputs required.');
$c = json_decode(file_get_contents($configPath),true,512,JSON_THROW_ON_ERROR)['database'];
if ($c['host'] !== '127.0.0.1' || $c['port'] !== 3309 || $c['name'] !== 'gighub_bank017_261120015819f21d' || $c['username'] !== 'gh_bank017_261120015819f21d') throw new RuntimeException('Unsafe target.');
$p = new PDO('mysql:host=127.0.0.1;port=3309;dbname='.$c['name'].';charset=utf8mb4',$c['username'],$c['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);
$identity = $p->query('SELECT DATABASE() db,@@port port,@@datadir datadir,CURRENT_USER() account')->fetch();
if ($identity['db'] !== $c['name'] || (int)$identity['port'] !== 3309 || $identity['account'] !== $c['username'].'@127.0.0.1' || strtolower(str_replace('\\','/',$identity['datadir'])) !== 'c:/mariadb_recovery/gighub_clean_test/data/') throw new RuntimeException('Identity mismatch.');
foreach ($p->query('SHOW GRANTS')->fetchAll(PDO::FETCH_COLUMN) as $grant) {
    if (!str_contains($grant,'GRANT USAGE ON *.*') && (!str_contains($grant,'`'.$c['name'].'`') || str_contains($grant,'GRANT OPTION'))) throw new RuntimeException('Unexpected grants.');
}
unset($c);
$p->exec("SET SESSION time_zone='+00:00'");
$p->exec("SET SESSION sql_mode='STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'");
spl_autoload_register(static function(string $class) use ($root): void {
    if (str_starts_with($class,'GigHub\\')) require $root.'/app/'.str_replace('\\','/',substr($class,7)).'.php';
});
use GigHub\Services\BankingException;
use GigHub\Services\WalletBankingService;
function q(string $sql,array $args=[]): PDOStatement { global $p; $q=$p->prepare($sql);$q->execute($args);return $q; }
function service(): WalletBankingService {
    global $p,$root,$evidence;
    return new WalletBankingService($p,new GigHub\Repositories\BankingTransactionRepository($p),new GigHub\Repositories\WalletRepository($p),new GigHub\Services\BankingValidator(new GigHub\Services\DemoBankCatalogue(require $root.'/config/demo-banks.php')),new GigHub\Services\SimulatedBankProvider(),['enabled'=>true,'suspended'=>false,'intents_per_minute'=>100,'password_throttle_directory'=>$evidence.'/throttle']);
}
function input(string $kind='withdrawal',string $amount='1.00'): array {return ['kind'=>$kind,'amount'=>$amount,'bank_code'=>'maybank','account_reference'=>'DEMO-TEST1234','request_key'=>bin2hex(random_bytes(32))];}
function state(): array {
    $out=[];foreach(['banking_transactions','wallets','wallet_entries','escrows','escrow_disbursements'] as $t) $out[$t]=hash('sha256',json_encode(q('SELECT * FROM '.$t.' ORDER BY 1')->fetchAll(),JSON_THROW_ON_ERROR));return $out;
}
$checks=[];
function ck(bool $ok,string $name): void { global $checks; $checks[]=['name'=>$name,'pass'=>$ok];if(!$ok)throw new RuntimeException('FAIL '.$name);echo 'PASS '.$name.PHP_EOL; }
function deny(callable $f,int $status,string $name): void {
    $before=state();try{$f();}catch(BankingException $e){ck($e->status===$status,$name.' status');ck(state()===$before,$name.' zero financial mutation');return;}ck(false,$name.' rejected');
}
if (in_array('--state',$argv,true)) { echo json_encode(state(),JSON_THROW_ON_ERROR); exit; }
if (in_array('--reconcile',$argv,true)) {
    $violations=[];
    foreach([
        'wallet'=>"SELECT COUNT(*) FROM wallets w WHERE balance<0 OR balance<>(SELECT COALESCE(SUM(amount_delta),0) FROM wallet_entries e WHERE e.wallet_user_id=w.user_id)",
        'banking'=>"SELECT COUNT(*) FROM banking_transactions t WHERE (status='succeeded' AND (SELECT COUNT(*) FROM wallet_entries e WHERE e.bank_transaction_id=t.id AND e.wallet_user_id=t.user_id AND e.actor_id=t.user_id AND e.source='simulated_banking' AND BINARY e.operation_key=BINARY CONCAT('bank:',t.public_reference) AND e.entry_type=IF(t.kind='top_up','bank_top_up','bank_withdrawal') AND e.amount_delta=IF(t.kind='top_up',t.amount,-t.amount) AND e.escrow_id IS NULL AND e.disbursement_id IS NULL)<>1) OR (status<>'succeeded' AND EXISTS(SELECT 1 FROM wallet_entries e WHERE e.bank_transaction_id=t.id))",
        'escrow'=>'SELECT COUNT(*) FROM escrows WHERE amount<>released_amount+refunded_amount+remaining_amount OR remaining_amount<0 OR released_amount<0 OR refunded_amount<0',
        'disbursement'=>"SELECT COUNT(*) FROM escrow_disbursements d LEFT JOIN wallet_entries e ON e.disbursement_id=d.id WHERE d.amount<=0 OR e.id IS NULL OR e.wallet_user_id<>d.recipient_user_id OR e.amount_delta<>d.amount OR BINARY e.operation_key<>BINARY d.operation_key"
    ] as $name=>$sql) $violations[$name]=(int)q($sql)->fetchColumn();
    echo json_encode(['identity'=>$identity,'violations'=>$violations],JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR);exit(array_sum($violations)===0?0:1);
}
// Workers consume only the private synthetic credentials/fixture references written by this run.
if (in_array('--worker',$argv,true)) {
    $ix=array_search('--worker',$argv,true);$job=json_decode(file_get_contents($evidence.'/jobs.json'),true,512,JSON_THROW_ON_ERROR)[(int)$argv[$ix+1]];
    try {echo service()->confirmWithPassword($job['owner'],$job['reference'],$job['password'])['status'];}catch(Throwable){echo 'safe-error';exit(1);}exit;
}
if (!is_dir($evidence.'/throttle')) mkdir($evidence.'/throttle');
$accounts=[];
foreach(['client','freelancer','client','client','client','client'] as $role) {
    $password=bin2hex(random_bytes(24));$email='withdrawal-'.bin2hex(random_bytes(10)).'@example.invalid';
    q("INSERT INTO users(email,password_hash,display_name,role,status,email_verified_at) VALUES(?,?,?,?,'active',UTC_TIMESTAMP())",[$email,password_hash($password,PASSWORD_ARGON2ID),'Synthetic withdrawal password',$role]);$id=(int)$p->lastInsertId();
    q('INSERT INTO '.$role.'_profiles(user_id) VALUES(?)',[$id]);
    q('INSERT INTO wallets(user_id,balance) VALUES(?,20.00)',[$id]);
    q("INSERT INTO wallet_entries(wallet_user_id,entry_type,amount_delta,source,actor_id,operation_key) VALUES(?,'demo_credit',20.00,'demo_seed',?,?)",[$id,$id,'withdrawal:fixture:'.$id]);
    $accounts[]=['id'=>$id,'email'=>$email,'password'=>$password,'role'=>$role];
}
file_put_contents($evidence.'/accounts.json',json_encode($accounts,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR));
$s=service();$a=$accounts[0];$t=$s->start($a['id'],input());
try {
    deny(fn()=>$s->confirm($a['id'],$t['public_reference']),422,'passwordless service withdrawal');
    foreach([null,'',[],str_repeat('x',4097)] as $i=>$password) deny(fn()=>$s->confirmWithPassword($a['id'],$t['public_reference'],$password),422,'missing or malformed password '.$i);
    deny(fn()=>$s->confirmWithPassword($a['id'],$t['public_reference'],'incorrect-synthetic-password'),422,'incorrect password');
    deny(fn()=>$s->confirmWithPassword($accounts[1]['id'],$t['public_reference'],$accounts[1]['password']),404,'foreign owner');
    ck($s->find($a['id'],$t['public_reference'])['status']==='pending','rejected confirmation stays pending');
    $r=$s->confirmWithPassword($a['id'],$t['public_reference'],$a['password']);ck($r['status']==='succeeded'&&$s->balance($a['id'])==='19.00','Client correct withdrawal password');
    $before=state();$s->confirmWithPassword($a['id'],$t['public_reference'],$a['password']);ck(state()===$before,'repeated successful confirmation does not repeat movement');
    $free=$accounts[1];$t=$s->start($free['id'],input());ck($s->confirmWithPassword($free['id'],$t['public_reference'],$free['password'])['status']==='succeeded'&&$s->balance($free['id'])==='19.00','Freelancer correct withdrawal password');
    $top=$s->start($a['id'],input('top_up','10.00'));deny(fn()=>$s->confirmWithPassword($a['id'],$top['public_reference'],null),422,'Top Up missing password');ck($s->confirmWithPassword($a['id'],$top['public_reference'],$a['password'])['status']==='succeeded','Top Up password regression');
    $th=$accounts[2];$t=$s->start($th['id'],input());for($i=0;$i<5;$i++) deny(fn()=>$s->confirmWithPassword($th['id'],$t['public_reference'],'wrong'),422,'throttle attempt '.$i);
    deny(fn()=>$s->confirmWithPassword($th['id'],$t['public_reference'],$th['password']),429,'correct password blocked after five attempts');
    $_SESSION=[];deny(fn()=>$s->confirmWithPassword($th['id'],$t['public_reference'],$th['password']),429,'persistent throttle survives session replacement');
    deny(fn()=>$s->start($a['id'],input('withdrawal','999.00')),422,'insufficient balance at Review');
    foreach(['cancel','decline'] as $action){$t=$s->start($free['id'],input());ck($s->confirm($free['id'],$t['public_reference'],$action)['status']===($action==='cancel'?'cancelled':'failed'),$action.' remains password free with no money movement');}
    $race=$accounts[3];$x=input('withdrawal','15.00');$t=$s->start($race['id'],$x);ck($s->start($race['id'],$x)['id']===$t['id'],'duplicate Review retains intent');
    function race(array $jobs): array {
        global $evidence,$root,$configPath;
        file_put_contents($evidence.'/jobs.json',json_encode($jobs,JSON_THROW_ON_ERROR));$workers=[];
        foreach($jobs as $i=>$job){$pipes=[];$h=proc_open([PHP_BINARY,__FILE__,'--run-isolated','--worker',(string)$i],[1=>['pipe','w'],2=>['pipe','w']],$pipes,null,array_replace(getenv(),['GIGHUB_BANKING_SOURCE_ROOT'=>$root,'GIGHUB_BANKING_TEST_CONFIG'=>$configPath,'GIGHUB_WITHDRAWAL_EVIDENCE'=>$evidence]));$workers[]=[$h,$pipes];}
        $results=[];foreach($workers as [$h,$pipes]){$out=stream_get_contents($pipes[1]);$err=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);$exit=proc_close($h);if($exit!==0||$err!=='')throw new RuntimeException('Worker failed safely.');$results[]=$out;}return $results;
    }
    $job=['owner'=>$race['id'],'reference'=>$t['public_reference'],'password'=>$race['password']];ck(race([$job,$job])===['succeeded','succeeded']&&$s->balance($race['id'])==='5.00','concurrent duplicate confirmation debits once');
    $race=$accounts[4];$t1=$s->start($race['id'],input('withdrawal','15.00'));$t2=$s->start($race['id'],input('withdrawal','15.00'));
    $results=race([['owner'=>$race['id'],'reference'=>$t1['public_reference'],'password'=>$race['password']],['owner'=>$race['id'],'reference'=>$t2['public_reference'],'password'=>$race['password']]]);sort($results);ck($results===['failed','succeeded']&&$s->balance($race['id'])==='5.00','concurrent withdrawals preserve insufficient-balance guard');
    ck((int)q('SELECT COUNT(*) FROM wallets w WHERE balance<0 OR balance<>(SELECT COALESCE(SUM(amount_delta),0) FROM wallet_entries e WHERE e.wallet_user_id=w.user_id)')->fetchColumn()===0,'Wallet Ledger reconciliation zero violations');
    ck((int)q("SELECT COUNT(*) FROM banking_transactions t WHERE (status='succeeded' AND (SELECT COUNT(*) FROM wallet_entries e WHERE e.bank_transaction_id=t.id)<>1) OR (status<>'succeeded' AND EXISTS(SELECT 1 FROM wallet_entries e WHERE e.bank_transaction_id=t.id))")->fetchColumn()===0,'Banking Ledger one-to-one reconciliation');
    echo 'TOTAL '.count($checks).' passed'.PHP_EOL;
} finally {file_put_contents($evidence.'/service-results.json',json_encode(['identity'=>$identity,'source_root'=>$root,'checks'=>$checks,'fixture_ids'=>array_column($accounts,'id')],JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR));}
