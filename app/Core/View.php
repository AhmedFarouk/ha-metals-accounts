<?php
declare(strict_types=1);
namespace App\Core;

/** Render the complete response before sending any HTML to the client. */
final class View {
    public static function render(string $template, array $data=[]): void {
        extract($data, EXTR_SKIP);
        $currentView=__DIR__.'/../Views/'.$template.'.php';
        if (!is_file($currentView)) Util::abort(500, 'القالب غير متاح.');
        $flash=Util::takeFlash();

        // Do not send partial markup if a view throws midway through rendering:
        // the router can still set a proper 500 status and render its error page.
        $initialBufferLevel=ob_get_level();
        ob_start();
        try {
            require __DIR__.'/../Views/layouts/main.php';
            $html=ob_get_clean();
        } catch (\Throwable $e) {
            while (ob_get_level()>$initialBufferLevel) {
                ob_end_clean();
            }
            throw $e;
        }
        echo $html;
    }
}
