<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/bootstrap.php';

// Isolate presentation from MySQL and keep all tests read-only.
$_SESSION['user']=['role'=>'viewer','name'=>'اختبار','id'=>1];
set_error_handler(static function(int $severity,string $message): never {
    throw new ErrorException($message,0,$severity);
});

function dashboardFixture(array $months): string {
    $alerts=[];
    $stats=['gold21'=>0.0,'silver'=>0.0,'cash'=>0.0,'entries'=>0];
    $rates=['gold21'=>0.0,'silver999'=>0.0,'usd_egp'=>0.0];
    $customers=0;
    $recent=[];
    $top=[];
    $monthly=$months;
    ob_start();
    try { require dirname(__DIR__).'/app/Views/dashboard/index.php';return ob_get_clean(); }
    catch(Throwable $e){ob_end_clean();throw $e;}
}
$empty=dashboardFixture([]);
if(!str_contains($empty,'لا تتوفر تواريخ صالحة') || str_contains($empty,'<progress')){
    throw new RuntimeException('Empty monthly data did not display the correct empty state');
}
$normal=dashboardFixture([['ym'=>'2026-10','transactions'=>3],['ym'=>'2026-11','transactions'=>8]]);
if(!str_contains($normal,'<progress max="8" value="8"') || !str_contains($normal,'<progress max="8" value="3"')){
    throw new RuntimeException('Monthly progress maximum not calculated correctly');
}
$zeros=dashboardFixture([['ym'=>'2026-10','transactions'=>0]]);
if(!str_contains($zeros,'<progress max="1" value="0"')){
    throw new RuntimeException('Zero-transaction monthly data did not use a safe max');
}
restore_error_handler();
echo "PASS: dashboard empty/monthly/zero-value regression tests\n";
