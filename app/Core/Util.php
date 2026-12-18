<?php
declare(strict_types=1);
namespace App\Core;
final class Util {
 public static function h(mixed $text):string {return htmlspecialchars((string)$text,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
 public static function url(string $path=''):string {return rtrim(Env::get('APP_BASE_PATH'),'/' ).'/'.ltrim($path,'/');}
 public static function go(string $path):never {header('Location: '.self::url($path),true,303);exit;}
 public static function csrf():string {return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));}
 public static function onceToken():string {
   $token=bin2hex(random_bytes(24));
   $_SESSION['form_tokens']=array_filter($_SESSION['form_tokens']??[],static fn($at)=>$at>time()-3600);
   if(count($_SESSION['form_tokens'])>50)$_SESSION['form_tokens']=array_slice($_SESSION['form_tokens'],-50,null,true);
   $_SESSION['form_tokens'][$token]=time();return $token;
 }
 public static function consumeOnce(string $token):bool {
   if(!preg_match('/^[0-9a-f]{48}$/D',$token))return false;
   $when=$_SESSION['form_tokens'][$token]??0;unset($_SESSION['form_tokens'][$token]);
   return $when>time()-3600;
 }
 public static function validCsrf():void {if(!is_string($_POST['_csrf']??null)||!hash_equals(self::csrf(),$_POST['_csrf']))self::abort(419,'انتهت صلاحية الطلب. أعد تحميل الصفحة.');}
 public static function abort(int $status,string $message):never {http_response_code($status);echo '<!doctype html><html lang="ar" dir="rtl"><meta charset="utf-8"><title>خطأ</title><body style="font-family:system-ui;margin:5rem"><h2>'.self::h($message).'</h2><p><a href="'.self::h(self::url('dashboard')).'">العودة للرئيسية</a></p></body></html>';exit;}
 public static function flash(string $type,string $message):void {$_SESSION['flash']=['type'=>$type,'message'=>$message];}
 public static function takeFlash():?array {$a=$_SESSION['flash']??null;unset($_SESSION['flash']);return $a;}
 public static function str(string $value,int $max=255):string {return mb_substr(trim($value),0,$max);}
 public static function money(mixed $v,int $dp=2):string {return number_format((float)$v,$dp,'.',',');}
 public static function integer(mixed $v,int $min=1,int $max=2147483647):int{$n=filter_var($v,FILTER_VALIDATE_INT);return $n!==false ? max($min,min($max,$n)):$min;}
 public static function log(string $action,string $object,?int $id=null,?array $before=null,?array $after=null):void {
   DB::exec('INSERT INTO audit_events(user_id,action,object_type,object_id,before_json,after_json,ip_address) VALUES(?,?,?,?,?,?,?)',[
     Auth::id(),$action,$object,$id,$before===null?null:json_encode($before,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE),
     $after===null?null:json_encode($after,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE),substr($_SERVER['REMOTE_ADDR']??'cli',0,45)
   ]);
 }
 public static function csvCell(mixed $value):string{$v=(string)$value; if(!is_numeric($v) && preg_match('/^\s*[=+\-@\t\r]/u',$v))$v="'".$v;return $v;}
 public static function csv(string $filename,array $headings,iterable $rows):never {
   header('Content-Type: text/csv; charset=utf-8');header('Content-Disposition: attachment; filename="'.$filename.'"');header('Cache-Control: no-store');
   $o=fopen('php://output','wb');fwrite($o,"\xEF\xBB\xBF");fputcsv($o,$headings,',','"','');
   foreach($rows as $r)fputcsv($o,array_map([self::class,'csvCell'],array_values($r)),',','"','');fclose($o);exit;
 }
}
