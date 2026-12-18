<?php
declare(strict_types=1);
namespace App\Core;
use InvalidArgumentException;
final class Ledger {
 // Same signs as Excel: له => negative, عليه/blank => positive.
 public static function derive(string $metal,?int $karat,float $weight,?string $weightDir,float $cash,?string $cashDir):array {
   if(!in_array($metal,['none','gold','silver'],true))throw new InvalidArgumentException('نوع المعدن غير صحيح.');
   if(!is_finite($weight)||!is_finite($cash)||$weight<0||$cash<0||$weight>999999999999||$cash>999999999999)throw new InvalidArgumentException('القيم يجب أن تكون موجبة وفي الحدود المسموح بها.');
   if($weight>0 && ($metal==='none'||!in_array($weightDir,['owed_to','owed_by'],true)))throw new InvalidArgumentException('حدد المعدن واتجاه حركة الوزن.');
   if($metal==='gold' && $weight>0 && !in_array($karat,[14,18,21,22,24],true))throw new InvalidArgumentException('عيار الذهب غير مدعوم.');
   if($cash>0 && !in_array($cashDir,['owed_to','owed_by'],true))throw new InvalidArgumentException('حدد اتجاه الحركة النقدية.');
   $weightSigned=$weight*($weightDir==='owed_to'?-1:1);
   $cashSigned=$cash*($cashDir==='owed_to'?-1:1);
   return ['gold21_delta'=>$metal==='gold'?round($weightSigned*($karat/21),8):0,
      'silver_delta'=>$metal==='silver'?round($weightSigned,6):0,
      'cash_delta'=>round($cashSigned,2)];
 }
 public static function amounts(array $input,bool $allowEmpty=false):array {
   $metal=(string)($input['metal']??'none');
   $weight=self::decimal($input['weight']??0,6,'الوزن');$cash=self::decimal($input['cash_amount']??0,2,'النقدية');
   if(!$allowEmpty && $weight===0.0 && $cash===0.0)throw new InvalidArgumentException('أدخل وزنًا أو مبلغًا نقديًا على الأقل.');
   $karat=$metal==='gold'&&$weight>0?(int)($input['karat']??21):null;
   $wd=$weight>0?($input['weight_direction']??null):null;
   $cd=$cash>0?($input['cash_direction']??null):null;
   if($metal==='none'&&$weight>0)throw new InvalidArgumentException('اختر المعدن.');
   if($metal==='none'&&$weight===0.0){$karat=null;$wd=null;}
   $d=self::derive($metal,$karat,$weight,$wd,$cash,$cd);
   $date=trim((string)($input['entry_date']??''));
   if($date!==''){
     $dt=\DateTimeImmutable::createFromFormat('!Y-m-d',$date);
     if(!$dt||$dt->format('Y-m-d')!==$date)throw new InvalidArgumentException('التاريخ غير صحيح.');
   }
   $unit=trim((string)($input['unit_price']??''));
   if($unit!=='' && (!is_numeric($unit)|| (float)$unit<0 || (float)$unit>99999999999))throw new InvalidArgumentException('سعر الجرام غير صحيح.');
   return array_merge([
     'entry_date'=>$date===''?null:$date, 'description'=>Util::str((string)($input['description']??'')),
     'metal'=>$weight===0.0?'none':$metal, 'karat'=>$karat, 'weight'=>$weight,'weight_direction'=>$wd,
     'unit_price'=>$unit===''?null:round((float)$unit,4),
     'weight_notes'=>Util::str((string)($input['weight_notes']??''),3000),
     'cash_amount'=>$cash,'cash_direction'=>$cd,'cash_notes'=>Util::str((string)($input['cash_notes']??''),3000),
   ],$d);
 }
 private static function decimal(mixed $v,int $precision,string $title):float {
   if($v===''||$v===null)return 0.0;
   if(!is_scalar($v)||!preg_match('/^\d{1,12}(\.\d{1,'.$precision.'})?$/D',(string)$v))throw new InvalidArgumentException($title.' يجب أن يكون رقمًا موجبًا بدقة حتى '.$precision.' منازل.');
   return round((float)$v,$precision);
 }
 public static function rates():array {
   $rows=DB::rows("SELECT setting_key,setting_value FROM settings WHERE setting_key IN ('gold21','silver999','usd_egp')");
   $r=['gold21'=>0,'silver999'=>0,'usd_egp'=>0];foreach($rows as $row)$r[$row['setting_key']]=(float)$row['setting_value'];return $r;
 }
 public static function stats(?int $customerId=null,?string $from=null,?string $to=null):array {
  $w=['e.voided_at IS NULL','c.is_active=1'];$p=[];
  if($customerId){$w[]='e.customer_id=?';$p[]=$customerId;}
  if($from){$w[]='e.entry_date>=?';$p[]=$from;}
  if($to){$w[]='e.entry_date<=?';$p[]=$to;}
  return DB::row('SELECT COUNT(*) AS entries, COALESCE(SUM(e.gold21_delta),0) gold21, COALESCE(SUM(e.silver_delta),0) silver, COALESCE(SUM(e.cash_delta),0) cash FROM entries e JOIN customers c ON c.id=e.customer_id WHERE '.implode(' AND ',$w),$p) ?: ['entries'=>0,'gold21'=>0,'silver'=>0,'cash'=>0];
 }
}
