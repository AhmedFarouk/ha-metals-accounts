<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\{Auth,DB,Util,View};
final class ProfileController {
 public function show():void {Auth::need('read');View::render('profile/index',['title'=>'الملف الشخصي','user'=>Auth::user()]);}
 public function password():void {
  Auth::need('read');Util::validCsrf();
  $old=(string)($_POST['current_password']??'');$new=(string)($_POST['new_password']??'');$confirm=(string)($_POST['confirm_password']??'');
  if(strlen($new)<12 || strlen($new)>72 || str_contains($new,"\0") || !hash_equals($new,$confirm)){
   Util::flash('error','تأكد من تطابق كلمة المرور الجديدة وأن طولها 12–72 بايت.');Util::go('profile');
  }
  $user=DB::row('SELECT id,password_hash,session_version FROM users WHERE id=?',[Auth::id()]);
  if(!$user||!password_verify($old,$user['password_hash'])){Util::flash('error','كلمة المرور الحالية غير صحيحة.');Util::go('profile');}
  DB::pdo()->beginTransaction();
  try{
   if(DB::exec('UPDATE users SET password_hash=?,session_version=session_version+1 WHERE id=? AND session_version=?',[password_hash($new,PASSWORD_DEFAULT),Auth::id(),$user['session_version']])!==1){DB::pdo()->rollBack();Util::flash('error','تم تغيير بيانات الجلسة؛ أعد تسجيل الدخول.');Util::go('login');}
   Util::log('password_change','user',Auth::id(),['credential_rotated'=>false],['credential_rotated'=>true]);
   DB::pdo()->commit();
  }catch(\Throwable $e){DB::pdo()->rollBack();throw $e;}
  session_regenerate_id(true);$_SESSION['user']['session_version']=(int)$user['session_version']+1;
  $_SESSION['csrf']=bin2hex(random_bytes(32));
  Util::flash('success','تم تغيير كلمة المرور وإبطال الجلسات القديمة.');Util::go('profile');
 }
}
