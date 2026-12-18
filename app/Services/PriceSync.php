<?php
declare(strict_types=1);
namespace App\Services;
use App\Core\{DB,Ledger,Util};

final class PriceSync {
 private const DEFAULTS=['enabled'=>'1','url'=>PriceFeed::URL,'metric'=>'average_sell','interval'=>'60','attempt'=>'0','status'=>'pending','success'=>'0'];
 public static function config():array {
  $config=self::DEFAULTS;
  foreach(DB::rows("SELECT setting_key,setting_value FROM settings WHERE setting_key LIKE 'price_api_%'") as $row){$key=substr($row['setting_key'],10);$config[$key]=$row['setting_value'];}
  return $config;
 }
 private static function put(string $key,string $value):void {DB::exec('INSERT INTO settings(setting_key,setting_value) VALUES(?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)',[$key,$value]);}
 public static function lock(int $wait=0):bool {return (int)DB::scalar('SELECT GET_LOCK(CONCAT(LEFT(SHA2(DATABASE(),256),40),\':price-sync\'),?)',[$wait])===1;}
 public static function unlock():void {DB::scalar("SELECT RELEASE_LOCK(CONCAT(LEFT(SHA2(DATABASE(),256),40),':price-sync'))");}
 public static function saveConfig(array $input):void {
  $url=trim((string)($input['api_url']??''));PriceFeed::host($url);
  $metric=(string)($input['metric']??'');$interval=(string)($input['interval']??'');
  if(!in_array($metric,PriceFeed::METRICS,true)||!in_array($interval,['60','120','300','600','900'],true))throw new \InvalidArgumentException('اختيار المؤشر أو مدة التحديث غير صحيح.');
  if(!self::lock(10))throw new \InvalidArgumentException('هناك تحديث أسعار جارٍ، حاول مرة أخرى.');
  try {DB::pdo()->beginTransaction();$old=self::config();$new=['enabled'=>($input['enabled']??'')==='1'?'1':'0','url'=>$url,'metric'=>$metric,'interval'=>$interval];
   foreach($new as $k=>$v)self::put('price_api_'.$k,$v);
   self::put('price_api_attempt','0');self::put('price_api_status','pending');
   if($old['url']!==$url||$old['metric']!==$metric){foreach(PriceFeed::KEYS as $key){self::put('price_api_'.$key.'_ts','0');self::put('price_api_'.$key.'_state','retained');}}
   Util::log('price_api_config','settings',null,['enabled'=>$old['enabled'],'metric'=>$old['metric']],['enabled'=>$new['enabled'],'metric'=>$metric,'interval'=>$interval,'host'=>PriceFeed::host($url)]);DB::pdo()->commit();
  }catch(\Throwable $e){if(DB::pdo()->inTransaction())DB::pdo()->rollBack();throw $e;}finally{self::unlock();}
 }
 /** Caller holds price lock and transaction. Manual prices retain provenance. */
 public static function manualMetadata():void {foreach(PriceFeed::KEYS as $key){self::put('price_api_'.$key.'_ts',(string)time());self::put('price_api_'.$key.'_state','manual');} }
 public static function sync(bool $force=false):string {
  $c=self::config();if($c['enabled']!=='1')return 'disabled';
  // Force remains globally throttled to 15 seconds; background requests obey the configured interval.
  $delay=$force?15:max(60,(int)$c['interval']);
  if(time()-(int)$c['attempt']<$delay)return 'throttled';
  if(!self::lock())return 'busy';
  try {
   $c=self::config();if($c['enabled']!=='1')return 'disabled';if(time()-(int)$c['attempt']<($force?15:max(60,(int)$c['interval'])))return 'throttled';
   self::put('price_api_attempt',(string)time());
   try {$quotes=PriceFeed::parse(PriceFeed::fetch($c['url']),$c['metric'],time());}
   catch(\Throwable $e){$known=['curl_missing','dns_failed','unsafe_address','transport_failed','http_failed','invalid_payload'];$status=in_array($e->getMessage(),$known,true)?$e->getMessage():'invalid_payload';self::put('price_api_status',$status);error_log('[ELBIADY ACC] price sync: '.$status);return $status;}
   DB::pdo()->beginTransaction();$old=Ledger::rates();$next=$old;$valid=0;
   foreach($quotes as $key=>$quote){
    if($quote===null||(($c[$key.'_state']??'')!=='manual'&&$quote['timestamp']<(int)($c[$key.'_ts']??0))){if(in_array($c[$key.'_state']??'',['live','degraded','stale'],true))self::put('price_api_'.$key.'_state','retained');continue;}
    $valid++;$next[$key]=$quote['value'];self::put($key,(string)$quote['value']);self::put('price_api_'.$key.'_ts',(string)$quote['timestamp']);self::put('price_api_'.$key.'_state',$quote['state']);
   }
   $status=$valid===3?'ok':($valid>0?'partial':'unavailable');self::put('price_api_status',$status);if($valid>0)self::put('price_api_success',(string)time());
   if($next!=$old){DB::exec('INSERT INTO rate_history(gold21,silver999,usd_egp,changed_by) VALUES(?,?,?,NULL)',[$next['gold21'],$next['silver999'],$next['usd_egp']]);Util::log('rate_api_update','settings',null,$old,$next);}
   DB::pdo()->commit();return $status;
  }catch(\Throwable $e){if(DB::pdo()->inTransaction())DB::pdo()->rollBack();throw $e;}finally{self::unlock();}
 }
 public static function snapshot():array {
  $c=self::DEFAULTS;$rates=array_fill_keys(PriceFeed::KEYS,0.0);$items=[];
  foreach(DB::rows("SELECT setting_key,setting_value FROM settings WHERE setting_key LIKE 'price_api_%' OR setting_key IN ('gold21','silver999','usd_egp')") as $row){$key=$row['setting_key'];if(array_key_exists($key,$rates))$rates[$key]=(float)$row['setting_value'];else $c[substr($key,10)]=$row['setting_value'];}
  foreach($rates as $key=>$value){$state=$c[$key.'_state']??'saved';$ts=(int)($c[$key.'_ts']??0);if($ts>0&&in_array($state,['live','degraded'],true)&&time()-$ts>max(300,2*(int)$c['interval']))$state='stale';if(!in_array($c['status'],['ok','partial','pending'],true)&&in_array($state,['live','degraded','stale'],true))$state='retained';$items[$key]=['value'=>$value>0?$value:null,'state'=>$state,'updated'=>$ts>0?date('Y-m-d H:i:s',$ts):null];}
  return ['enabled'=>$c['enabled']==='1','interval'=>max(60,(int)$c['interval']),'status'=>$c['status'],'attempt'=>(int)$c['attempt']>0?date('Y-m-d H:i:s',(int)$c['attempt']):null,'items'=>$items];
 }
}
