<?php
declare(strict_types=1);
namespace GigHub\Tests\Http;
use PDO;
use RuntimeException;
final class BrowsePrestart {
 static function absent(string $dir):void {foreach(['browse-startup.json','browse-terminal.json','server-ready.json','server-stopped.json','browse-cleanup-claimed.json','prestart-recovery-claimed.json'] as $name)if(file_exists($dir.'/'.$name))throw new RuntimeException('Startup or recovery evidence exists.');}
 static function write(string $file,array $payload,string $key):void {if(!preg_match('/^[a-f0-9]{64}$/D',$key))throw new RuntimeException();$raw=json_encode($payload,JSON_THROW_ON_ERROR);self::bytes($file,json_encode(['payload_json'=>$raw,'mac'=>hash_hmac('sha256',$raw,$key)],JSON_THROW_ON_ERROR));}
 static function bytes(string $file,string $data):void {
  $h=fopen($file,'x+b');if(!$h)throw new RuntimeException('Evidence collision.');
  try{if(fwrite($h,$data)!==strlen($data)||!fflush($h)||!fsync($h))throw new RuntimeException('Evidence sync failed.');rewind($h);if(stream_get_contents($h)!==$data)throw new RuntimeException('Evidence readback failed.');}finally{fclose($h);}
 }
 static function key(string $dir,string $run):string {
  if($dir!==runtime($run)||realpath($dir)===false||is_link($dir)||is_link($dir.'/stop.key')||!is_file($dir.'/stop.key'))throw new RuntimeException('Unsafe key path.');
  $cmd=['C:/Windows/System32/WindowsPowerShell/v1.0/powershell.exe','-NoProfile','-NonInteractive','-File',__DIR__.'/browse-key-check.ps1','-Run',$run];
  $proc=proc_open($cmd,[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes,null,null,['bypass_shell'=>true]);if(!is_resource($proc))throw new RuntimeException();fclose($pipes[0]);$out=stream_get_contents($pipes[1]);stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);if(proc_close($proc)!==0||trim($out)!=='PASS')throw new RuntimeException('Key permissions unavailable.');
  $key=file_get_contents($dir.'/stop.key');if(!preg_match('/^[a-f0-9]{64}$/D',$key))throw new RuntimeException('Invalid key.');return $key;
 }
 static function snapshot(PDO $p):array {
  $out=[];foreach(array_keys(self::counts($p)) as $t){$rows=$p->query('SELECT * FROM `'.$t.'`')->fetchAll(PDO::FETCH_ASSOC);$raw=[];foreach($rows as $r){ksort($r,SORT_STRING);$raw[]=json_encode($r,JSON_THROW_ON_ERROR);}sort($raw,SORT_STRING);$out[$t]=['count'=>count($raw),'sha256'=>hash('sha256',json_encode($raw,JSON_THROW_ON_ERROR))];}return $out;
 }
 static function exactIds(array $manifest,array $actual):void {
  foreach(['users','skills','jobs'] as $t){$expected=$manifest[$t];$ids=array_map('intval',$actual[$t]);sort($expected,SORT_NUMERIC);sort($ids,SORT_NUMERIC);if($expected!==$ids)throw new RuntimeException('Missing or unexpected fixture IDs.');}
 }
 static function frozen(PDO $p,string $dir,string $run):array {
  $m=BrowseFixtures::assertInventory($p,$dir,$run);$actual=[];foreach(['users','skills','jobs'] as $t)$actual[$t]=$p->query('SELECT id FROM '.$t)->fetchAll(PDO::FETCH_COLUMN);self::exactIds($m,$actual);return self::snapshot($p);
 }
 static function counts(PDO $p):array {$names=$p->query("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA='gighub_schema_test' AND TABLE_TYPE='BASE TABLE' ORDER BY TABLE_NAME")->fetchAll(PDO::FETCH_COLUMN);if(count($names)!==20)throw new RuntimeException();$out=[];foreach($names as $t){if(!preg_match('/^[a-z_]+$/D',$t))throw new RuntimeException();$out[$t]=(int)$p->query('SELECT COUNT(*) FROM `'.$t.'`')->fetchColumn();}return $out;}
 static function validate(array $proof,string $run,string $hash):void {JobFixtures::prefix($run);if(($proof['run']??null)!==$run||($proof['database']??null)!=='gighub_schema_test'||($proof['manifest_sha256']??null)!==$hash||!is_array($proof['counts']??null)||count($proof['counts'])!==20)throw new RuntimeException('Invalid pre-seed evidence.');foreach($proof['counts'] as $t=>$n)if(!is_string($t)||!preg_match('/^[a-z_]+$/D',$t)||$n!==0)throw new RuntimeException('Invalid baseline.');}
 static function recover(PDO $p,string $dir,string $run,array $state):void {
  BrowsePolicy::validateState($state,$run);if($state['auth_requests_enabled']!==false)throw new RuntimeException();
  if(!mkdir($dir.'/prestart.lock'))throw new RuntimeException('Lifecycle busy.');
  try{self::absent($dir);$key=self::key($dir,$run);$proof=BrowseCleanupSafety::unseal(json_decode(file_get_contents($dir.'/prestart-seed.json'),true,32,JSON_THROW_ON_ERROR),$key);self::validate($proof,$run,hash_file('sha256',$dir.'/job-fixtures.json'));
   TestDatabase::identity($p->query('SELECT DATABASE() db,@@port port,@@datadir datadir,VERSION() version,CURRENT_USER() account')->fetch());
   // No runtime PID exists in this state. The observer also rejects all matching Python and PHP workers/listeners.
   BrowseCleanupSafety::quiescent(BrowseCleanupSafety::observe($run,4294967295,[]));
   if(!hash_equals($proof['manifest_sha256'],hash_file('sha256',$dir.'/prestart-manifest.json'))||self::frozen($p,$dir,$run)!==($proof['snapshot']??null))throw new RuntimeException('Changed fixture snapshot.');
   self::write($dir.'/prestart-recovery-claimed.json',['run'=>$run,'manifest_sha256'=>$proof['manifest_sha256']],$key);
   BrowseFixtures::cleanup($p,$dir,$run);if(self::counts($p)!==$proof['counts'])throw new RuntimeException('Counts mismatch.');
   self::write($dir.'/prestart-recovery-result.json',['run'=>$run,'status'=>'PASS','counts_match'=>true],$key);
  }finally{rmdir($dir.'/prestart.lock');}
 }
}
