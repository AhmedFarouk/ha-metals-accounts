<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\Auth;
use App\Core\View;
use App\Core\Util;
final class AuthController {
 public function form():void {if(Auth::user())Util::go('dashboard');View::render('auth/login',['title'=>'تسجيل الدخول']);}
 public function login():void {
  Util::validCsrf();
  if(Auth::login((string)($_POST['email']??''),(string)($_POST['password']??''))){Util::go('dashboard');}
  Util::flash('error','بيانات الدخول غير صحيحة أو تم تجاوز حد المحاولات.');Util::go('login');
 }
 public function logout():void {Util::validCsrf();Auth::logout();Util::go('login');}
}
