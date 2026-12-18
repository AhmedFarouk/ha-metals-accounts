<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\{Auth,DB,Util,View,Ledger};
use App\Models\{Customer,Entry};
final class CustomerController {
 public function index():void {Auth::need('read');$f=$_GET;$result=Customer::list($f);View::render('customers/index',compact('result','f')+['title'=>'إدارة العملاء']);}
 public function create():void {Auth::need('write');View::render('customers/form',['title'=>'حساب جديد','customer'=>null]);}
 public function store():void {Auth::need('write');Util::validCsrf();try{$id=Customer::create($_POST);Util::flash('success','تم إنشاء الحساب بنجاح.');Util::go('customers/'.$id);}catch(\InvalidArgumentException $e){Util::flash('error',$e->getMessage());Util::go('customers/create');}}
 public function show(int $id):void {
  Auth::need('read');$customer=Customer::find($id);if(!$customer)Util::abort(404,'العميل غير موجود.');
  $balances=Customer::balances($id);$karats=Customer::karats($id);
  $f=['customer_id'=>$id,'page'=>$_GET['page']??1];$entries=Entry::list($f);
  $rates=Ledger::rates();View::render('customers/show',compact('customer','balances','karats','entries','rates')+['title'=>$customer['name']]);
 }
 public function edit(int $id):void {Auth::need('write');$customer=Customer::find($id);if(!$customer)Util::abort(404,'العميل غير موجود.');View::render('customers/form',compact('customer')+['title'=>'تعديل العميل']);}
 public function update(int $id):void {Auth::need('write');Util::validCsrf();try{Customer::update($id,$_POST);Util::flash('success','تم تحديث بيانات الحساب.');Util::go('customers/'.$id);}catch(\InvalidArgumentException $e){Util::flash('error',$e->getMessage());Util::go('customers/'.$id.'/edit');}}
 public function archive(int $id):void {Auth::need('admin');Util::validCsrf();Customer::archive($id);Util::flash('success','تمت أرشفة الحساب دون حذف قيوده.');Util::go('customers');}
 public function restore(int $id):void {Auth::need('admin');Util::validCsrf();Customer::restore($id);Util::flash('success','تمت إعادة تفعيل الحساب.');Util::go('customers/'.$id);}
 public function statement(int $id):void {
  Auth::need('read');$customer=Customer::find($id);if(!$customer)Util::abort(404,'الحساب غير موجود.');
  $rows=DB::rows('SELECT entry_date,date_raw,description,metal,karat,weight,weight_direction,cash_amount,cash_direction,gold21_delta,silver_delta,cash_delta,weight_notes,cash_notes FROM entries WHERE customer_id=? AND voided_at IS NULL ORDER BY entry_date,id',[$id]);
  $out=[];foreach($rows as $r){$out[]=[$customer['name'],$r['entry_date'],$r['date_raw'],$r['description'],$r['metal'],$r['karat'],$r['weight'],$r['weight_direction'],$r['cash_amount'],$r['cash_direction'],$r['gold21_delta'],$r['silver_delta'],$r['cash_delta'],$r['weight_notes'],$r['cash_notes']];}
  Util::csv('account-'.$id.'-statement.csv',['العميل','التاريخ','التاريخ الأصلي','البيان','المعدن','العيار','الوزن','اتجاه الوزن','النقدية','اتجاه النقدية','صافي الذهب 21','صافي الفضة','صافي النقدية','ملاحظات المعدن','ملاحظات النقدية'],$out);
 }
}
