<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(403);exit('Forbidden');}
require dirname(__DIR__).'/app/bootstrap.php';
require __DIR__.'/import_library.php';
try{
 $summary=\App\Importer\ExcelMigration::verifySource();
 echo "OK — Excel source matched: ".json_encode($summary,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT)."\n";
 if(in_array('--database',$argv,true)){
   $stats=\App\Core\Ledger::stats();echo "Database totals: ".json_encode($stats)."\n";
   foreach(['gold21'=>'gold21','silver'=>'silver','cash'=>'cash'] as $s=>$t){if(abs((float)$stats[$s]-(float)$summary['totals'][$t])>0.000001)throw new RuntimeException('Database mismatch '.$s);}
   echo "OK — DB balances match Excel snapshot.\n";
 }
}catch(Throwable $e){fwrite(STDERR,"ERROR: {$e->getMessage()}\n");exit(1);}
