<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\{Auth,DB,Util,View};
final class UserController {
 public function index():void {Auth::need('admin');$users=DB::rows('SELECT id,name,email,role,active,last_login_at,created_at FROM users ORDER BY id');View::render('users/index',compact('users')+['title'=>'إدارة المستخدمين']);}
 public function store():void {
  Auth::need('admin');Util::validCsrf();$name=Util::str((string)($_POST['name']??''),150);$email=mb_strtolower(trim((string)($_POST['email']??'')));$password=(string)($_POST['password']??'');$role=(string)($_POST['role']??'viewer');
  if(mb_strlen($name)<2||!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($password)<12||strlen($password)>72||str_contains($password,"\0")||!in_array($role,['admin','accountant','viewer'],true)){Util::flash('error','تحقق من الاسم والبريد وكلمة المرور (12–72 بايت) والصلاحية.');Util::go('users');}
  try{DB::exec('INSERT INTO users(name,email,password_hash,role) VALUES(?,?,?,?)',[$name,$email,password_hash($password,PASSWORD_DEFAULT),$role]);$id=(int)DB::pdo()->lastInsertId();Util::log('create','user',$id,null,['name'=>$name,'email'=>$email,'role'=>$role]);Util::flash('success','تم إنشاء المستخدم.');}catch(\PDOException $e){Util::flash('error','البريد الإلكتروني مستخدم أو تعذر إضافة المستخدم.');}Util::go('users');
 }
 public function toggle(int $id):void {
  Auth::need('admin');Util::validCsrf();if($id===Auth::id())Util::abort(422,'لا يمكنك تعطيل حسابك الحالي.');
  $u=DB::row('SELECT id,name,email,role,active FROM users WHERE id=?',[$id]);if(!$u)Util::abort(404,'المستخدم غير موجود.');
  if($u['role']==='admin' && $u['active'] && (int)DB::scalar("SELECT COUNT(*) FROM users WHERE role='admin' AND active=1")<=1)Util::abort(422,'لا يمكن تعطيل آخر مسؤول نشط.');
  DB::exec('UPDATE users SET active=?,session_version=session_version+1 WHERE id=?',[$u['active']?0:1,$id]);Util::log('status','user',$id,$u,DB::row('SELECT id,name,email,role,active FROM users WHERE id=?',[$id]));Util::flash('success','تم تحديث حالة المستخدم.');Util::go('users');
 }
 public function role(int $id):void {
  Auth::need('admin');Util::validCsrf();$role=(string)($_POST['role']??'');
  if(!in_array($role,['admin','accountant','viewer'],true))Util::abort(422,'صلاحية غير صالحة.');
  if($id===Auth::id() && $role!=='admin')Util::abort(422,'لا يمكن تغيير دور حسابك المسؤول أثناء الدخول.');
  $old=DB::row('SELECT id,name,email,role,active FROM users WHERE id=?',[$id]);if(!$old)Util::abort(404,'المستخدم غير موجود.');
  if($old['role']==='admin'&&$role!=='admin'&&$old['active'] && (int)DB::scalar("SELECT COUNT(*) FROM users WHERE role='admin' AND active=1")<=1)Util::abort(422,'لا يمكن إزالة صلاحية آخر مسؤول.');
  if($old['role']===$role){Util::go('users');}
  DB::exec('UPDATE users SET role=?,session_version=session_version+1 WHERE id=?',[$role,$id]);
  Util::log('role_update','user',$id,$old,DB::row('SELECT id,name,email,role,active FROM users WHERE id=?',[$id]));
  Util::flash('success','تم تعديل صلاحية المستخدم.');Util::go('users');
 }

}
