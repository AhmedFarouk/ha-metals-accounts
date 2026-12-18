<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/bootstrap.php';
use App\Core\Ledger;
$cases=[
 ['21K owed to', ['gold',21,10.25,'owed_to',1234.,'owed_by'],[-10.25,0.,1234.]],
 ['24K owed by',['gold',24,42.,'owed_by',0.,null],[48.,0.,0.]],
 ['silver owed to',['silver',null,12.75,'owed_to',0.,null],[0.,-12.75,0.]],
 ['cash owed to',['none',null,0.,null,567.89,'owed_to'],[0.,0.,-567.89]],
 ['18K conversion',['gold',18,21.,'owed_by',0.,null],[18.,0.,0.]]
];
foreach($cases as [$name,$args,$expected]){$actual=Ledger::derive(...$args);foreach(['gold21_delta','silver_delta','cash_delta'] as $i=>$k){if(abs($actual[$k]-$expected[$i])>1e-7)throw new Exception("{$name}: {$k} mismatch");}echo "PASS {$name}\n";}
try{Ledger::derive('gold',17,20.,'owed_by',0.,null);throw new Exception('invalid karat not rejected');}catch(InvalidArgumentException $e){echo "PASS invalid karat rejected\n";}
