<?php
declare(strict_types=1);
// Server-side preparation only. This file exposes no payment-creation command or HTTP route.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
function gdUuid(string $id): string {
    if(!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/iD',$id))throw new InvalidArgumentException('Invalid UUID.');
    return $id;
}
function gdDevice(string $id): string {gdUuid(str_starts_with($id,'urn:tid:')?substr($id,8):$id);return $id;}
function gdSaleBody(string $requestId,string $device,int $cents,string $invoiceRef): array {
    gdUuid($requestId);gdDevice($device);
    if($cents<1||$cents>1000000000||!preg_match('/^[A-Za-z0-9_.:-]{1,120}$/D',$invoiceRef))throw new InvalidArgumentException('Invalid amount or invoice reference.');
    return ['paymentRequestId'=>$requestId,'type'=>'SALE','deviceId'=>$device,'amount'=>['amount'=>$cents,'currency'=>'USD','amountType'=>'SIMPLE'],'references'=>[['type'=>'CUSTOM','value'=>$invoiceRef]]];
}
// Read-only, fixed GoDaddy endpoint; never log a raw provider response or bearer token.
function gdRead(string $path,string $pat): array {
    if(!extension_loaded('curl'))throw new RuntimeException('PHP cURL extension is required.');
    if($pat===''||preg_match('/[\r\n]/',$pat))throw new RuntimeException('Missing or invalid server token.');
    $h=curl_init('https://api.godaddy.com/v1/commerce'.$path);
    curl_setopt_array($h,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_CONNECTTIMEOUT=>8,CURLOPT_TIMEOUT=>20,CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$pat,'Accept: application/json'],CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2]);
    try{$raw=curl_exec($h);$status=(int)curl_getinfo($h,CURLINFO_RESPONSE_CODE);if($raw===false||$status!==200)throw new RuntimeException('GoDaddy read failed (HTTP '.$status.'). Check connection, store and token scopes.');$d=json_decode($raw,true,64,JSON_THROW_ON_ERROR);if(!is_array($d))throw new RuntimeException('Unexpected provider response.');return $d;}finally{curl_close($h);}
}
function gdActivatedDevices(array $store): array {
    $out=[];foreach($store['storeDevices']??[] as $d){if(($d['status']??'')!=='ACTIVATED'||empty($d['deviceId'])||empty($d['serialNumber']))continue;try{$id=gdDevice((string)$d['deviceId']);}catch(Throwable){continue;}$out[]=['deviceId'=>$id,'serialNumber'=>(string)$d['serialNumber'],'status'=>'ACTIVATED'];}return $out;
}
function gdSafeRequest(array $r,string $store,string $device,string $requestId,int $expectedCents): array {
    gdUuid($store);gdDevice($device);gdUuid($requestId);
    $amount=$r['amount']??[];$status=$r['status']??'';
    if(($r['paymentRequestId']??'')!==$requestId||($r['storeId']??'')!==$store||($r['deviceId']??'')!==$device||($r['type']??'')!=='SALE'||($amount['currency']??'')!=='USD'||($amount['amount']??null)!==$expectedCents||!in_array($status,['RECEIVED','QUEUED','IN_PROGRESS','COMPLETED','FAILED'],true))throw new RuntimeException('Payment identity or amount mismatch; manual review required.');
    $ids=[];foreach($r['transactionIds']??[] as $id)$ids[]=gdUuid((string)$id);
    return ['paymentRequestId'=>$requestId,'status'=>$status,'amountCents'=>$expectedCents,'transactionIds'=>array_values(array_unique($ids)),'requiresTransactionVerification'=>$status==='COMPLETED'];
}
if(realpath($_SERVER['SCRIPT_FILENAME']??'')===__FILE__){
    try{
        if(($argv[1]??'')!=='discover')throw new RuntimeException('Only the read-only discover command is enabled.');
        $store=gdUuid((string)getenv('GODADDY_STORE_ID'));$pat=(string)getenv('GODADDY_PAT');
        $r=gdRead('/stores/'.rawurlencode($store).'?includeField=storeDevice',$pat);
        if(($r['id']??'')!==$store)throw new RuntimeException('Unexpected store identity.');
        echo json_encode(['storeId'=>$store,'activatedDevices'=>gdActivatedDevices($r)],JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR).PHP_EOL;
    }catch(Throwable $e){fwrite(STDERR,$e->getMessage().PHP_EOL);exit(1);}
}
