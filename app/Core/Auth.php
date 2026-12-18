<?php
declare(strict_types=1);
namespace App\Core;
final class Auth {
 public static function user():?array {return $_SESSION['user']??null;}
 public static function id():?int {return isset($_SESSION['user']['id']) ? (int)$_SESSION['user']['id'] : null;}
 public static function requireLogin():void {if(!self::user())Util::go('login');}
 public static function can(string $capability):bool {
  $role=self::user()['role']??'';
  return match($capability){ 'read'=>in_array($role,['admin','accountant','viewer'],true), 'write'=>in_array($role,['admin','accountant'],true), 'admin'=>$role==='admin',default=>false};
 }
 public static function need(string $capability):void {self::requireLogin();if(!self::can($capability))Util::abort(403,'ليس لديك صلاحية تنفيذ هذه العملية.');}
 public static function refresh():void {
   if(!self::id())return;
   $user=DB::row('SELECT id,name,email,role,active,session_version FROM users WHERE id=?',[self::id()]);
   if(!$user || !(int)$user['active'] || (int)$user['session_version']!==(int)($_SESSION['user']['session_version']??0)) {self::logout();Util::go('login');}
   $_SESSION['user']=$user;
 }
 public static function login(string $email,string $password):bool {
  $email=mb_strtolower(trim($email));$ip=substr($_SERVER['REMOTE_ADDR']??'unknown',0,45);
  $a=(int)DB::scalar('SELECT COUNT(*) FROM login_attempts WHERE created_at >= (NOW() - INTERVAL 15 MINUTE) AND succeeded=0 AND (email=? OR ip_address=?)',[$email,$ip]);
  if($a>=7)return false;
  $u=DB::row('SELECT * FROM users WHERE email=? AND active=1',[$email]);
  $ok=$u && password_verify($password,$u['password_hash']);
  DB::exec('INSERT INTO login_attempts(email,ip_address,succeeded) VALUES(?,?,?)',[$email,$ip,$ok?1:0]);
  if(!$ok)return false;
  session_regenerate_id(true);
  $_SESSION['user']=array_intersect_key($u,array_flip(['id','name','email','role','active','session_version']));
  $_SESSION['csrf']=bin2hex(random_bytes(32));
  DB::exec('UPDATE users SET last_login_at=NOW() WHERE id=?',[$u['id']]);
  Util::log('login','user',(int)$u['id']);
  return true;
 }
 public static function logout():void {$_SESSION=[];if(ini_get('session.use_cookies')){ $p=session_get_cookie_params();setcookie(session_name(),'',time()-42000,$p['path'],$p['domain'],$p['secure'],$p['httponly']);}session_destroy();}
}
