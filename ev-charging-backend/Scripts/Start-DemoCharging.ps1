$ErrorActionPreference = 'Stop'
$taskRoot = Split-Path $PSScriptRoot -Parent
$envFile = Join-Path $taskRoot '.env'
if (!(Select-String -LiteralPath $envFile -Pattern '^\s*APP_ENV\s*=\s*["'']?local["'']?\s*$' -Quiet)) {
    throw 'The demo charging worker is only for local development.'
}
$pidFile = Join-Path $taskRoot '.local/demo-charging-worker.pid'
if (Test-Path -LiteralPath $pidFile) {
    $workerPid = 0
    if ([int]::TryParse((Get-Content -LiteralPath $pidFile -Raw).Trim(), [ref]$workerPid)) {
        $running = Get-CimInstance Win32_Process -Filter "ProcessId=$workerPid" -ErrorAction SilentlyContinue
        if ($running -and $running.CommandLine -like "*$taskRoot*" -and $running.CommandLine -match 'demo:watch-charging') {
            Write-Host 'Demo charging auto-stop is already running.'; return
        }
    }
}
$phpBinary = & php -r 'echo PHP_BINARY;'
if (!$phpBinary -or !(Test-Path -LiteralPath $phpBinary)) { throw 'PHP could not be found.' }
$worker = Start-Process -FilePath $phpBinary -ArgumentList @('"' + (Join-Path $taskRoot 'artisan') + '"','demo:watch-charging') `
    -WorkingDirectory $taskRoot -WindowStyle Hidden -PassThru `
    -RedirectStandardOutput (Join-Path $taskRoot '.local/demo-charging-worker.out.log') `
    -RedirectStandardError (Join-Path $taskRoot '.local/demo-charging-worker.err.log')
$worker.Id | Set-Content -LiteralPath $pidFile
Write-Host 'Demo charging auto-stop started.'
