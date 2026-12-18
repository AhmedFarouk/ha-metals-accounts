<?php
declare(strict_types=1);
namespace App\Models;
use App\Core\DB;
use App\Core\Util;
use InvalidArgumentException;
final class Customer {
 public static function find(int $id):?array {return DB::row('SELECT * FROM customers WHERE id=?',[$id]);}
 public static function list(array $f=[]):array {
  $w=['1=1'];$p=[];
  $q=trim((string)($f['q']??''));
  if($q!==''){$w[]='(c.name LIKE ? OR c.phone LIKE ? OR c.account_code LIKE ?)';$term='%'.$q.'%';array_push($p,$term,$term,$term);}
  if(($f['status']??'active')!=='all'){$w[]='c.is_active=?';$p[]=($f['status']??'active')==='archived'?0:1;}
  $where=implode(' AND ',$w);
  $page=Util::integer($f['page']??1);$pageSize=20;$off=($page-1)*$pageSize;
  $count=(int)DB::scalar('SELECT COUNT(*) FROM customers c WHERE '.$where,$p);
  $rows=DB::rows("SELECT c.*,COALESCE(s.gold21,0) gold21,COALESCE(s.silver,0) silver,COALESCE(s.cash,0) cash,COALESCE(s.cnt,0) entries_count
    FROM customers c LEFT JOIN (
      SELECT customer_id,SUM(gold21_delta) gold21,SUM(silver_delta) silver,SUM(cash_delta) cash,COUNT(*) cnt FROM entries WHERE voided_at IS NULL GROUP BY customer_id
    ) s ON s.customer_id=c.id WHERE {$where} ORDER BY c.is_active DESC,c.id ASC LIMIT {$pageSize} OFFSET {$off}",$p);
  return compact('rows','count','page','pageSize');
 }
 public static function nextCode():string {return 'AC-'.strtoupper(bin2hex(random_bytes(4)));}
 public static function create(array $v):int {
  $name=Util::str((string)($v['name']??''),190);if(mb_strlen($name)<2)throw new InvalidArgumentException('أدخل اسم العميل على الأقل حرفين.');
  $code=self::nextCode();
  DB::pdo()->beginTransaction();
  try {
    DB::exec('INSERT INTO customers(account_code,name,phone,notes) VALUES(?,?,?,?)',[$code,$name,Util::str((string)($v['phone']??''),40),Util::str((string)($v['notes']??''),3000)]);
    $id=(int)DB::pdo()->lastInsertId();Util::log('create','customer',$id,null,self::find($id));DB::pdo()->commit();return $id;
  } catch(\Throwable $e){DB::pdo()->rollBack();throw $e;}
 }
 public static function update(int $id,array $v):void {
  $old=self::find($id);if(!$old)Util::abort(404,'العميل غير موجود.');
  $name=Util::str((string)($v['name']??''),190);if(mb_strlen($name)<2)throw new InvalidArgumentException('اسم العميل قصير.');
  DB::pdo()->beginTransaction();
  try {
    DB::exec('UPDATE customers SET name=?,phone=?,notes=? WHERE id=?',[$name,Util::str((string)($v['phone']??''),40),Util::str((string)($v['notes']??''),3000),$id]);
    Util::log('update','customer',$id,$old,self::find($id));DB::pdo()->commit();
  } catch(\Throwable $e){DB::pdo()->rollBack();throw $e;}
 }
 public static function archive(int $id):void {
  $old=self::find($id);if(!$old)Util::abort(404,'الحساب غير موجود.');
  DB::pdo()->beginTransaction();
  try {DB::exec('UPDATE customers SET is_active=0 WHERE id=?',[$id]);Util::log('archive','customer',$id,$old,self::find($id));DB::pdo()->commit();}
  catch(\Throwable $e){DB::pdo()->rollBack();throw $e;}
 }
 public static function restore(int $id):void {
  $old=self::find($id);if(!$old)Util::abort(404,'الحساب غير موجود.');
  DB::pdo()->beginTransaction();
  try {DB::exec('UPDATE customers SET is_active=1 WHERE id=?',[$id]);Util::log('restore','customer',$id,$old,self::find($id));DB::pdo()->commit();}
  catch(\Throwable $e){DB::pdo()->rollBack();throw $e;}
 }
 public static function allActive():array {return DB::rows('SELECT id,account_code,name FROM customers WHERE is_active=1 ORDER BY name');}
 public static function balances(int $id):array {
  $v=DB::row('SELECT COALESCE(SUM(gold21_delta),0) gold21,COALESCE(SUM(silver_delta),0) silver,COALESCE(SUM(cash_delta),0) cash,COUNT(*) cnt FROM entries WHERE customer_id=? AND voided_at IS NULL',[$id]);
  return $v ?: ['gold21'=>0,'silver'=>0,'cash'=>0,'cnt'=>0];
 }
 public static function karats(int $id):array {return DB::rows("SELECT karat,COALESCE(SUM(IF(weight_direction='owed_to',-weight,weight)),0) weight FROM entries WHERE customer_id=? AND voided_at IS NULL AND metal='gold' GROUP BY karat ORDER BY karat DESC",[$id]);}
}
