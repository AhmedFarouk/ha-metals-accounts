<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\{Auth,DB,Ledger,Util,View};
use App\Models\SystemSettings;
use App\Services\PriceSync;
final class SettingsController {
 public function index():void {
  Auth::need('admin');$rates=Ledger::rates();$profile=SystemSettings::all();$priceApi=PriceSync::config();
  $history=DB::rows('SELECT r.*,u.name AS actor FROM rate_history r LEFT JOIN users u ON u.id=r.changed_by ORDER BY r.id DESC LIMIT 20');
  View::render('settings/index',compact('rates','history','profile','priceApi')+['title'=>'إعدادات النظام']);
 }
 public function save():void {
  Auth::need('admin');Util::validCsrf();$rates=[];
  foreach(['gold21','silver999','usd_egp'] as $k){$str=trim((string)($_POST[$k]??''));if(!preg_match('/^\d{1,10}(\.\d{1,4})?$/D',$str)||(float)$str<=0){Util::flash('error','الأسعار يجب أن تكون موجبة وبحد أقصى 4 منازل عشرية.');Util::go('settings#rates');}$rates[$k]=round((float)$str,4);}
  if(!PriceSync::lock(10)){Util::flash('error','هناك تحديث أسعار جارٍ، حاول مرة أخرى.');Util::go('settings#rates');}
  try{DB::pdo()->beginTransaction();$old=Ledger::rates();
   foreach($rates as $k=>$v)DB::exec('INSERT INTO settings(setting_key,setting_value) VALUES(?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)',[$k,$v]);
   DB::exec('INSERT INTO rate_history(gold21,silver999,usd_egp,changed_by) VALUES(?,?,?,?)',[$rates['gold21'],$rates['silver999'],$rates['usd_egp'],Auth::id()]);
   PriceSync::manualMetadata();
   Util::log('rate_update','settings',null,$old,$rates);DB::pdo()->commit();
  }catch(\Throwable $e){if(DB::pdo()->inTransaction())DB::pdo()->rollBack();throw $e;}finally{PriceSync::unlock();}
  Util::flash('success','تم حفظ أسعار التحويل.');Util::go('settings');
 }
 public function saveProfile():void {
  Auth::need('admin');Util::validCsrf();
  $before=SystemSettings::all();
  try{
   DB::pdo()->beginTransaction();
   $after=SystemSettings::save($_POST);
   Util::log('profile_update','system',null,array_diff_key($before,['logo_filename'=>true]),$after);
   DB::pdo()->commit();
  }catch(\InvalidArgumentException $e){if(DB::pdo()->inTransaction())DB::pdo()->rollBack();SystemSettings::resetCache();Util::flash('error',$e->getMessage());Util::go('settings');}
   catch(\Throwable $e){if(DB::pdo()->inTransaction())DB::pdo()->rollBack();SystemSettings::resetCache();throw $e;}
  Util::flash('success','تم حفظ بيانات المنشأة والنظام.');Util::go('settings');
 }
 public function uploadLogo():void {
  Auth::need('admin');Util::validCsrf();
  $old=SystemSettings::all()['logo_filename'];$new='';
  try{
   DB::pdo()->beginTransaction();
   if(isset($_POST['remove_logo']) && $_POST['remove_logo']==='1'){
     SystemSettings::saveLogoName('');
   }else{
     $new=SystemSettings::upload($_FILES['logo']??[]);
     SystemSettings::saveLogoName($new);
   }
   Util::log('logo_update','system',null,['logo_set'=>$old!==''],['logo_set'=>$new!=='']);
   DB::pdo()->commit();
   if($old!=='' && $old!==$new && ($oldPath=SystemSettings::logoPath($old))!==null && is_file($oldPath))@unlink($oldPath);
  }catch(\InvalidArgumentException $e){if(DB::pdo()->inTransaction())DB::pdo()->rollBack();SystemSettings::resetCache();if($new!=='' && ($path=SystemSettings::logoPath($new))!==null)@unlink($path);Util::flash('error',$e->getMessage());Util::go('settings');}
   catch(\Throwable $e){if(DB::pdo()->inTransaction())DB::pdo()->rollBack();SystemSettings::resetCache();if($new!=='' && ($path=SystemSettings::logoPath($new))!==null)@unlink($path);throw $e;}
  Util::flash('success','تم تحديث الشعار بنجاح.');Util::go('settings');
 }
 /** Public, read-only logo proxy. File resides outside the web root and is never executable. */
 public function logo():void {
  $filename=SystemSettings::all()['logo_filename'];$path=SystemSettings::logoPath($filename);
  if($path===null || !is_file($path)){http_response_code(404);exit;}
  $mime=(new \finfo(FILEINFO_MIME_TYPE))->file($path);
  if(!in_array($mime,['image/png','image/jpeg','image/webp'],true)){http_response_code(404);exit;}
  header('Content-Type: '.$mime);header('Content-Disposition: inline; filename="company-logo"');
  header('X-Content-Type-Options: nosniff');header('Cache-Control: private, max-age=3600');
  header('Content-Length: '.filesize($path));readfile($path);exit;
 }
}
