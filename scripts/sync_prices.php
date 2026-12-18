<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__).'/app/bootstrap.php';
try {echo \App\Services\PriceSync::sync().PHP_EOL;}
catch(\Throwable $e){fwrite(STDERR,'Price sync failed: '.get_class($e).PHP_EOL);exit(1);}
