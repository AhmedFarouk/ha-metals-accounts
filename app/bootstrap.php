<?php
declare(strict_types=1);
require_once __DIR__.'/Core/Env.php';
if(!function_exists('mb_strlen')){ function mb_strlen(string $s):int{return preg_match_all('/./us',$s);}}
if(!function_exists('mb_substr')){ function mb_substr(string $s,int $start,?int $len=null):string{$parts=preg_split('//u',$s,-1,PREG_SPLIT_NO_EMPTY)?:[];return implode('',array_slice($parts,$start,$len));}}
if(!function_exists('mb_strtolower')){ function mb_strtolower(string $s):string{return strtolower($s);}}
spl_autoload_register(static function(string $class):void{
 if(str_starts_with($class,'App\\')){$file=__DIR__.'/'.str_replace('\\','/',substr($class,4)).'.php';if(is_file($file))require $file;}
});
\App\Core\Env::load(dirname(__DIR__).'/.env');
@date_default_timezone_set(\App\Core\Env::get('APP_TIMEZONE','Africa/Cairo'));
if(PHP_SAPI!=='cli'){
 $https=!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off';
 $sessionName=\App\Core\Env::get('SESSION_NAME','HA_GOLD_SESSION');
 session_name($sessionName);
 session_set_cookie_params(['lifetime'=>0,'path'=>\App\Core\Env::get('APP_BASE_PATH','')?:'/','secure'=>$https,'httponly'=>true,'samesite'=>'Lax']);
 ini_set('session.use_strict_mode','1');session_start();
 header_remove('X-Powered-By');
 header('X-Content-Type-Options: nosniff');header('X-Frame-Options: DENY');
 header('Referrer-Policy: strict-origin-when-cross-origin');header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
 header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' data:; font-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");
 header('Cache-Control: private, no-store, max-age=0');
 if(\App\Core\Env::get('AUTO_INSTALL','false')==='true'){
   try{\App\Core\DeploymentInstaller::ensureReady();}
   catch(\Throwable $e){
     \App\Core\DeploymentDiagnostics::report($e,\App\Core\DeploymentInstaller::phase());
     exit;
   }
 }
 if(\App\Core\Auth::id())\App\Core\Auth::refresh();
}
require_once __DIR__.'/helpers.php';
