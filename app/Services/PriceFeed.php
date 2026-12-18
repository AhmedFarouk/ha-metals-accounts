<?php
declare(strict_types=1);
namespace App\Services;

/** HTTPS-only transport with DNS pinning, no redirects/proxies and bounded response. */
final class PriceFeed {
 public const URL='https://haegypt.com/metals/api/v5/export/prices?country=EG&assets=gold,silver&metrics=average_buy,average_sell,highest_sell&gold_purity=21&silver_purity=999&fx=1&lang=ar';
 public const METRICS=['average_buy','average_sell','highest_sell'];
 public const KEYS=['gold21','silver999','usd_egp'];
 public static function host(string $url):string {
  if(strlen($url)>255 || preg_match('/[\x00-\x20\x7f\\\\]/',$url) || !filter_var($url,FILTER_VALIDATE_URL))throw new \InvalidArgumentException('رابط API غير صالح أو أطول من 255 حرفًا.');
  $p=parse_url($url);$h=strtolower($p['host']??'');
  if(($p['scheme']??'')!=='https'||isset($p['user'])||isset($p['pass'])||isset($p['fragment'])||($p['port']??443)!==443||!preg_match('/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z][a-z0-9-]{1,62}$/D',$h))throw new \InvalidArgumentException('استخدم رابط HTTPS على نطاق عام، دون بيانات دخول أو منفذ مخصص.');
  return $h;
 }
 public static function publicIp(string $ip):bool {
  if(filter_var($ip,FILTER_VALIDATE_IP,FILTER_FLAG_IPV4|FILTER_FLAG_NO_PRIV_RANGE|FILTER_FLAG_NO_RES_RANGE)===false)return false;
  if(defined('FILTER_FLAG_GLOBAL_RANGE') && filter_var($ip,FILTER_VALIDATE_IP,constant('FILTER_FLAG_GLOBAL_RANGE'))===false)return false;
  // Also reject shared, benchmarking, documentation and protocol-assignment ranges on PHP 8.1.
  [$a,$b,$c]=array_map('intval',explode('.',$ip));
  return !($a===0||$a>=224||($a===100&&$b>=64&&$b<=127)||($a===192&&$b===0&&in_array($c,[0,2],true))||($a===192&&$b===88&&$c===99)||($a===198&&in_array($b,[18,19],true))||($a===198&&$b===51&&$c===100)||($a===203&&$b===0&&$c===113));
 }
 public static function fetch(string $url):array {
  $host=self::host($url);
  if(!extension_loaded('curl'))throw new \RuntimeException('curl_missing');
  $ips=@gethostbynamel($host);if(!$ips)throw new \RuntimeException('dns_failed');
  foreach($ips as $ip)if(!self::publicIp($ip))throw new \RuntimeException('unsafe_address');
  $body='';$ch=curl_init($url);
  try {
   curl_setopt_array($ch,[CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_MAXREDIRS=>0,CURLOPT_PROXY=>'',CURLOPT_NOPROXY=>'*',CURLOPT_RESOLVE=>[$host.':443:'.$ips[0]],CURLOPT_IPRESOLVE=>CURL_IPRESOLVE_V4,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_CONNECTTIMEOUT=>3,CURLOPT_TIMEOUT=>7,CURLOPT_HTTPHEADER=>['Accept: application/json'],CURLOPT_USERAGENT=>'ELBIADY-ACC/1.5',CURLOPT_WRITEFUNCTION=>static function($ch,string $chunk)use(&$body):int{if(strlen($body)+strlen($chunk)>262144)return 0;$body.=$chunk;return strlen($chunk);}]);
   if(curl_exec($ch)===false)throw new \RuntimeException('transport_failed');
   if((int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE)!==200)throw new \RuntimeException('http_failed');
   if(curl_getinfo($ch,CURLINFO_PRIMARY_IP)!==$ips[0])throw new \RuntimeException('unsafe_address');
  } finally {curl_close($ch);}
  $data=json_decode($body,true,32,JSON_THROW_ON_ERROR);if(!is_array($data))throw new \RuntimeException('invalid_payload');return $data;
 }
 /** Validate denomination, freshness and each asset separately. Never convert null to zero. */
 public static function parse(array $data,string $metric,int $now):array {
  if(($data['ok']??null)!==true||($data['country']['code']??null)!=='EG'||($data['country']['currency']??null)!=='EGP'||!in_array($metric,self::METRICS,true))throw new \RuntimeException('invalid_payload');
  $out=[];
  foreach(['gold21'=>['gold','21'],'silver999'=>['silver','999']] as $key=>[$asset,$purity]){
   $m=$data['metals'][$asset]??[];
   $out[$key]=self::quote(is_array($m)&&($m['unit']??null)==='gram'&&($m['currency']??null)==='EGP'&&(string)($m['purity']??'')===$purity?($m['prices'][$metric]??null):null,$m,$now);
  }
  $fx=$data['official_fx']??[];
  $out['usd_egp']=self::quote(is_array($fx)&&($fx['base']??null)==='USD'&&($fx['quote']??null)==='EGP'&&($fx['kind']??null)==='official'?($fx['mid']??null):null,$fx,$now);
  return $out;
 }
 private static function quote(mixed $price,mixed $m,int $now):?array {
  if(!is_array($m)||!(is_int($price)||is_float($price)||is_string($price)&&preg_match('/^\d{1,10}(?:\.\d{1,8})?$/D',$price))||!is_finite((float)$price)||(float)$price<0.0001||(float)$price>9999999999)return null;
  $state=$m['freshness_state']??'';$date=$m['updated_at']??null;
  if(!in_array($state,['live','degraded'],true)||!is_string($date)||!preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d+)?(?:Z|[+-]\d{2}:\d{2})$/D',$date))return null;
  try {$ts=(new \DateTimeImmutable($date))->getTimestamp();}catch(\Throwable){return null;}
  if($ts>$now+300||$ts<$now-86400)return null;
  return ['value'=>round((float)$price,4),'timestamp'=>$ts,'state'=>$state];
 }
}
