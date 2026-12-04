<?php
declare(strict_types=1);
// Dedicated fictional demo workbook only. Never point at production workbooks.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
define('SOCAL_WORKBOOK_LIBRARY',true);
require __DIR__.'/workbook.php';
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

const DEMO_MARKER = 'SOCAL-LOCAL-DEMO-V1';
function demoPath(): string {
    $raw=getenv('SOCAL_DEMO_WORKBOOK');
    if(!$raw || !preg_match('/^SoCal-Local-Demo[A-Za-z0-9 _-]*\.xlsx$/iD',basename($raw))) throw new RuntimeException('Choose a dedicated SoCal-Local-Demo.xlsx file.');
    $parent=outsideRepo(dirname($raw),false);
    if(!is_writable($parent))throw new RuntimeException('Workbook folder is not writable.');
    $path=$parent.DIRECTORY_SEPARATOR.basename($raw);
    if(is_link($path))throw new RuntimeException('Symbolic links are not supported.');
    return $path;
}
function demoBackupPath(string $path): string {
    $raw=getenv('SOCAL_DEMO_BACKUPS');
    if(!$raw)throw new RuntimeException('Select a separate backup folder.');
    $dir=outsideRepo($raw,false);
    if(!is_writable($dir)||strcasecmp($dir,dirname($path))===0)throw new RuntimeException('Select a separate writable backup folder.');
    return $dir;
}
function marker($book): array {
    $rows=records($book->getSheetByName('Sync State'),['key','value']);
    $values=[];
    foreach($rows as $r){if(isset($values[$r['key']]))throw new RuntimeException('Duplicate snapshot key.');$values[$r['key']]=$r['value'];}
    if(($values['demo-marker']??null)!==DEMO_MARKER)throw new RuntimeException('Not a dedicated local demonstration workbook. Original file untouched.');
    return $values;
}
function readSnapshot($book): ?array {
    $v=marker($book);$n=(int)($v['snapshot-count']??0);
    if(!$n)return null;
    if($n<0||$n>160)throw new RuntimeException('Snapshot size is invalid.');
    $b64='';for($i=0;$i<$n;$i++){ $k=sprintf('snapshot-%05d',$i);if(!isset($v[$k]))throw new RuntimeException('Snapshot incomplete.');$b64.=(string)$v[$k];}
    $json=base64_decode($b64,true);
    if($json===false||strlen($json)>2500000||!hash_equals((string)($v['snapshot-sha256']??''),hash('sha256',$json)))throw new RuntimeException('Snapshot integrity check failed.');
    $data=json_decode($json,true,96,JSON_THROW_ON_ERROR);
    if(!is_array($data))throw new RuntimeException('Snapshot is invalid.');
    return $data;
}
function validateDemo(array $data): void {
    foreach(['customers','vehicles','jobs','leads','invoices','documents','messages','services','seasonalRates','messageTemplates'] as $k){
        if(!isset($data[$k])||!is_array($data[$k])||!array_is_list($data[$k])||count($data[$k])>2000)throw new RuntimeException('Invalid or oversized collection: '.$k);
    }
    foreach($data['customers'] as $c){
        if(!is_array($c)||!preg_match('/^[^@\s]+@example\.(com|net|org)$/iD',(string)($c['email']??''))||!preg_match('/^\d{10}$/D',$digits=preg_replace('/\D/','',(string)($c['phone']??'')))||!preg_match('/^\d{3}55501\d{2}$/D',$digits))throw new RuntimeException('Use fictional example.com contacts and 555-01xx phone numbers in the local demo.');
    }
}
function putRows($book,array $schema,string $name,array $rows): void {
    if(count($rows)>2000)throw new RuntimeException('Demo sheet row limit exceeded.');
    $sheet=$book->getSheetByName($name);$fields=$schema[$name];$seen=[];$r=2;
    foreach($rows as $record){
        if(!is_array($record))throw new RuntimeException('Invalid worksheet record.');
        $id=(string)($record[$fields[0]]??'');
        if($id===''||strlen($id)>180||isset($seen[$id]))throw new RuntimeException('Missing or duplicate record key in '.$name);
        $seen[$id]=true;
        foreach($fields as $i=>$f){
            if(!array_key_exists($f,$record)||in_array($f,computedFields($name),true))continue;
            $val=$record[$f];
            if(is_array($val))$val=json_encode($val,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
            setScalar($sheet,Coordinate::stringFromColumnIndex($i+1).$r,$val);
        }
        applyFormulas($book,$sheet,$name,$r,true);
        if(in_array($name,['Invoice Lines','Estimate Lines'],true)){
            // Preserve transaction-specific rate snapshots, not today's edited default.
            foreach(['stateRate'=>'I','localRate'=>'J','singleRate'=>'K','localCap'=>'L','singleUpper'=>'M'] as $k=>$col){
                if(isset($record[$k])&&is_numeric($record[$k]))setScalar($sheet,$col.$r,(float)$record[$k]);
            }
        }
        $r++;
    }
    $sheet->setAutoFilter('A1:'.Coordinate::stringFromColumnIndex(count($fields)).max(201,$r-1));
}
function snapshotRows(?array $data): array {
    $rows=[['key'=>'demo-marker','value'=>DEMO_MARKER]];
    if($data===null){$rows[]=['key'=>'snapshot-count','value'=>0];return $rows;}
    $json=json_encode($data,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
    if(strlen($json)>2500000)throw new RuntimeException('Snapshot too large.');
    $chunks=str_split(base64_encode($json),24000);
    $rows[]=['key'=>'snapshot-count','value'=>count($chunks)];
    $rows[]=['key'=>'snapshot-sha256','value'=>hash('sha256',$json)];
    foreach($chunks as $i=>$v)$rows[]=['key'=>sprintf('snapshot-%05d',$i),'value'=>$v];
    return $rows;
}
function fillDemo($book,array $schema,array $d): void {
    $tax=$book->getSheetByName('Tax Rates');
    foreach(['stateRate'=>4,'localRate'=>5,'singleRate'=>6,'localCap'=>7,'singleUpper'=>8] as $key=>$row)if(isset($d['taxSettings'][$key])&&is_numeric($d['taxSettings'][$key]))setScalar($tax,'B'.$row,(float)$d['taxSettings'][$key]);
    $map=['Customers'=>'customers','Vehicles'=>'vehicles','Jobs'=>'jobs','Leads'=>'leads','Invoices'=>'invoices','Documents'=>'documents','Messages'=>'messages','Services'=>'services','Inventory'=>'inventory','Staff'=>'staff','Warranties'=>'warranties','Seasonal Rates'=>'seasonalRates','Message Templates'=>'messageTemplates','Audit Log'=>'auditLog','Sync Outbox'=>'syncOutbox'];
    foreach($map as $name=>$key)putRows($book,$schema,$name,$d[$key]??[]);
    $payments=$d['payments']??[];
    foreach(['Leads'=>'Estimate Lines','Invoices'=>'Invoice Lines'] as $name=>$lineName){
        $isInvoice=$name==='Invoices';$parent=$isInvoice?'invoice':'estimate';$key=$isInvoice?'invoiceLines':'estimateLines';$lines=$d[$key]??[];
        foreach($d[$isInvoice?'invoices':'leads'] as $item){
            $id=(string)$item['id'];$found=false;
            foreach($lines as $line)if(($line[$parent]??'')===$id){$found=true;break;}
            if(!$found){
                $line=['id'=>'line-'.hash('sha256',$parent.':'.$id),$parent=>$id,'description'=>$item['service']??'Service','qty'=>$item['qty']??1,'unitPrice'=>$item['unitPrice']??$item['amount']??0,'discountPerUnit'=>$item['discountPerUnit']??0,'taxClass'=>$item['taxClass']??'Service','exemptionRef'=>$item['exemptionRef']??''];
                foreach(['stateRate','localRate','singleRate','localCap','singleUpper'] as $r)if(isset($item[$r]))$line[$r]=$item[$r];
                $lines[]=$line;
            }
            if($isInvoice){$found=false;foreach($payments as $p)if(($p['invoice']??'')===$id){$found=true;break;}
                $paid=(float)($item['paid']??0);
                if(!$found&&$paid>0)$payments[]=['id'=>'pay-'.hash('sha256',$id),'invoice'=>$id,'customer'=>$item['customer']??'','amount'=>$paid,'method'=>'Other','status'=>'Posted','notes'=>'Demo payment snapshot'];
            }
        }
        putRows($book,$schema,$lineName,$lines);
    }
    putRows($book,$schema,'Payments',$payments);
    $holds=$d['outlookDemo']['holds']??[];
    foreach($holds as &$hold)if(isset($d['calendarAnchor'],$hold['day'])){$date=new DateTimeImmutable($d['calendarAnchor']);$hold['appointmentDate']=$date->modify(sprintf('%+d days',(int)$hold['day']))->format('Y-m-d');}
    unset($hold);
    putRows($book,$schema,'Calendar Holds',$holds);
    $links=[];
    foreach(['outlookDemo'=>'Outlook demo','googleDemo'=>'Google demo'] as $key=>$provider)foreach($d[$key]['links']??[] as $id=>$link)$links[]=['id'=>hash('sha256',$provider.':'.$id),'localRecordId'=>$id,'provider'=>$provider,'remoteId'=>$link['remoteId']??'','lastSync'=>$d[$key]['lastSync']??'','status'=>'Simulated','baseSnapshot'=>$link['base']??[]];
    putRows($book,$schema,'Calendar Links',$links);
    putRows($book,$schema,'Sync State',snapshotRows($d));
}
function writeBook($book,array $schema,string $path,?string $before,?string $backupDir): string {
    $tmp=tempnam(dirname($path),'.socal-demo-');if($tmp===false)throw new RuntimeException('Cannot create temporary workbook.');
    try{
        $writer=new Xlsx($book);$writer->setPreCalculateFormulas(false);$writer->save($tmp);
        $check=checkedBook($tmp,$schema);readSnapshot($check);$check->disconnectWorksheets();
        clearstatcache(true,$path);
        if($before===null){
            if(file_exists($path))throw new RuntimeException('File already exists; no overwrite.');
            if(!rename($tmp,$path))throw new RuntimeException('Could not create workbook.');
        }else{
            if(is_file(dirname($path).DIRECTORY_SEPARATOR.'~$'.basename($path)))throw new RuntimeException('Close the workbook in Excel before saving.');
            if(!hash_equals($before,(string)hash_file('sha256',$path)))throw new RuntimeException('Workbook changed externally; no overwrite.');
            $backup=$backupDir.DIRECTORY_SEPARATOR.'SoCal-Demo-'.gmdate('Ymd-His').'-'.bin2hex(random_bytes(5)).'.xlsx';
            if(!copy($path,$backup)||!hash_equals($before,(string)hash_file('sha256',$backup)))throw new RuntimeException('Backup failed; no overwrite.');
            clearstatcache(true,$path);
            if(!hash_equals($before,(string)hash_file('sha256',$path)))throw new RuntimeException('Workbook changed after backup; no overwrite.');
            if(!rename($tmp,$path))throw new RuntimeException('Workbook replacement failed; original and backup retained.');
        }
        clearstatcache(true,$path);
        $hash=hash_file('sha256',$path);if(!$hash)throw new RuntimeException('Cannot verify saved workbook.');
        return $hash;
    }finally{if(is_file($tmp))unlink($tmp);}
}
try{
    socalPreflight();require __DIR__.'/vendor/autoload.php';
    $path=demoPath();$backupDir=demoBackupPath($path);$schema=schema();$cmd=$argv[1]??'load';
    $lock=fopen($path.'.socal-demo.lock','c');if(!$lock||!flock($lock,LOCK_EX|LOCK_NB))throw new RuntimeException('Workbook is busy; retry.');
    try{
        if($cmd==='init'){
            if(file_exists($path))throw new RuntimeException('Existing file will not be overwritten.');
            $book=checkedBook(dirname(__DIR__).'/templates/SoCal_Master_Workbook.xlsx',$schema);
            putRows($book,$schema,'Sync State',snapshotRows(null));
            $revision=writeBook($book,$schema,$path,null,null);$book->disconnectWorksheets();
            echo json_encode(['revision'=>$revision,'created'=>true],JSON_THROW_ON_ERROR);
        }elseif(in_array($cmd,['load','save'],true)){
            if(!is_file($path))throw new RuntimeException('Demo workbook is missing.');
            $revision=hash_file('sha256',$path);if(!$revision)throw new RuntimeException('Cannot verify workbook.');
            $book=checkedBook($path,$schema);$data=readSnapshot($book);$book->disconnectWorksheets();
            if($cmd==='load'){
                echo json_encode(['revision'=>$revision,'data'=>$data,'filename'=>basename($path)],JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
            }else{
                $input=stream_get_contents(STDIN,3000001);if(strlen($input)>3000000)throw new RuntimeException('Request too large.');
                $payload=json_decode($input,true,96,JSON_THROW_ON_ERROR);
                if(!is_array($payload)||!is_string($payload['revision']??null)||!hash_equals($revision,$payload['revision']))throw new RuntimeException('Workbook revision changed. Recover or export pending edits; no overwrite.');
                if(!is_array($payload['data']??null))throw new RuntimeException('Missing snapshot.');
                validateDemo($payload['data']);
                $book=checkedBook(dirname(__DIR__).'/templates/SoCal_Master_Workbook.xlsx',$schema);
                fillDemo($book,$schema,$payload['data']);
                $revision=writeBook($book,$schema,$path,$revision,$backupDir);$book->disconnectWorksheets();
                echo json_encode(['revision'=>$revision,'saved'=>true,'filename'=>basename($path)],JSON_THROW_ON_ERROR);
            }
        }else throw new RuntimeException('Unsupported demo command.');
    }finally{flock($lock,LOCK_UN);fclose($lock);}
}catch(Throwable $e){fwrite(STDERR,$e->getMessage().PHP_EOL);exit(1);}
