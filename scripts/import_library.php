<?php
declare(strict_types=1);
namespace App\Importer;
use App\Core\{DB,Env,Ledger,Util};
use DateTimeImmutable;
use RuntimeException;
final class ExcelMigration {
 public static function seed():array {
  // Only operator-supplied private files. No account records are distributed.
  $path=Env::get('IMPORT_SOURCE_PATH',dirname(__DIR__).'/database/source_excel.json');
  if(!is_file($path)||!is_readable($path))throw new RuntimeException('Private import source is missing or unreadable.');
  $contents=file_get_contents($path);
  if($contents===false)throw new RuntimeException('Unable to read private import source.');
  $data=json_decode($contents,true,512,JSON_THROW_ON_ERROR);
  if(!is_array($data)||!isset($data['accounts'],$data['source_year'],$data['sheet_summary'],$data['rate_snapshot'])||!is_array($data['accounts'])||count($data['accounts'])===0)throw new RuntimeException('Invalid private import format.');
  return $data;
 }
 public static function date(mixed $value,int $year=2026):?string {
  if($value===null||trim((string)$value)==='')return null;
  $raw=trim((string)$value);
  if(ctype_digit($raw) && (int)$raw>=40000 && (int)$raw<80000){
    return (new DateTimeImmutable('1899-12-30'))->modify('+'.(int)$raw.' days')->format('Y-m-d');
  }
  $parts=explode('/',str_replace(['\\','-'], '/', $raw));
  if(count($parts)<2||count($parts)>3)return null;
  foreach($parts as $part){if(!ctype_digit($part))return null;}
  $d=(int)$parts[0];$m=(int)$parts[1];$y=count($parts)===3?(int)$parts[2]:$year;
  if($y<100)$y+=2000;
  return checkdate($m,$d,$y)?sprintf('%04d-%02d-%02d',$y,$m,$d):null;
 }
 public static function normalized(array $row,int $year=2026):array {
   $v=$row['values'];$weight=max(0,(float)($v[1]??0));$cash=max(0,(float)($v[7]??0));
   $metal=match(trim((string)($v[4]??''))){'ذهب'=>'gold','فضة'=>'silver',default=>'none'};
   if($weight===0.0)$metal='none';
   $karat=$metal==='gold'?(int)($v[5]??21):null;
   $wd=$weight>0?(trim((string)($v[3]??''))==='له'?'owed_to':'owed_by'):null;
   $cd=$cash>0?(trim((string)($v[8]??''))==='له'?'owed_to':'owed_by'):null;
   if($weight>0 && $metal==='none')throw new RuntimeException('Unrecognized metal in Excel source row '.$row['excel_row']);
   $d=Ledger::derive($metal,$karat,$weight,$wd,$cash,$cd);
   $raw=isset($v[9])&&$v[9]!==null?(string)$v[9]:null;
   return array_merge(['entry_date'=>self::date($raw,$year),
    'date_raw'=>$raw,'description'=>(string)($v[0]??''),'metal'=>$metal,'karat'=>$karat,
    'weight'=>$weight,'weight_direction'=>$wd,'unit_price'=>is_numeric($v[2]??null)?(float)$v[2]:null,
    'weight_notes'=>(string)($v[6]??''),'cash_amount'=>$cash,'cash_direction'=>$cd,
    'cash_notes'=>(string)($v[10]??'')],$d);
 }
 public static function verifySource():array {
   $source=self::seed();$total=['gold21'=>0.,'silver'=>0.,'cash'=>0.];$rows=0;$undated=0;
   foreach($source['accounts'] as $acc){
     $per=['gold21'=>0.,'silver'=>0.,'cash'=>0.];
     foreach($acc['records'] as $row){$r=self::normalized($row,(int)$source['source_year']);$rows++;if(!$r['entry_date'])$undated++;
       foreach(['gold21'=>'gold21_delta','silver'=>'silver_delta','cash'=>'cash_delta'] as $k=>$f){$per[$k]+=$r[$f];$total[$k]+=$r[$f];}
     }
     foreach(['gold21'=>'gold21_grams','silver'=>'silver_grams','cash'=>'cash_egp'] as $k=>$label){
       if(abs($per[$k]-(float)$acc['expected'][$label])>0.000001)throw new RuntimeException('Mismatch in source sheet '.$acc['sheet'].' : '.$k.' '.$per[$k].' <> '.$acc['expected'][$label]);
     }
   }
   foreach(['gold21'=>'gold21_grams','silver'=>'silver_grams','cash'=>'cash_egp'] as $k=>$label){
     if(abs($total[$k]-(float)$source['sheet_summary'][$label])>0.000001)throw new RuntimeException('Summary mismatch: '.$k.' '.$total[$k]);
   }
   return ['accounts'=>count($source['accounts']),'records'=>$rows,'undated'=>$undated,'totals'=>$total];
 }
 public static function import():array {
   $checked=self::verifySource();$source=self::seed();
   DB::pdo()->beginTransaction();
   try{
    foreach(['gold21'=>'gold_21_egp_per_gram','silver999'=>'silver_999_egp_per_gram','usd_egp'=>'usd_egp'] as $key=>$sourceKey){
      DB::exec('INSERT IGNORE INTO settings(setting_key,setting_value) VALUES(?,?)',[$key,$source['rate_snapshot'][$sourceKey]]);
    }
    if((int)DB::scalar('SELECT COUNT(*) FROM rate_history')===0)DB::exec('INSERT INTO rate_history(gold21,silver999,usd_egp) VALUES(?,?,?)',array_values([
      $source['rate_snapshot']['gold_21_egp_per_gram'],$source['rate_snapshot']['silver_999_egp_per_gram'],$source['rate_snapshot']['usd_egp']
    ]));
    $created=0;$inserted=0;
    $keys=['customer_id','entry_date','description','metal','karat','weight','weight_direction','unit_price','weight_notes','cash_amount','cash_direction','cash_notes','gold21_delta','silver_delta','cash_delta','date_raw','source_sheet','source_row'];
    foreach($source['accounts'] as $account){
      $c=DB::row('SELECT id FROM customers WHERE source_sheet=?',[$account['sheet']]);
      if(!$c){
        $code='SRC-'.strtoupper(substr(hash('sha256',$account['sheet']),0,10));
        DB::exec('INSERT INTO customers(account_code,name,phone,source_sheet) VALUES(?,?,?,?)',[$code,$account['name'],$account['phone'],$account['sheet']]);
        $cid=(int)DB::pdo()->lastInsertId();$created++;
      }else $cid=(int)$c['id'];
      foreach($account['records'] as $row){
        $r=self::normalized($row,(int)$source['source_year']);
        $r['customer_id']=$cid;$r['source_sheet']=$account['sheet'];$r['source_row']=$row['excel_row'];
        $values=array_map(static fn($key)=>$r[$key],$keys);
        $sql='INSERT IGNORE INTO entries('.implode(',',$keys).') VALUES('.implode(',',array_fill(0,count($keys),'?')).')';
        $inserted+=DB::exec($sql,$values);
      }
    }
    Util::log('excel_import','migration',null,null,['added_accounts'=>$created,'added_records'=>$inserted,'source_summary'=>$checked['totals']]);
    DB::pdo()->commit();return ['added_accounts'=>$created,'added_records'=>$inserted]+$checked;
   }catch(\Throwable $e){DB::pdo()->rollBack();throw $e;}
 }
}
