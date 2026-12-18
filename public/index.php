<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/bootstrap.php';
use App\Core\{Auth,Util};
use App\Controllers\{AuthController,DashboardController,CustomerController,EntryController,ReportController,SettingsController,UserController,AuditController,ProfileController,PriceController};

$method=strtoupper($_SERVER['REQUEST_METHOD']??'GET');
$path=parse_url($_SERVER['REQUEST_URI']??'/',PHP_URL_PATH)?:'/';
$base=rtrim(\App\Core\Env::get('APP_BASE_PATH'),'/');
if($base!=='' && ($path===$base || str_starts_with($path,$base.'/')))$path=substr($path,strlen($base))?:'/';
$path='/'.trim($path,'/');
if($path==='/' && $method==='GET')Util::go('dashboard');
// Array of literal regex patterns; no arbitrary controller/method dispatch from request values.
$routes=[
 ['GET','#^/login$#',static fn()=> (new AuthController())->form()],
 ['POST','#^/login$#',static fn()=> (new AuthController())->login()],
 ['POST','#^/logout$#',static fn()=> (new AuthController())->logout()],
 ['POST','#^/preferences$#',static function():void {
    Auth::requireLogin();Util::validCsrf();
    if(in_array($_POST['mode']??'',['light','dark'],true))$_SESSION['theme']=$_POST['mode'];
    if(in_array($_POST['lang']??'',['ar','en'],true))$_SESSION['lang']=$_POST['lang'];
    $return=(string)($_POST['return_to']??'');
    if(str_starts_with($return,'/') && !str_starts_with($return,'//') && !str_contains($return,"\r") && !str_contains($return,"\n") && !str_contains($return, '\\')){
      header('Location: '.$return,true,303);exit;
    }
    Util::go('dashboard');
 }],
 ['GET','#^/profile$#',static fn()=>(new ProfileController())->show()],
 ['POST','#^/profile/password$#',static fn()=>(new ProfileController())->password()],
 ['POST','#^/users/(\d+)/role$#',static fn($id)=>(new UserController())->role((int)$id)],
 ['GET','#^/dashboard$#',static fn()=>(new DashboardController())->index()],
 ['GET','#^/customers$#',static fn()=>(new CustomerController())->index()],
 ['GET','#^/customers/create$#',static fn()=>(new CustomerController())->create()],
 ['POST','#^/customers$#',static fn()=>(new CustomerController())->store()],
 ['GET','#^/customers/(\d+)/statement\.csv$#',static fn($id)=>(new CustomerController())->statement((int)$id)],
 ['GET','#^/customers/(\d+)/edit$#',static fn($id)=>(new CustomerController())->edit((int)$id)],
 ['POST','#^/customers/(\d+)/update$#',static fn($id)=>(new CustomerController())->update((int)$id)],
 ['POST','#^/customers/(\d+)/archive$#',static fn($id)=>(new CustomerController())->archive((int)$id)],
 ['POST','#^/customers/(\d+)/restore$#',static fn($id)=>(new CustomerController())->restore((int)$id)],
 ['GET','#^/customers/(\d+)$#',static fn($id)=>(new CustomerController())->show((int)$id)],
 ['GET','#^/entries$#',static fn()=>(new EntryController())->index()],
 ['GET','#^/entries/create$#',static fn()=>(new EntryController())->create()],
 ['POST','#^/entries$#',static fn()=>(new EntryController())->store()],
 ['GET','#^/entries/(\d+)/edit$#',static fn($id)=>(new EntryController())->edit((int)$id)],
 ['POST','#^/entries/(\d+)/update$#',static fn($id)=>(new EntryController())->update((int)$id)],
 ['POST','#^/entries/(\d+)/void$#',static fn($id)=>(new EntryController())->void((int)$id)],
 ['GET','#^/reports$#',static fn()=>(new ReportController())->index()],
 ['GET','#^/reports/export\.csv$#',static fn()=>(new ReportController())->export()],
 ['GET','#^/reports/customer/(\d+)$#',static fn($id)=>(new ReportController())->customer((int)$id)],
 ['GET','#^/reports/customer/(\d+)/export\.csv$#',static fn($id)=>(new ReportController())->customerExport((int)$id)],
 ['GET','#^/settings$#',static fn()=>(new SettingsController())->index()],
 ['POST','#^/settings$#',static fn()=>(new SettingsController())->save()],
 ['POST','#^/settings/price-api$#',static fn()=>(new PriceController())->configure()],
 ['POST','#^/prices/refresh$#',static fn()=>(new PriceController())->refresh()],
 ['POST','#^/settings/profile$#',static fn()=>(new SettingsController())->saveProfile()],
 ['POST','#^/settings/logo$#',static fn()=>(new SettingsController())->uploadLogo()],
 ['GET','#^/brand/logo$#',static fn()=>(new SettingsController())->logo()],
 ['GET','#^/users$#',static fn()=>(new UserController())->index()],
 ['POST','#^/users$#',static fn()=>(new UserController())->store()],
 ['POST','#^/users/(\d+)/toggle$#',static fn($id)=>(new UserController())->toggle((int)$id)],
 ['GET','#^/audit$#',static fn()=>(new AuditController())->index()]
];
try{
 foreach($routes as [$verb,$pattern,$fn]){
   if(preg_match($pattern,$path,$matches) && $verb===$method){array_shift($matches);$fn(...$matches);exit;}
 }
 Util::abort(404,'الصفحة غير موجودة.');
}catch(\Throwable $e){
 error_log('[ELBIADY ACC] '.get_class($e).' at '.basename($e->getFile()).':'.$e->getLine().($e instanceof \PDOException?' sqlstate='.$e->getCode().' errno='.(int)($e->errorInfo[1]??0):''));
 if(\App\Core\Env::get('APP_DEBUG','false')==='true' && \App\Core\Env::get('APP_ENV')!=='production'){
    Util::abort(500,'خطأ داخلي: '.$e->getMessage());
 }
 Util::abort(500,'حدث خطأ داخلي. راجع سجلات الخادم دون كشف تفاصيل النظام.');
}
