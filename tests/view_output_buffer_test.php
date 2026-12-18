<?php
declare(strict_types=1);

namespace App\Models {
    // Avoid MySQL; only the fixture's layout identity fields are required.
    final class SystemSettings {
        public static function all(): array {
            return ['system_name_en'=>'Test','system_name_ar'=>'اختبار','logo_filename'=>'','system_description'=>'QA','phone'=>''];
        }
    }
}
namespace App\Services {
    final class PriceSync {public static function snapshot(): array {return ['enabled'=>false,'interval'=>60,'status'=>'pending','items'=>array_fill_keys(['gold21','silver999','usd_egp'],['value'=>null,'state'=>'saved','updated'=>null])];}}
}
namespace {
    require dirname(__DIR__).'/app/bootstrap.php';
    $_SESSION['user']=['role'=>'viewer','name'=>'اختبار','id'=>1];
    $_SERVER['REQUEST_URI']='/acc/dashboard';
    $fixture=dirname(__DIR__).'/app/Views/_qa_late_failure_test.php';
    if(file_exists($fixture))throw new \RuntimeException('QA fixture already exists; refusing to overwrite');
    file_put_contents($fixture, '<?php echo "PARTIAL-HTML-MUST-NOT-ESCAPE"; throw new \\RuntimeException("QA-INTENTIONAL");');
    $before=ob_get_level();
    try {
        try {
            \App\Core\View::render('_qa_late_failure_test',['title'=>'QA']);
            throw new \RuntimeException('Expected the fixture to throw');
        } catch (\RuntimeException $e) {
            if($e->getMessage()!=='QA-INTENTIONAL')throw $e;
        }
        if(ob_get_level()!==$before)throw new \RuntimeException('View left an output buffer open');
        if(headers_sent())throw new \RuntimeException('View sent partial output before exception handler');
        http_response_code(500);
        if(http_response_code()!==500)throw new \RuntimeException('Cannot set 500 status after view exception');
    } finally {
        unlink($fixture);
    }
    echo "PASS: late view exceptions emit no partial HTML; HTTP 500 remains settable\n";
}
