<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/bootstrap.php';
use App\Services\PriceFeed;
function verify(bool $ok,string $name):void {if(!$ok)throw new RuntimeException($name);}
$now=strtotime('2026-12-13T06:20:30+02:00');$dt='2026-12-13T06:19:30+02:00';
$m=static fn($purity,$prices)=>['purity'=>$purity,'unit'=>'gram','currency'=>'EGP','prices'=>$prices,'updated_at'=>$dt,'freshness_state'=>'live'];
$data=['ok'=>true,'country'=>['code'=>'EG','currency'=>'EGP'],'metals'=>['gold'=>$m('21',['average_buy'=>100,'average_sell'=>110,'highest_sell'=>120]),'silver'=>$m('999',['average_buy'=>10,'average_sell'=>11,'highest_sell'=>12])],'official_fx'=>['base'=>'USD','quote'=>'EGP','kind'=>'official','mid'=>54.2565,'updated_at'=>$dt,'freshness_state'=>'degraded']];
foreach(['average_buy'=>100,'average_sell'=>110,'highest_sell'=>120] as $metric=>$expected){$r=PriceFeed::parse($data,$metric,$now);verify($r['gold21']['value']===$expected*1.0,'metric');verify($r['usd_egp']['value']===54.2565,'fx');}
$bad=$data;$bad['metals']['gold']['prices']['average_sell']=null;$bad['metals']['silver']['freshness_state']='offline';$r=PriceFeed::parse($bad,'average_sell',$now);verify($r['gold21']===null&&$r['silver999']===null&&$r['usd_egp']!==null,'partial response');
foreach([0,-1,'0','NaN',1e99,[],true] as $v){$bad=$data;$bad['metals']['gold']['prices']['average_sell']=$v;verify(PriceFeed::parse($bad,'average_sell',$now)['gold21']===null,'bad price');}
foreach(['unit'=>'oz','currency'=>'USD','purity'=>'24','updated_at'=>'2025-01-01T00:00:00Z','freshness_state'=>'stale'] as $k=>$v){$bad=$data;$bad['metals']['gold'][$k]=$v;verify(PriceFeed::parse($bad,'average_sell',$now)['gold21']===null,'bad quote '.$k);}
$bad=$data;$bad['official_fx']['quote']='EUR';verify(PriceFeed::parse($bad,'average_sell',$now)['usd_egp']===null,'wrong fx');
verify(PriceFeed::host(PriceFeed::URL)==='haegypt.com','default URL');
foreach(['http://example.com','https://localhost','https://127.0.0.1','https://169.254.169.254','https://user:pass@example.com','https://example.com:8443','https://example.com/#x','https://example.com\\@example.org'] as $url){try{PriceFeed::host($url);throw new RuntimeException('accepted unsafe URL');}catch(InvalidArgumentException){}}
foreach(['127.0.0.1','10.0.0.1','172.16.0.1','192.168.1.1','169.254.169.254','100.64.0.1','198.18.0.1','192.0.2.1','224.0.0.1','::1','0.0.0.0'] as $ip)verify(!PriceFeed::publicIp($ip),'blocked IP '.$ip);
verify(PriceFeed::publicIp('8.8.8.8'),'public IP');
echo "PASS: price feed metrics, partial response, invalid data, freshness, denomination, SSRF URL/IP validation\n";
