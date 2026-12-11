param([switch]$SkipOcpiSimulator)

$ErrorActionPreference = 'Stop'
$taskRoot = Split-Path $PSScriptRoot -Parent
Set-Location -LiteralPath $taskRoot
$taskPgCtl = Join-Path $taskRoot '.local/pgsql/bin/pg_ctl.exe'
$taskData = Join-Path $taskRoot '.local/pgdata'
if (!(Test-Path $taskPgCtl) -or !(Test-Path "$taskData/PG_VERSION") -or !(Test-Path .env)) {
    throw 'Local PostgreSQL and the backend .env must be set up first.'
}
& $taskPgCtl -D $taskData status | Out-Null
if ($LASTEXITCODE -ne 0) {
    & $taskPgCtl -D $taskData -l (Join-Path $taskRoot '.local/postgres.log') -w start
    if ($LASTEXITCODE -ne 0) { throw 'PostgreSQL did not start. See .local/postgres.log.' }
}
if (!$SkipOcpiSimulator -and (Select-String -LiteralPath .env -Pattern '^\s*OCPI_DEMO_ENABLED\s*=\s*["'']?(true|1|yes|on)["'']?\s*$' -Quiet)) {
    if (Test-Path -LiteralPath (Join-Path $taskRoot '.local/ocpi-simulator-state.json')) {
        & (Join-Path $PSScriptRoot 'Start-OcpiSimulator.ps1')
    } else {
        Write-Warning 'The OCPI simulator needs its initial connection setup. Laravel will start without it.'
    }
}
Write-Host 'Local database is running. Keep this window open while using the mobile app.'
if (Select-String -LiteralPath .env -Pattern '^\s*OCPI_DEMO_ENABLED\s*=\s*["'']?(true|1|yes|on)["'']?\s*$' -Quiet) {
    & (Join-Path $PSScriptRoot 'Start-DemoCharging.ps1')
}
& php artisan serve --host=0.0.0.0 --port=8000 --no-reload
exit $LASTEXITCODE
