<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\{Auth,DB,Util,View};
final class AuditController {
 public function index():void {
  Auth::need('admin');$page=Util::integer($_GET['page']??1);$size=30;$offset=($page-1)*$size;
  $count=(int)DB::scalar('SELECT COUNT(*) FROM audit_events');
  $rows=DB::rows("SELECT a.*,u.name user_name FROM audit_events a LEFT JOIN users u ON u.id=a.user_id ORDER BY a.id DESC LIMIT {$size} OFFSET {$offset}");
  View::render('audit/index',compact('rows','count','page','size')+['title'=>'سجل التدقيق']);
 }
}
