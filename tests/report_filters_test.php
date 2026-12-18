<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/bootstrap.php';
use App\Models\FinancialReport;
$cases=[
 ['from'=>'2026-01-01','to'=>'2026-12-31','asset'=>'gold','direction'=>'owed_to','status'=>'all','sort'=>'cash'],
 ['asset'=>'silver','direction'=>'owed_by','q'=>'العميل','only_activity'=>'1'],
 ['asset'=>'cash','from'=>'2026-04-30'],
 ['to'=>'2026-11-09','direction'=>'all'],
 [],
];
foreach($cases as $case){
 $f=FinancialReport::filters($case);
 foreach([FinancialReport::summarySQL($f),FinancialReport::statementSQL(9,$f),FinancialReport::statementSQL(9,$f,false)] as [$sql,$params]){
  if(substr_count($sql,'?')!==count($params))throw new RuntimeException('SQL placeholders do not match parameters');
  if(str_contains($sql,'DROP TABLE'))throw new RuntimeException('Unsafe SQL');
 }
 [$where,$params,$c]=FinancialReport::statementWhere(9,$f);
 if(substr_count($where,'?')!==count($params))throw new RuntimeException('Statement WHERE placeholders mismatch');
}
foreach([['from'=>'2026-02-30'],['from'=>'2026-11-10','to'=>'2026-11-09']] as $case){
 try{FinancialReport::filters($case);throw new RuntimeException('Invalid date accepted');}
 catch(InvalidArgumentException $expected){}
}
$f=FinancialReport::filters(['asset'=>'gold','direction'=>'owed_to']);
[$sql,$params]=FinancialReport::statementSQL(1,$f,false);
if(!str_contains($sql,"e.weight_direction='owed_to'")||!str_contains($sql,'0=1'))throw new RuntimeException('Asset direction filtering missing');
echo "Report filter validation / parameterized SQL / account-level classification: PASS\n";
