<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\{Auth,Util};
use App\Services\PriceSync;
final class PriceController {
 public function configure():void {
  Auth::need('admin');Util::validCsrf();
  try{PriceSync::saveConfig($_POST);Util::flash('success','تم حفظ إعدادات التحديث التلقائي.');}
  catch(\InvalidArgumentException $e){Util::flash('error',$e->getMessage());}
  Util::go('settings#price-api');
 }
 public function refresh():void {
  Auth::need('read');Util::validCsrf();
  // Do not block other requests from this user's session while waiting for the provider.
  $force=($_POST['force']??'')==='1';if($force)Auth::need('admin');
  session_write_close();
  try{PriceSync::sync($force);$data=PriceSync::snapshot();}
  catch(\Throwable $e){error_log('[ELBIADY ACC] price refresh internal error: '.get_class($e));http_response_code(503);$data=['error'=>'unavailable'];}
  header('Content-Type: application/json; charset=utf-8');echo json_encode($data,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
 }
}
