# SoCal CP Management — native Windows storage setup. No internet access required.
# Run from an extracted ZIP, as the Windows user who will run the local service.
# Do not use the public demonstration for real customer records.
param([switch]$NonInteractive)
$ErrorActionPreference = 'Stop'
Add-Type -AssemblyName System.Windows.Forms
$repo = [IO.Path]::GetFullPath((Join-Path $PSScriptRoot '..')).TrimEnd('\')
$template = Join-Path $repo 'templates\SoCal_Master_Workbook.xlsx'
$cfgDir = Join-Path $env:LOCALAPPDATA 'SoCalCPManagement'
$cfgFile = Join-Path $cfgDir 'storage.json'
function Outside-Repo([string]$p) {
  $f = [IO.Path]::GetFullPath($p)
  if ($f.Equals($repo,[StringComparison]::OrdinalIgnoreCase) -or $f.StartsWith($repo+'\',[StringComparison]::OrdinalIgnoreCase)) { throw 'Select a private folder outside the downloaded repository.' }
  return $f
}
function Pick-Folder([string]$label,[string]$default) {
  $d=New-Object System.Windows.Forms.FolderBrowserDialog
  $d.Description=$label
  $d.ShowNewFolderButton=$true
  if(Test-Path -LiteralPath $default -PathType Container){$d.SelectedPath=$default}
  try{if($d.ShowDialog() -ne 'OK'){throw 'Setup cancelled; existing configuration was not changed.'};return (Outside-Repo $d.SelectedPath)}finally{$d.Dispose()}
}
if($NonInteractive){throw 'Run the setup interactively to choose file paths.'}
if(!(Test-Path -LiteralPath $template -PathType Leaf)){throw 'Master workbook missing. Download and extract the entire SoCal repository ZIP.'}
$answer=[System.Windows.Forms.MessageBox]::Show('Do you already have a private SoCal master workbook? Yes: choose existing file. No: create a new blank copy.','SoCal storage setup','YesNoCancel','Question')
if($answer -eq 'Cancel'){return}
if($answer -eq 'Yes'){
  $d=New-Object System.Windows.Forms.OpenFileDialog
  $d.Filter='Excel workbook (*.xlsx)|*.xlsx';$d.Title='Choose the existing SoCal master workbook';$d.CheckFileExists=$true
  try{if($d.ShowDialog() -ne 'OK'){return};$workbook=Outside-Repo $d.FileName}finally{$d.Dispose()}
}else{
  $d=New-Object System.Windows.Forms.SaveFileDialog
  $d.Filter='Excel workbook (*.xlsx)|*.xlsx';$d.FileName='SoCal_Master_Workbook.xlsx';$d.Title='Choose where the private workbook will live';$d.OverwritePrompt=$true
  try{if($d.ShowDialog() -ne 'OK'){return};$workbook=Outside-Repo $d.FileName}finally{$d.Dispose()}
  if(Test-Path -LiteralPath $workbook){throw 'An existing file will never be overwritten by setup. Choose a new filename or select the existing-workbook option.'}
}
if([IO.Path]::GetExtension($workbook) -ne '.xlsx'){throw 'Select an XLSX workbook.'}
$parent=Split-Path -Parent $workbook
$docs=Pick-Folder 'Choose the private documents folder (PDFs, signed forms, invoices)' $parent
$backups=Pick-Folder 'Choose a separate backup folder (prefer another drive)' $parent
if($docs.Equals($backups,[StringComparison]::OrdinalIgnoreCase)){throw 'Documents and backups must use different folders.'}
if($backups.Equals($parent,[StringComparison]::OrdinalIgnoreCase)){throw 'Choose a backup folder separate from the workbook folder.'}
if($answer -eq 'No'){Copy-Item -LiteralPath $template -Destination $workbook -ErrorAction Stop}
New-Item -ItemType Directory -Force -Path $cfgDir | Out-Null
$cfg=@{schemaVersion=1;workbookPath=$workbook;documentsPath=$docs;backupsPath=$backups;configuredAt=(Get-Date).ToUniversalTime().ToString('o');mode='local-private'} | ConvertTo-Json
# Write UTF-8 without BOM for PHP and use an atomic replacement where supported.
$tmp=Join-Path $cfgDir ('storage-'+[guid]::NewGuid().ToString('N')+'.tmp')
[IO.File]::WriteAllText($tmp,$cfg,(New-Object System.Text.UTF8Encoding($false)))
try { if(Test-Path -LiteralPath $cfgFile){[IO.File]::Replace($tmp,$cfgFile,$null)}else{[IO.File]::Move($tmp,$cfgFile)} } finally { if(Test-Path -LiteralPath $tmp){Remove-Item -LiteralPath $tmp -Force} }
[System.Windows.Forms.MessageBox]::Show("Storage configuration saved locally. Run the workbook connector status check before enabling the application. Workbook: "+$workbook,'SoCal storage setup','OK','Information') | Out-Null
