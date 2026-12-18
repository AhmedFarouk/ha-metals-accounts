<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\{Auth,Ledger,Util,View,DB};
use App\Models\{Customer,FinancialReport,SystemSettings};
use InvalidArgumentException;
final class ReportController {
 private static function filters():array {
  try{return FinancialReport::filters($_GET);}catch(InvalidArgumentException $e){Util::flash('error',$e->getMessage());Util::go('reports');}
 }
 public function index():void {
  Auth::need('read');$f=self::filters();$report=FinancialReport::summary($f);
  $rows=$report['rows'];$totals=$report['totals'];$rates=Ledger::rates();$profile=SystemSettings::all();
  $customerOptions=DB::rows('SELECT id,name,account_code,is_active FROM customers ORDER BY name ASC');
  View::render('reports/index',compact('f','rows','totals','rates','profile','customerOptions')+['title'=>'التقرير الإجمالي للعملاء']);
 }
 public function export():void {
  Auth::need('read');$f=self::filters();$report=FinancialReport::summary($f);
  $out=[];
  foreach($report['rows'] as $r)$out[]=[$r['account_code'],$r['name'],$r['phone'],(int)$r['is_active']?'نشط':'مؤرشف',$r['movements'],
    $r['open_gold'],$r['period_gold'],$r['close_gold'],$r['open_silver'],$r['period_silver'],$r['close_silver'],
    $r['open_cash'],$r['period_cash'],$r['close_cash']];
  $t=$report['totals'];$out[]=['الإجمالي','','','',$t['movements'],$t['open_gold'],$t['period_gold'],$t['close_gold'],
   $t['open_silver'],$t['period_silver'],$t['close_silver'],$t['open_cash'],$t['period_cash'],$t['close_cash']];
  Util::csv('customers-summary-'.date('Ymd').'.csv',[
   'كود الحساب','العميل','الهاتف','الحالة','حركات الفترة','ذهب افتتاحي ع21','حركة الذهب ع21','ذهب ختامي ع21',
   'فضة افتتاحية','حركة الفضة','فضة ختامية','نقدية افتتاحية','حركة النقدية','نقدية ختامية'],$out);
 }
 public function customer(int $id):void {
  Auth::need('read');$customer=Customer::find($id);if(!$customer)Util::abort(404,'العميل غير موجود.');
  $f=self::filters();$report=FinancialReport::statement($id,$f);$profile=SystemSettings::all();
  View::render('reports/customer',compact('customer','f','report','profile')+['title'=>'كشف حساب '.$customer['name']]);
 }
 public function customerExport(int $id):void {
  Auth::need('read');$customer=Customer::find($id);if(!$customer)Util::abort(404,'العميل غير موجود.');
  $f=self::filters();[$sql,$params]=FinancialReport::statementSQL($id,$f,false);
  $opening=FinancialReport::actualBalances($id,$f);
  // Stream rows, prevent spreadsheet formula injection; avoid loading large statements into RAM.
  header('Content-Type: text/csv; charset=utf-8');header('Content-Disposition: attachment; filename="customer-'.$id.'-statement.csv"');header('Cache-Control: private, no-store');
  $stream=fopen('php://output','wb');fwrite($stream,"\xEF\xBB\xBF");
  $header=['التاريخ','البيان','المعدن','العيار','الوزن الأصلي','اتجاه الوزن','النقدية الأصلية','اتجاه النقدية','ذهب 21 وفق الفلتر','فضة وفق الفلتر','نقدية وفق الفلتر','ملاحظات الوزن','ملاحظات النقدية'];
  fputcsv($stream,$header,',','"','');
  fputcsv($stream,['رصيد أول المدة','','','','','','','',''.$opening['open_gold'],''.$opening['open_silver'],''.$opening['open_cash'],'',''],',','"','');
  $statement=DB::pdo()->prepare($sql);$statement->execute($params);
  $sum=['gold'=>0.0,'silver'=>0.0,'cash'=>0.0];
  while(($r=$statement->fetch(\PDO::FETCH_ASSOC))!==false){
   foreach(['gold','silver','cash'] as $k)$sum[$k]+=(float)$r['filtered_'.$k];
   $row=[$r['entry_date']??($r['date_raw']??''),$r['description'],$r['metal'],$r['karat'],$r['weight'],$r['weight_direction'],
    $r['cash_amount'],$r['cash_direction'],$r['filtered_gold'],$r['filtered_silver'],$r['filtered_cash'],$r['weight_notes'],$r['cash_notes']];
   fputcsv($stream,array_map([Util::class,'csvCell'],$row),',','"','');
  }
  fputcsv($stream,['حركة الفترة حسب الفلتر','','','','','','','',$sum['gold'],$sum['silver'],$sum['cash'],'',''],',','"','');
  fputcsv($stream,['الرصيد الفعلي آخر المدة','','','','','','','',$opening['close_gold'],$opening['close_silver'],$opening['close_cash'],'',''],',','"','');
  fclose($stream);exit;
 }
}
