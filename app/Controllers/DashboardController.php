<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\DB;
use App\Core\Ledger;
use App\Core\View;
use App\Core\Auth;
final class DashboardController {
 public function index():void {
  Auth::need('read');
  $stats=Ledger::stats();$rates=Ledger::rates();
  $customers=(int)DB::scalar('SELECT COUNT(*) FROM customers WHERE is_active=1');
  $recent=DB::rows('SELECT e.*,c.name customer_name FROM entries e JOIN customers c ON c.id=e.customer_id WHERE e.voided_at IS NULL ORDER BY e.id DESC LIMIT 7');
  $top=DB::rows('SELECT c.id,c.name,COUNT(e.id) transactions,COALESCE(SUM(e.gold21_delta),0) gold21,COALESCE(SUM(e.silver_delta),0) silver,COALESCE(SUM(e.cash_delta),0) cash FROM customers c LEFT JOIN entries e ON e.customer_id=c.id AND e.voided_at IS NULL WHERE c.is_active=1 GROUP BY c.id,c.name ORDER BY ABS(COALESCE(SUM(e.cash_delta),0)) DESC LIMIT 6');
  $monthly=DB::rows("SELECT DATE_FORMAT(entry_date,'%Y-%m') ym,COUNT(*) transactions FROM entries WHERE entry_date IS NOT NULL AND voided_at IS NULL GROUP BY ym ORDER BY ym DESC LIMIT 9");
  $alerts=[];
  if($rates['gold21']<=0||$rates['silver999']<=0||$rates['usd_egp']<=0)$alerts[]='أسعار التحويل غير مضبوطة.';
  $missingDates=(int)DB::scalar('SELECT COUNT(*) FROM entries WHERE entry_date IS NULL AND voided_at IS NULL');
  if($missingDates>0)$alerts[]="يوجد {$missingDates} حركة مستوردة بتاريخ غير محدد، راجعها عند الحاجة.";
  View::render('dashboard/index',compact('stats','rates','customers','recent','top','monthly','alerts')+['title'=>'لوحة التحكم']);
 }
}
