<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\{Auth,Util,View};
use App\Models\{Entry,Customer};
final class EntryController {
 public function index():void {Auth::need('read');$f=$_GET;$result=Entry::list($f);$customers=Customer::allActive();View::render('entries/index',compact('result','f','customers')+['title'=>'سجل الحركات']);}
 public function create():void {Auth::need('write');$entry=null;$customers=Customer::allActive();$customerId=Util::integer($_GET['customer_id']??0,0);View::render('entries/form',compact('entry','customers','customerId')+['title'=>'تسجيل حركة جديدة']);}
 public function store():void {Auth::need('write');Util::validCsrf();if(!Util::consumeOnce((string)($_POST['request_id']??'')))Util::abort(409,'تم إرسال هذه الحركة سابقًا، أو انتهت صلاحية النموذج. افتح نموذجًا جديدًا.');try{$id=Entry::create($_POST);Util::flash('success','تم تسجيل الحركة بنجاح.');Util::go('customers/'.$_POST['customer_id']);}catch(\InvalidArgumentException $e){Util::flash('error',$e->getMessage());Util::go('entries/create?customer_id='.urlencode((string)($_POST['customer_id']??0)));}}
 public function edit(int $id):void {Auth::need('write');$entry=Entry::find($id);if(!$entry||$entry['voided_at'])Util::abort(404,'الحركة غير موجودة أو ملغاة.');$customers=Customer::allActive();$customerId=(int)$entry['customer_id'];View::render('entries/form',compact('entry','customers','customerId')+['title'=>'تعديل الحركة']);}
 public function update(int $id):void {Auth::need('write');Util::validCsrf();try{Entry::update($id,$_POST);Util::flash('success','تم تعديل الحركة مع تسجيل التغيير في سجل التدقيق.');Util::go('entries');}catch(\InvalidArgumentException $e){Util::flash('error',$e->getMessage());Util::go('entries/'.$id.'/edit');}}
 public function void(int $id):void {Auth::need('admin');Util::validCsrf();try{Entry::void($id,(string)($_POST['reason']??''));Util::flash('success','تم إلغاء الحركة وحفظها في سجل التدقيق.');}catch(\InvalidArgumentException $e){Util::flash('error',$e->getMessage());}Util::go('entries');}
}
