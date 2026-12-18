<?php
declare(strict_types=1);
namespace App\Models;

use App\Core\DB;
use InvalidArgumentException;

/** Reports never mutate balances; voided entries are excluded from every monetary aggregation. */
final class FinancialReport {
 public const ASSETS=['all'=>'كل الأصول','gold'=>'الذهب','silver'=>'الفضة','cash'=>'النقدية'];
 public const DIRECTIONS=['all'=>'جميع الاتجاهات','owed_by'=>'عليه (+)','owed_to'=>'له (−)'];
 public const STATUSES=['active'=>'النشطة','all'=>'جميع العملاء','archived'=>'المؤرشفة'];
 public const SORTS=['name'=>'الاسم','code'=>'كود الحساب','movements'=>'الأكثر حركة','gold'=>'رصيد الذهب','silver'=>'رصيد الفضة','cash'=>'الرصيد النقدي'];
 public static function filters(array $source):array {
  $f=[];
  foreach(['from','to'] as $key){
   $v=trim((string)($source[$key]??''));
   if($v!==''){$d=\DateTimeImmutable::createFromFormat('!Y-m-d',$v);if(!$d||$d->format('Y-m-d')!==$v)throw new InvalidArgumentException('تاريخ '.($key==='from'?'البداية':'النهاية').' غير صالح.');}
   $f[$key]=$v;
  }
  if($f['from']!=='' && $f['to']!=='' && $f['from']>$f['to'])throw new InvalidArgumentException('تاريخ بداية الفترة يجب ألا يتجاوز تاريخ نهايتها.');
  foreach(['asset'=>self::ASSETS,'direction'=>self::DIRECTIONS,'status'=>self::STATUSES,'sort'=>self::SORTS] as $k=>$choices){
   $v=(string)($source[$k]??'');$f[$k]=array_key_exists($v,$choices)?$v:($k==='status'?'active':($k==='sort'?'name':'all'));
  }
  $f['q']=mb_substr(trim((string)($source['q']??'')),0,100);
  $f['only_activity']=((string)($source['only_activity']??'')==='1')?'1':'';
  $f['page']=max(1,min(100000,(int)($source['page']??1)));
  $id=filter_var($source['customer_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
  $f['customer_id']=$id===false?'':(string)$id;
  return $f;
 }
 /** Conditional expressions apply direction to each asset independently (cash + gold can coexist in one entry). */
 private static function componentConditions(array $f,string $alias='e',bool $direction=true):array {
  $directionValue=$direction?$f['direction']:'all';
  $weight=$directionValue==='all'?'':" AND {$alias}.weight_direction='".$directionValue."'";
  $cash=$directionValue==='all'?'':" AND {$alias}.cash_direction='".$directionValue."'";
  return [
   'gold'=>($f['asset']==='all'||$f['asset']==='gold')?"({$alias}.gold21_delta<>0{$weight})":'0=1',
   'silver'=>($f['asset']==='all'||$f['asset']==='silver')?"({$alias}.silver_delta<>0{$weight})":'0=1',
   'cash'=>($f['asset']==='all'||$f['asset']==='cash')?"({$alias}.cash_delta<>0{$cash})":'0=1',
  ];
 }
 private static function rangeColumns(array $f):array {
  $period=['e.voided_at IS NULL'];$p=[];
  if($f['from']!==''){$period[]='e.entry_date>=?';$p[]=$f['from'];}
  if($f['to']!==''){$period[]='e.entry_date<=?';$p[]=$f['to'];}
  $opening=$f['from']!==''?'e.entry_date<?':'0=1';
  $sql='SELECT e.*, CASE WHEN '.implode(' AND ',$period).' THEN 1 ELSE 0 END AS in_period, CASE WHEN '.$opening.' THEN 1 ELSE 0 END AS in_opening FROM entries e WHERE e.voided_at IS NULL';
  if($f['from']!=='')$p[]=$f['from'];
  return [$sql,$p];
 }
 public static function summarySQL(array $f):array {
  [$sub,$p]=self::rangeColumns($f);$c=self::componentConditions($f,'x');
  $visible=($f['asset']==='all' && $f['direction']==='all')?'x.id IS NOT NULL':'('.implode(' OR ',array_values($c)).')';
  $columns=[];
  foreach(['gold'=>'gold21_delta','silver'=>'silver_delta','cash'=>'cash_delta'] as $key=>$column){
   $columns[]="COALESCE(SUM(CASE WHEN x.in_opening=1 THEN x.{$column} ELSE 0 END),0) AS open_{$key}";
   $columns[]="COALESCE(SUM(CASE WHEN x.in_period=1 AND {$c[$key]} THEN x.{$column} ELSE 0 END),0) AS period_{$key}";
   $columns[]="COALESCE(SUM(CASE WHEN (x.in_opening=1 OR x.in_period=1) THEN x.{$column} ELSE 0 END),0) AS close_{$key}";
  }
  $columns[]="COALESCE(SUM(CASE WHEN x.in_period=1 AND {$visible} THEN 1 ELSE 0 END),0) AS movements";
  $where=['1=1'];
  if($f['status']!=='all')$where[]='c.is_active='.($f['status']==='active'?'1':'0');
  if($f['customer_id']!==''){$where[]='c.id=?';}
  if($f['q']!==''){$where[]='(c.name LIKE ? OR c.account_code LIKE ? OR c.phone LIKE ?)';}
  if($f['customer_id']!=='')$p[]=$f['customer_id'];
  if($f['q']!==''){$q='%'.$f['q'].'%';array_push($p,$q,$q,$q);}
  $sort=match($f['sort']){
   'code'=>'c.account_code ASC','movements'=>'movements DESC,c.name ASC','gold'=>'close_gold DESC,c.name ASC',
   'silver'=>'close_silver DESC,c.name ASC','cash'=>'close_cash DESC,c.name ASC',default=>'c.name ASC'
  };
  $sql='SELECT c.id,c.account_code,c.name,c.phone,c.is_active,'.implode(',',$columns)
     .' FROM customers c LEFT JOIN ('.$sub.') x ON x.customer_id=c.id WHERE '.implode(' AND ',$where)
     .' GROUP BY c.id,c.account_code,c.name,c.phone,c.is_active ORDER BY '.$sort;
  return [$sql,$p];
 }
 public static function summary(array $f):array {
  [$sql,$params]=self::summarySQL($f);
  $rows=DB::rows($sql,$params);
  if($f['only_activity']==='1')$rows=array_values(array_filter($rows,static fn($r)=>(int)$r['movements']>0));
  $totals=['movements'=>0];foreach(['open','period','close'] as $prefix){foreach(['gold','silver','cash'] as $a)$totals[$prefix.'_'.$a]=0.0;}
  foreach($rows as $r){foreach($totals as $k=>$_)$totals[$k]+=(float)$r[$k];}
  return compact('rows','totals');
 }
 public static function statementWhere(int $id,array $f):array {
  $c=self::componentConditions($f,'e');
  $w=['e.customer_id=?','e.voided_at IS NULL'];$p=[$id];
  if($f['from']!==''){$w[]='e.entry_date>=?';$p[]=$f['from'];}
  if($f['to']!==''){$w[]='e.entry_date<=?';$p[]=$f['to'];}
  if($f['q']!==''){$w[]='(e.description LIKE ? OR e.weight_notes LIKE ? OR e.cash_notes LIKE ?)';$q='%'.$f['q'].'%';array_push($p,$q,$q,$q);}
  if($f['asset']!=='all'||$f['direction']!=='all')$w[]='('.implode(' OR ',array_values($c)).')';
  return [implode(' AND ',$w),$p,$c];
 }
 public static function statementSQL(int $id,array $f,bool $paginated=true):array {
  [$where,$p,$c]=self::statementWhere($id,$f);
  $delta=[];
  foreach(['gold'=>'gold21_delta','silver'=>'silver_delta','cash'=>'cash_delta'] as $key=>$column){
   $delta[]="CASE WHEN {$c[$key]} THEN e.{$column} ELSE 0 END AS filtered_{$key}";
  }
  $sql='SELECT e.*,'.implode(',',$delta).' FROM entries e WHERE '.$where.' ORDER BY e.entry_date IS NULL,e.entry_date,e.id';
  if($paginated){$offset=($f['page']-1)*50;$sql.=' LIMIT 50 OFFSET '.max(0,$offset);}
  return [$sql,$p];
 }
 /** Opening and actual period movement deliberately ignore description/direction filters. */
 public static function actualBalances(int $id,array $f):array {
  $where=['customer_id=?','voided_at IS NULL'];
  $open="0=1";if($f['from']!=='')$open='entry_date<?';
  $period=['1=1'];if($f['from']!=='')$period[]='entry_date>=?';
  if($f['to']!=='')$period[]='entry_date<=?';
  $select=[];foreach(['gold'=>'gold21_delta','silver'=>'silver_delta','cash'=>'cash_delta'] as $k=>$column){
   $select[]="COALESCE(SUM(CASE WHEN {$open} THEN {$column} ELSE 0 END),0) AS open_{$k}";
   $select[]="COALESCE(SUM(CASE WHEN ".implode(' AND ',$period)." THEN {$column} ELSE 0 END),0) AS period_{$k}";
  }
  // Each expression uses placeholders; regenerate parameters in SELECT order.
  $params=[];foreach(['gold','silver','cash'] as $_){
   if($f['from']!=='')$params[]=$f['from'];
   if($f['from']!=='')$params[]=$f['from'];
   if($f['to']!=='')$params[]=$f['to'];
  }
  $params[]=$id;
  $result=DB::row('SELECT '.implode(',',$select).' FROM entries WHERE '.implode(' AND ',$where),$params)?:[];
  foreach(['gold','silver','cash'] as $k)$result['close_'.$k]=(float)($result['open_'.$k]??0)+(float)($result['period_'.$k]??0);
  return $result;
 }
 public static function statement(int $id,array $f):array {
  [$sql,$params]=self::statementSQL($id,$f);
  [$where,$whereParams,$c]=self::statementWhere($id,$f);
  $count=(int)DB::scalar('SELECT COUNT(*) FROM entries e WHERE '.$where,$whereParams);
  $totals=['gold'=>0.0,'silver'=>0.0,'cash'=>0.0];
  $sum=[];foreach(['gold'=>'gold21_delta','silver'=>'silver_delta','cash'=>'cash_delta'] as $k=>$column)$sum[]="COALESCE(SUM(CASE WHEN {$c[$k]} THEN e.{$column} ELSE 0 END),0) AS {$k}";
  $s=DB::row('SELECT '.implode(',',$sum).' FROM entries e WHERE '.$where,$whereParams)?:[];
  foreach($totals as $k=>$_)$totals[$k]=(float)($s[$k]??0);
  $rows=DB::rows($sql,$params);
  $opening=self::actualBalances($id,$f);
  $carry=['gold'=>(float)$opening['open_gold'],'silver'=>(float)$opening['open_silver'],'cash'=>(float)$opening['open_cash']];
  $offset=($f['page']-1)*50;
  if($offset>0){
   [$allSQL,$allParams]=self::statementSQL($id,$f,false);
   // SQL subquery computes carry up to the current page without loading earlier rows into PHP.
   $previous='SELECT COALESCE(SUM(p.filtered_gold),0) g,COALESCE(SUM(p.filtered_silver),0) s,COALESCE(SUM(p.filtered_cash),0) c FROM ('.$allSQL.' LIMIT '.(int)$offset.') p';
   $prior=DB::row($previous,$allParams)?:[];
   $carry['gold']+=(float)($prior['g']??0);$carry['silver']+=(float)($prior['s']??0);$carry['cash']+=(float)($prior['c']??0);
  }
  foreach($rows as &$r){foreach($carry as $k=>&$balance){$balance+=(float)$r['filtered_'.$k];$r['running_'.$k]=$balance;}unset($balance);}unset($r);
  return ['rows'=>$rows,'count'=>$count,'page'=>$f['page'],'size'=>50,'totals'=>$totals,'actual'=>$opening];
 }
}
