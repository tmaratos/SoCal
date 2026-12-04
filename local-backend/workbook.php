<?php
declare(strict_types=1);
// CLI-only workbook connector. Never expose this file as an HTTP endpoint.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/preflight.php';
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
function jsonFile(string $path): array {
    $raw = file_get_contents($path);
    if ($raw === false) throw new RuntimeException('Cannot read configuration.');
    $x = json_decode(preg_replace('/^\xEF\xBB\xBF/', '', $raw), true, 128, JSON_THROW_ON_ERROR);
    if (!is_array($x)) throw new RuntimeException('Invalid JSON configuration.');
    return $x;
}
function outsideRepo(string $path, bool $file): string {
    $r = realpath($path); $repo = realpath(dirname(__DIR__));
    if (!$r || !$repo || ($file ? !is_file($r) : !is_dir($r))) throw new RuntimeException('Configured storage location is missing.');
    $norm = fn($p) => rtrim(strtolower(str_replace('\\','/',$p)), '/');
    if ($norm($r) === $norm($repo) || str_starts_with($norm($r),$norm($repo).'/')) throw new RuntimeException('Private storage must be outside the repository.');
    return $r;
}
function config(): array {
    $override = getenv('SOCAL_STORAGE_CONFIG');
    $path = $override ?: ((getenv('LOCALAPPDATA') ?: throw new RuntimeException('Set SOCAL_STORAGE_CONFIG to your private storage.json.')).DIRECTORY_SEPARATOR.'SoCalCPManagement'.DIRECTORY_SEPARATOR.'storage.json');
    $c = jsonFile($path);
    if (($c['schemaVersion'] ?? null) !== 1) throw new RuntimeException('Unrecognized configuration schema.');
    $c['workbookPath'] = outsideRepo((string)($c['workbookPath'] ?? ''),true);
    $c['documentsPath'] = outsideRepo((string)($c['documentsPath'] ?? ''),false);
    $c['backupsPath'] = outsideRepo((string)($c['backupsPath'] ?? ''),false);
    if (strtolower(pathinfo($c['workbookPath'], PATHINFO_EXTENSION)) !== 'xlsx') throw new RuntimeException('Only XLSX is supported.');
    if ($c['documentsPath'] === $c['backupsPath'] || dirname($c['workbookPath']) === $c['backupsPath']) throw new RuntimeException('Choose a separate backup folder.');
    if (!is_writable(dirname($c['workbookPath'])) || !is_writable($c['documentsPath']) || !is_writable($c['backupsPath'])) throw new RuntimeException('Configured folders must be writable.');
    return $c;
}
function schema(): array { return jsonFile(dirname(__DIR__).'/templates/workbook-schema.json'); }
function checkedBook(string $path, array $schema) {
    $reader = IOFactory::createReader('Xlsx');
    $book = $reader->load($path);
    foreach ($schema as $name=>$fields) {
        $s = $book->getSheetByName($name);
        if (!$s) throw new RuntimeException('Missing worksheet: '.$name);
        foreach ($fields as $i=>$field) if ($s->getCell(Coordinate::stringFromColumnIndex($i+1).'1')->getValue() !== $field) throw new RuntimeException('Header mismatch: '.$name.' / '.$field);
    }
    if (!$book->getSheetByName('Tax Rates')) throw new RuntimeException('Missing Tax Rates worksheet.');
    return $book;
}
function rowKey($sheet,int $row): string {
    $v = $sheet->getCell('A'.$row)->getValue();
    if (!is_scalar($v) && $v !== null) throw new RuntimeException('Invalid record key.');
    return (string)$v;
}
function records($sheet,array $fields): array {
    $out=[];
    for($r=2;$r<=$sheet->getHighestDataRow();$r++) {
        if(rowKey($sheet,$r)==='') continue;
        $record=[];
        foreach($fields as $i=>$field){$c=$sheet->getCell(Coordinate::stringFromColumnIndex($i+1).$r);$record[$field]=$c->isFormula()?null:$c->getValue();}
        $out[]=$record;
    }
    return $out;
}
function setScalar($s,string $ref,mixed $value): void {
    // Never allow user content to become a spreadsheet formula.
    if ($value===null) {$s->setCellValue($ref,null);return;}
    if (is_bool($value)) {$s->setCellValueExplicit($ref,$value,DataType::TYPE_BOOL);return;}
    if (is_int($value)||is_float($value)) {if(!is_finite((float)$value))throw new RuntimeException('Non-finite number.');$s->setCellValueExplicit($ref,$value,DataType::TYPE_NUMERIC);return;}
    if (!is_string($value)||strlen($value)>32000) throw new RuntimeException('Only bounded scalar cell values allowed.');
    $s->setCellValueExplicit($ref,$value,DataType::TYPE_STRING);
}
function computedFields(string $sheet): array {
    return match($sheet){'Invoices'=>['subtotal','salesTax','total','paid','balance','review'],'Leads'=>['subtotal','salesTax','total'],'Invoice Lines','Estimate Lines'=>['stateRate','localRate','singleRate','localCap','singleUpper','net','stateTax','localTax','singleTax','totalTax','total','review'],default=>[]};
}
function applyFormulas($book,$s,string $name,int $r,bool $new): void {
    if ($name==='Invoice Lines'||$name==='Estimate Lines') {
        // Snapshot each line's rates on creation. Preserve snapshots on subsequent edits.
        $tax=$book->getSheetByName('Tax Rates');
        foreach(['I'=>4,'J'=>5,'K'=>6,'L'=>7,'M'=>8] as $col=>$row){$cell=$s->getCell($col.$r);if($new||$cell->isFormula()||$cell->getValue()===null)setScalar($s,$col.$r,(float)$tax->getCell('B'.$row)->getValue());}
        $f=[
          'N'=>'ROUND(D@*(E@-F@),2)',
          'O'=>'IF(G@="Exempt",0,ROUND(N@*I@,2))',
          'P'=>'IF(G@="Exempt",0,ROUND(IF(G@="Single Article",D@*MIN(E@-F@,L@),N@)*J@,2))',
          'Q'=>'IF(G@="Single Article",ROUND(D@*MAX(0,MIN(E@-F@,M@)-L@)*K@,2),0)',
          'R'=>'SUM(O@:Q@)','S'=>'SUM(N@,R@)',
          'T'=>'IF(OR(B@="",C@="",D@<=0,E@<0,F@<0,F@>E@,AND(G@<>"Service",G@<>"Single Article",G@<>"Exempt"),AND(G@="Exempt",H@="")),"REVIEW","OK")'
        ];
        foreach($f as $col=>$expr)$s->setCellValue($col.$r,'='.str_replace('@',(string)$r,$expr));
    }
    if ($name==='Invoices'||$name==='Leads') {
        $ln=$name==='Invoices'?'Invoice Lines':'Estimate Lines';$dest=$name==='Invoices'?['L','M','N']:['K','L','M'];
        foreach(['N','R','S'] as $i=>$col)$s->setCellValue($dest[$i].$r,"=SUMIF('".$ln."'!\$B\$2:\$B\$100001,A".$r.",'".$ln."'!\$".$col."\$2:\$".$col."\$100001)");
        if($name==='Invoices'){
            $s->setCellValue('O'.$r,'=SUMIFS(Payments!$E$2:$E$100001,Payments!$B$2:$B$100001,A'.$r.',Payments!$G$2:$G$100001,"Posted")');
            $s->setCellValue('P'.$r,'=ROUND(N'.$r.'-O'.$r.',2)');
            $s->setCellValue('Q'.$r,"=IF(OR(COUNTIF('Invoice Lines'!\$B\$2:\$B\$100001,A".$r.")=0,COUNTIFS('Invoice Lines'!\$B\$2:\$B\$100001,A".$r.",'Invoice Lines'!\$T\$2:\$T\$100001,\"REVIEW\")>0),\"REVIEW\",\"OK\")");
        }
    }
}
function upsert($book,string $name,array $fields,array $data): string {
    $key=$fields[0];$id=$data[$key]??null;
    if(!is_string($id)||!preg_match('/^[A-Za-z0-9][A-Za-z0-9_.:-]{0,119}$/D',$id))throw new RuntimeException('A valid string record identifier is required.');
    foreach($data as $k=>$v){if(!in_array($k,$fields,true))throw new RuntimeException('Unknown field: '.$k);if(in_array($k,computedFields($name),true))throw new RuntimeException('Calculated field is not writable: '.$k);}
    $s=$book->getSheetByName($name);$found=null;$free=null;
    for($r=2;$r<=max(2,$s->getHighestDataRow());$r++){ $x=rowKey($s,$r);if($x===$id){if($found!==null)throw new RuntimeException('Duplicate identifier exists.');$found=$r;}if($x===''&&$free===null)$free=$r; }
    $r=$found??$free??($s->getHighestDataRow()+1);if($r>100001)throw new RuntimeException('Workbook capacity exceeded. Migrate or extend the schema first.');
    if($name==='Invoice Lines'||$name==='Estimate Lines'){
        $merged=[];foreach($fields as $i=>$f)$merged[$f]=$s->getCell(Coordinate::stringFromColumnIndex($i+1).$r)->getValue();
        $merged=array_replace($merged,$data);
        $q=$merged['qty']??null;$price=$merged['unitPrice']??null;$discount=$merged['discountPerUnit']??0;$class=$merged['taxClass']??'';
        $link=$name==='Invoice Lines'?'invoice':'estimate';
        if(empty($merged[$link])||empty($merged['description'])||!is_numeric($q)||$q<1||floor((float)$q)!==(float)$q||!is_numeric($price)||!is_numeric($discount)||$price<0||$discount<0||$discount>$price||!in_array($class,['Service','Single Article','Exempt'],true)||($class==='Exempt'&&empty($merged['exemptionRef'])))throw new RuntimeException('Line item requires valid parent, description, quantity, price, discount, tax class and exemption evidence when applicable.');
    }
    foreach($data as $f=>$v){$col=Coordinate::stringFromColumnIndex(array_search($f,$fields,true)+1);setScalar($s,$col.$r,$v);}
    applyFormulas($book,$s,$name,$r,$found===null);
    if($r>201)$s->setAutoFilter('A1:'.Coordinate::stringFromColumnIndex(count($fields)).$s->getHighestDataRow());
    return $id;
}
if (defined('SOCAL_WORKBOOK_LIBRARY')) return;
try{
    socalPreflight();
    require __DIR__.'/vendor/autoload.php';
    $cfg=config();$schema=schema();$path=$cfg['workbookPath'];$cmd=$argv[1]??'status';
    if(!in_array($cmd,['status','read','upsert'],true))throw new RuntimeException('Usage: php workbook.php status | read "Customers" | upsert "Customers" --confirm-write (JSON on stdin)');
    $lock=fopen($path.'.socal.lock','c');if(!$lock||!flock($lock,LOCK_EX|LOCK_NB))throw new RuntimeException('Workbook connector is busy; retry later.');
    try{
        $before=hash_file('sha256',$path);
        if(!$before)throw new RuntimeException('Cannot hash workbook.');
        $book=checkedBook($path,$schema);
        if($cmd==='status'){
            $counts=[];foreach($schema as $name=>$fields)$counts[$name]=count(records($book->getSheetByName($name),$fields));
            echo json_encode(['configured'=>true,'schemaVersion'=>1,'workbookPath'=>$path,'documentsPath'=>$cfg['documentsPath'],'backupsPath'=>$cfg['backupsPath'],'records'=>$counts],JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR).PHP_EOL;
        }else{
            $name=$argv[2]??'';if(!isset($schema[$name]))throw new RuntimeException('Choose a supported worksheet.');
            if($cmd==='read')echo json_encode(records($book->getSheetByName($name),$schema[$name]),JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE).PHP_EOL;
            else {
                if(($argv[3]??'')!=='--confirm-write')throw new RuntimeException('Explicit --confirm-write is required.');
                if(is_file(dirname($path).DIRECTORY_SEPARATOR.'~$'.basename($path)))throw new RuntimeException('Excel appears to have the workbook open. Close Excel first.');
                $raw=stream_get_contents(STDIN,1048577);if(strlen($raw)>1048576)throw new RuntimeException('Input too large.');
                $data=json_decode($raw,true,64,JSON_THROW_ON_ERROR);if(!is_array($data)||array_is_list($data))throw new RuntimeException('Input must be a JSON object.');
                $id=upsert($book,$name,$schema[$name],$data);
                $tmp=tempnam(dirname($path),'.socal-');if($tmp===false)throw new RuntimeException('Cannot create temporary file.');
                try {
                    $writer=new Xlsx($book);$writer->setPreCalculateFormulas(false);$writer->save($tmp);
                    $verified=checkedBook($tmp,$schema);$verified->disconnectWorksheets();
                    clearstatcache(true,$path);if(hash_file('sha256',$path)!==$before)throw new RuntimeException('Workbook changed during write; no replacement made.');
                    $backup=$cfg['backupsPath'].DIRECTORY_SEPARATOR.'SoCal-'.gmdate('Ymd-His').'-'.bin2hex(random_bytes(6)).'.xlsx';
                    if(!copy($path,$backup)||hash_file('sha256',$backup)!==$before)throw new RuntimeException('Backup failed; no replacement made.');
                    clearstatcache(true,$path);if(hash_file('sha256',$path)!==$before)throw new RuntimeException('Workbook changed after backup; no replacement made.');
                    if(!rename($tmp,$path))throw new RuntimeException('Workbook replacement failed (possibly open in Excel). Original remains in place; backup retained.');
                    echo json_encode(['written'=>true,'sheet'=>$name,'id'=>$id,'backup'=>basename($backup)],JSON_THROW_ON_ERROR).PHP_EOL;
                }finally{if(is_file($tmp))unlink($tmp);}
            }
        }
        $book->disconnectWorksheets();
    }finally{flock($lock,LOCK_UN);fclose($lock);}
}catch(Throwable $e){fwrite(STDERR,$e->getMessage().PHP_EOL);exit(1);}
