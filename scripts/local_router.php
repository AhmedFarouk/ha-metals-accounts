<?php
// Local smoke-test only: APP_BASE_PATH=/acc when running PHP built-in server.
$path=parse_url($_SERVER['REQUEST_URI']??'/',PHP_URL_PATH);
if(!str_starts_with($path,'/acc')){http_response_code(404);exit('Not Found');}
if(preg_match('#^/acc/assets/([a-z0-9._-]+)$#i',$path,$m)){
 $p=dirname(__DIR__).'/public/assets/'.$m[1];
 if(is_file($p)){header('Content-Type: '.(str_ends_with($m[1],'.css')?'text/css':'application/javascript'));readfile($p);exit;}
}
if(preg_match('#^/acc/(app|database|storage|scripts|tests|docs|archive|config|vendor|public)(/|$)#i',$path)){
 http_response_code(403);exit('Forbidden');
}
require dirname(__DIR__).'/index.php';
