<?php
declare(strict_types=1);
namespace App\Models;
use App\Core\DB;
use App\Core\Ledger;
use App\Core\Util;
use App\Core\Auth;
use InvalidArgumentException;
final class Entry {
 public static function find(int $id):?array {return DB::row('SELECT * FROM entries WHERE id=?',[$id]);}
 public static function list(array $f=[]):array {
  $w=['e.voided_at IS NULL'];$p=[];
  if(!empty($f['customer_id'])){$w[]='e.customer_id=?';$p[]=Util::integer($f['customer_id']);}
  if(!empty($f['from'])){$w[]='e.entry_date>=?';$p[]=$f['from'];}
  if(!empty($f['to'])){$w[]='e.entry_date<=?';$p[]=$f['to'];}
  if(in_array($f['metal']??'',['gold','silver','none'],true)){$w[]='e.metal=?';$p[]=$f['metal'];}
  $q=trim((string)($f['q']??''));
  if($q!==''){$w[]='(e.description LIKE ? OR e.weight_notes LIKE ? OR e.cash_notes LIKE ? OR c.name LIKE ?)';$term='%'.$q.'%';array_push($p,$term,$term,$term,$term);}
  $where=implode(' AND ',$w);$page=Util::integer($f['page']??1);$size=25;$offset=($page-1)*$size;
  $count=(int)DB::scalar('SELECT COUNT(*) FROM entries e JOIN customers c ON c.id=e.customer_id WHERE '.$where,$p);
  $rows=DB::rows("SELECT e.*,c.name customer_name,c.account_code FROM entries e JOIN customers c ON c.id=e.customer_id WHERE {$where} ORDER BY COALESCE(e.entry_date,DATE(e.created_at)) DESC,e.id DESC LIMIT {$size} OFFSET {$offset}",$p);
  return compact('count','rows','page','size');
 }
 private static function fields():array {return ['customer_id','entry_date','description','metal','karat','weight','weight_direction','unit_price','weight_notes','cash_amount','cash_direction','cash_notes','gold21_delta','silver_delta','cash_delta'];}
 public static function create(array $v):int {
  $cid=filter_var($v['customer_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
  if($cid===false)throw new InvalidArgumentException('اختر حساب العميل أولًا.');
  $customer=Customer::find($cid);
  if(!$customer || !(int)$customer['is_active'])throw new InvalidArgumentException('اختر حساب عميل نشطًا.');
  $fields=Ledger::amounts($v);$fields['customer_id']=$cid;
  $keys=self::fields();$vals=array_map(static fn($k)=>$fields[$k],$keys);
  DB::pdo()->beginTransaction();
  try {
    $sql='INSERT INTO entries('.implode(',',$keys).',created_by) VALUES('.implode(',',array_fill(0,count($keys),'?')).',?)';
    DB::exec($sql,[...$vals,Auth::id()]);
    $id=(int)DB::pdo()->lastInsertId();Util::log('create','entry',$id,null,self::find($id));DB::pdo()->commit();return $id;
  }catch(\Throwable $e){DB::pdo()->rollBack();throw $e;}
 }
 public static function update(int $id,array $v):void {
  $old=self::find($id);if(!$old||$old['voided_at']!==null)throw new InvalidArgumentException('الحركة غير متاحة للتعديل.');
  $cid=filter_var($v['customer_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
  if($cid===false)throw new InvalidArgumentException('اختر حساب العميل أولًا.');
  $customer=Customer::find($cid);
  if(!$customer||!(int)$customer['is_active'])throw new InvalidArgumentException('اختر حساب عميل نشطًا.');
  $fields=Ledger::amounts($v);$fields['customer_id']=$cid;$keys=self::fields();
  DB::pdo()->beginTransaction();
  try {
    $sets=implode(',',array_map(static fn($k)=>"{$k}=?",$keys));
    $affected=DB::exec("UPDATE entries SET {$sets},version=version+1,updated_by=? WHERE id=? AND version=? AND voided_at IS NULL",[
      ...array_map(static fn($k)=>$fields[$k],$keys),Auth::id(),$id,(int)($v['version']??0)
    ]);
    if($affected!==1)throw new InvalidArgumentException('تم تعديل هذه الحركة من مستخدم آخر؛ أعد تحميل الصفحة.');
    Util::log('update','entry',$id,$old,self::find($id));DB::pdo()->commit();
  }catch(\Throwable $e){DB::pdo()->rollBack();throw $e;}
 }
 public static function void(int $id,string $reason):void {
  $reason=Util::str($reason,500);if(mb_strlen($reason)<5)throw new InvalidArgumentException('اذكر سبب الإلغاء بوضوح (5 حروف على الأقل).');
  DB::pdo()->beginTransaction();
  try {
    $old=DB::row('SELECT * FROM entries WHERE id=? FOR UPDATE',[$id]);
    if(!$old||$old['voided_at']!==null)throw new InvalidArgumentException('الحركة ملغاة أو غير موجودة.');
    DB::exec('UPDATE entries SET voided_at=NOW(),voided_by=?,void_reason=? WHERE id=?',[Auth::id(),$reason,$id]);
    Util::log('void','entry',$id,$old,self::find($id));DB::pdo()->commit();
  }catch(\Throwable $e){DB::pdo()->rollBack();throw $e;}
 }
}
