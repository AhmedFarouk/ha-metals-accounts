<?php
declare(strict_types=1);
// Isolated orchestration test: substitutes the persistence/transport boundaries, not the service.
namespace App\Core {
 final class DB {
  public static array $data=['gold21'=>'100','silver999'=>'10','usd_egp'=>'50'];public static array $history=[];public static bool $busy=false;public static bool $locked=false;private static ?array $backup=null;
  public static function rows($sql,$params=[]):array {$rows=[];foreach(self::$data as $key=>$value){if(str_starts_with($key,'price_api_')||str_contains($sql,"'gold21'"))$rows[]=['setting_key'=>$key,'setting_value'=>$value];}return $rows;}
  public static function scalar($sql,$params=[]):int {if(str_contains($sql,'GET_LOCK')){if(self::$busy||self::$locked)return 0;self::$locked=true;return 1;}self::$locked=false;return 1;}
  public static function exec($sql,$params=[]):int {if(str_contains($sql,'INSERT INTO settings'))self::$data[$params[0]]=(string)$params[1];elseif(str_contains($sql,'rate_history'))self::$history[]=$params;else throw new \RuntimeException('Unexpected SQL');return 1;}
  public static function pdo():self {return new self;}
  public function beginTransaction():void {self::$backup=[self::$data,self::$history];}
  public function inTransaction():bool{return self::$backup!==null;}
  public function commit():void {self::$backup=null;}
  public function rollBack():void {[self::$data,self::$history]=self::$backup;self::$backup=null;}
 }
 final class Ledger {public static function rates():array {return array_map('floatval',array_intersect_key(DB::$data,array_flip(['gold21','silver999','usd_egp'])));}}
 final class Util {public static array $logs=[];public static bool $fail=false;public static function log(...$args):void {if(self::$fail)throw new \RuntimeException('audit failure');self::$logs[]=$args;}}
}
namespace App\Services {
 final class PriceFeed {
  public const URL='https://example.com/prices';public const METRICS=['average_buy','average_sell','highest_sell'];public const KEYS=['gold21','silver999','usd_egp'];public static array $quotes=[];public static int $calls=0;public static bool $fail=false;
  public static function host($url):string{return 'example.com';}
  public static function fetch($url):array {self::$calls++;if(self::$fail)throw new \RuntimeException('transport_failed');return self::$quotes;}
  public static function parse($payload,$metric,$now):array{return $payload;}
 }
}
namespace {
 require dirname(__DIR__).'/app/bootstrap.php';
 use App\Services\{PriceFeed,PriceSync};use App\Core\{DB,Util};
 function check(bool $ok,string $reason):void {if(!$ok)throw new \RuntimeException($reason);}
 function due():void {DB::$data['price_api_attempt']='0';}
 $now=time();PriceFeed::$quotes=['gold21'=>null,'silver999'=>null,'usd_egp'=>['value'=>54.25,'timestamp'=>$now,'state'=>'degraded']];
 check(PriceSync::sync()==='partial','partial sync');check(DB::$data['gold21']==='100'&&DB::$data['silver999']==='10'&&DB::$data['usd_egp']==='54.25','retain missing metal prices');check(count(DB::$history)===1,'record changed rates');
 check(PriceSync::sync()==='throttled'&&PriceFeed::$calls===1,'global throttle');due();check(PriceSync::sync()==='partial'&&count(DB::$history)===1,'unchanged no history duplication');
 due();PriceFeed::$quotes['usd_egp']['timestamp']=$now-60;PriceFeed::$quotes['usd_egp']['value']=53;check(PriceSync::sync()==='unavailable'&&DB::$data['usd_egp']==='54.25','older quote rejected');
 due();PriceFeed::$fail=true;check(PriceSync::sync()==='transport_failed'&&DB::$data['usd_egp']==='54.25','transport error preserves data');PriceFeed::$fail=false;
 due();DB::$busy=true;check(PriceSync::sync()==='busy','concurrent lock');DB::$busy=false;
 PriceSync::saveConfig(['api_url'=>PriceFeed::URL,'enabled'=>'0','interval'=>'60','metric'=>'average_sell']);check(PriceSync::sync()==='disabled','disabled service no fetch');
 PriceSync::saveConfig(['api_url'=>PriceFeed::URL,'enabled'=>'1','interval'=>'60','metric'=>'average_sell']);PriceFeed::$quotes['usd_egp']=['value'=>55,'timestamp'=>$now+1,'state'=>'live'];Util::$fail=true;
 try {PriceSync::sync();throw new \RuntimeException('Expected rollback');}catch(\RuntimeException $e){check($e->getMessage()==='audit failure','correct failure');}
 check(DB::$data['usd_egp']==='54.25'&&count(DB::$history)===1&&!DB::$locked,'atomic rollback + unlock');Util::$fail=false;
 $snapshot=PriceSync::snapshot();check($snapshot['items']['gold21']['value']===100.0&&$snapshot['enabled'],'snapshot');
 echo "PASS: price sync partial data, throttle, deduplication, stale quote, transport failure, lock, disabled mode, rollback and snapshot (isolated persistence fixture)\n";
}
