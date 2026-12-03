<?php
// Local development router; not a production web server.
date_default_timezone_set('Asia/Jakarta');
foreach(['Repository','Service','Http'] as $f)require __DIR__.'/app/Kreka/'.$f.'.php';
use App\Kreka\Http;
$path=parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH);$method=$_SERVER['REQUEST_METHOD'];
header('Cache-Control: no-store');header('X-Content-Type-Options: nosniff');header('Referrer-Policy: same-origin');
if(preg_match('~^/api/v1/(state|login|logout|health|products|orders|ai-studio)$~D',$path,$m)){[$status,$data]=Http::api($m[1],$method,file_get_contents('php://input'),$_GET['scope']??'customer');http_response_code($status);header('Content-Type: application/json; charset=utf-8');echo json_encode($data,JSON_UNESCAPED_UNICODE);return;}
$root=dirname(__DIR__).'/frontend';
if($path==='/'||$path==='/index.html'){$name='index.html';Http::session();}
elseif($path==='/admin'||$path==='/admin.html'){$name=Http::auth()?'admin.html':'login.html';}
elseif(preg_match('~^/(store\.js|assets/(logo|p[1-6])\.jpg)$~D',$path))$name=ltrim($path,'/');
else{http_response_code(404);echo 'Not found';return;}
$type=['html'=>'text/html; charset=utf-8','js'=>'application/javascript; charset=utf-8','jpg'=>'image/jpeg'];header('Content-Type: '.$type[pathinfo($name,PATHINFO_EXTENSION)]);readfile($root.'/'.$name);
