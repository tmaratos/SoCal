# Local fictional demo only. Requires current security-patched PHP, Composer dependencies, and the full repository.
# Does not open a firewall port, change DNS, connect Outlook/Google, or open a real workbook.
$ErrorActionPreference='Stop'
Add-Type -AssemblyName System.Windows.Forms
$repo=[IO.Path]::GetFullPath((Join-Path $PSScriptRoot '..')).TrimEnd('\')
function Private-Path([string]$p){
 $f=[IO.Path]::GetFullPath($p)
 if($f.Equals($repo,[StringComparison]::OrdinalIgnoreCase) -or $f.StartsWith($repo+'\',[StringComparison]::OrdinalIgnoreCase)){throw 'Choose a private location outside the repository.'}
 return $f
}
& php (Join-Path $PSScriptRoot 'preflight.php')
if($LASTEXITCODE -ne 0){throw 'PHP security/dependency preflight failed.'}
if(!(Test-Path -LiteralPath (Join-Path $PSScriptRoot 'vendor\autoload.php'))){throw 'Install reviewed Composer dependencies first (see LOCAL-DEMO.md).'}
$choice=[System.Windows.Forms.MessageBox]::Show('Use an existing dedicated fictional demo workbook? Yes: open existing demo. No: create a new demo workbook. Never select real customer records.','SoCal offline demo','YesNoCancel','Question')
if($choice -eq 'Cancel'){return}
if($choice -eq 'Yes'){
 $d=New-Object System.Windows.Forms.OpenFileDialog
 $d.Filter='Demo workbook (SoCal-Local-Demo*.xlsx)|SoCal-Local-Demo*.xlsx';$d.CheckFileExists=$true
}else{
 $d=New-Object System.Windows.Forms.SaveFileDialog
 $d.Filter='Excel workbook (*.xlsx)|*.xlsx';$d.FileName='SoCal-Local-Demo.xlsx'
}
try{if($d.ShowDialog() -ne 'OK'){return};$env:SOCAL_DEMO_WORKBOOK=Private-Path $d.FileName}finally{$d.Dispose()}
if($choice -eq 'No' -and (Test-Path -LiteralPath $env:SOCAL_DEMO_WORKBOOK)){throw 'Existing file will never be overwritten by setup.'}
$b=New-Object System.Windows.Forms.FolderBrowserDialog
$b.Description='Choose a separate folder for automatic demo workbook backups';$b.ShowNewFolderButton=$true
try{if($b.ShowDialog() -ne 'OK'){return};$env:SOCAL_DEMO_BACKUPS=Private-Path $b.SelectedPath}finally{$b.Dispose()}
if($choice -eq 'No'){& php (Join-Path $PSScriptRoot 'demo-storage.php') init}else{& php (Join-Path $PSScriptRoot 'demo-storage.php') load | Out-Null}
if($LASTEXITCODE -ne 0){throw 'Demo workbook verification failed.'}
$bytes=New-Object byte[] 32;$rng=[Security.Cryptography.RandomNumberGenerator]::Create()
try{$rng.GetBytes($bytes)}finally{$rng.Dispose()}
$env:SOCAL_DEMO_TOKEN=([BitConverter]::ToString($bytes)).Replace('-','').ToLowerInvariant()
Write-Host 'SoCal local fictional demo: http://127.0.0.1:8765/  (keep this window open; Ctrl+C stops the local server).'
Write-Host 'Do not use real customer records. Keep the workbook closed in Excel while saving.'
# A private loopback-only process; no inbound internet connection or public tunnel.
try{& php -S 127.0.0.1:8765 (Join-Path $PSScriptRoot 'router.php')}finally{Remove-Item Env:SOCAL_DEMO_TOKEN -ErrorAction SilentlyContinue}
