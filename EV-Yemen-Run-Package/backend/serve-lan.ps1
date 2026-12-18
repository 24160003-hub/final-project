$ErrorActionPreference = 'Stop'

$phpCommand = Get-Command php.exe -ErrorAction SilentlyContinue
$phpPath = if ($phpCommand) { $phpCommand.Source } else { 'C:\xampp\php\php.exe' }
$routerPath = Join-Path $PSScriptRoot 'lan-server-router.php'
$documentRoot = Join-Path $env:TEMP 'ev-yemen-lan-document-root'
$port = 8000

if (-not (Test-Path -LiteralPath $phpPath -PathType Leaf)) {
    throw 'PHP was not found. Install PHP or add php.exe to PATH.'
}

New-Item -ItemType Directory -Force -Path $documentRoot | Out-Null
Write-Host "EV Yemen Laravel listening on http://0.0.0.0:$port"
Write-Host 'Set APP_URL to the laptop LAN IP and this port before sending verification links.'

& $phpPath -S "0.0.0.0:$port" -t $documentRoot $routerPath
exit $LASTEXITCODE
