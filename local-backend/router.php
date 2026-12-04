<?php
declare(strict_types=1);
// Local-only demonstration. Serve only explicit static assets, never repository files or PHP.
if(PHP_SAPI!=='cli-server'){http_response_code(404);exit;}
$host='127.0.0.1:8765';$origin='http://'.$host;
if(($_SERVER['HTTP_HOST']??'')!==$host||!in_array($_SERVER['REMOTE_ADDR']??'', ['127.0.0.1','::1'],true)){http_response_code(403);exit;}
header('X-Content-Type-Options: nosniff');header('Referrer-Policy: no-referrer');header('Cross-Origin-Resource-Policy: same-origin');header('Cache-Control: no-store');header('X-Frame-Options: SAMEORIGIN');
$token=getenv('SOCAL_DEMO_TOKEN');if(!$token||!preg_match('/^[a-f0-9]{64}$/D',$token)){http_response_code(503);echo 'Start the local demo with its launcher.';exit;}
$path=parse_url($_SERVER['REQUEST_URI']??'/',PHP_URL_PATH);$method=$_SERVER['REQUEST_METHOD']??'GET';
if($path==='/local-api'){
    header('Content-Type: application/json; charset=utf-8');
    if($method!=='POST'||($_SERVER['HTTP_ORIGIN']??'')!==$origin||!hash_equals($token,$_SERVER['HTTP_X_SOCAL_TOKEN']??'')||!str_starts_with(strtolower($_SERVER['CONTENT_TYPE']??''),'application/json')){http_response_code(403);echo '{"error":"Unauthorized local request"}';exit;}
    $input=file_get_contents('php://input',false,null,0,3000001);
    if($input===false||strlen($input)>3000000){http_response_code(413);echo '{"error":"Request too large"}';exit;}
    try{
        $req=json_decode($input,true,96,JSON_THROW_ON_ERROR);
        $op=$req['op']??'';if(!in_array($op,['load','save'],true))throw new RuntimeException('Unsupported operation.');
        $proc=proc_open([PHP_BINARY,__DIR__.'/demo-storage.php',$op],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes,__DIR__,null,['bypass_shell'=>true]);
        if(!is_resource($proc))throw new RuntimeException('Cannot start workbook process.');
        $offset=0;while($offset<strlen($input)){$n=fwrite($pipes[0],substr($input,$offset,65536));if(!$n)break;$offset+=$n;}fclose($pipes[0]);
        $out=stream_get_contents($pipes[1]);fclose($pipes[1]);$err=stream_get_contents($pipes[2]);fclose($pipes[2]);$code=proc_close($proc);
        if($code!==0||$offset!==strlen($input))throw new RuntimeException(trim($err?:'Workbook operation failed.'));
        json_decode($out,true,96,JSON_THROW_ON_ERROR);echo $out;
    }catch(Throwable $e){http_response_code(409);echo json_encode(['error'=>substr($e->getMessage(),0,500)],JSON_THROW_ON_ERROR);}
    exit;
}
if($method!=='GET'&&$method!=='HEAD'){http_response_code(405);exit;}
$root=dirname(__DIR__);
$types=['/index.html'=>'text/html','/'=>'text/html','/theme.js'=>'application/javascript','/styles.css'=>'text/css','/visual.css'=>'text/css','/premium.css'=>'text/css','/demo-data.js'=>'application/javascript','/search-core.js'=>'application/javascript','/shop-tools.js'=>'application/javascript','/dashboard.js'=>'application/javascript','/calendar-sync.js'=>'application/javascript','/operations-core.js'=>'application/javascript','/local-demo.js'=>'application/javascript','/payments-core.js'=>'application/javascript','/app.js'=>'application/javascript','/hero-approved.webp'=>'image/webp','/hero-automotive.svg'=>'image/svg+xml','/verse.html'=>'text/html','/templates/SoCal_Master_Workbook.xlsx'=>'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'];
if(!isset($types[$path])){http_response_code(404);exit;}
header('Content-Type: '.$types[$path].(str_starts_with($types[$path],'text/')?'; charset=utf-8':''));
if($path==='/'||$path==='/index.html'){
    header('X-Frame-Options: DENY');header("Content-Security-Policy: frame-ancestors 'none'");
    if($method==='GET')echo str_replace('<head>','<head><meta name="socal-local-demo-token" content="'.$token.'">',file_get_contents($root.'/index.html'));
}else if($method==='GET')readfile($root.$path);
