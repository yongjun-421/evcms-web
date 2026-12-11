param([switch]$DriverProvider)

$ErrorActionPreference = 'Stop'
$taskRoot = Split-Path $PSScriptRoot -Parent
$envFile = Join-Path $taskRoot '.env'
if (!(Test-Path -LiteralPath $envFile) -or !(Select-String -LiteralPath $envFile -Pattern '^\s*APP_ENV\s*=\s*["'']?local["'']?\s*$' -Quiet)) {
    throw 'OCPI simulators may only be started for the local development environment.'
}
$simPort = if ($DriverProvider) { 9001 } else { 9000 }
$simName = if ($DriverProvider) { 'ocpi-driver' } else { 'ocpi-simulator' }
$simOrigin = "http://127.0.0.1:$simPort"
Add-Type -AssemblyName System.Net.Http
function Test-SimulatorReady {
    $client = New-Object System.Net.Http.HttpClient
    $client.Timeout = [TimeSpan]::FromSeconds(1)
    $reply = $null
    try {
        $reply = $client.GetAsync("$simOrigin/ocpi/versions").GetAwaiter().GetResult()
        if ([int]$reply.StatusCode -ne 401) { return $false }
        $body = $reply.Content.ReadAsStringAsync().GetAwaiter().GetResult() | ConvertFrom-Json
        return $body.status_code -eq 2000 -and $body.status_message -eq 'Invalid credentials'
    } catch { return $false }
    finally { if ($reply) { $reply.Dispose() }; $client.Dispose() }
}
if (Test-SimulatorReady) {
    Write-Host "Local OCPI simulator is already running on port $simPort."
    return
}
$probe = New-Object System.Net.Sockets.TcpClient
$portBusy = $false
try { $portBusy = $probe.ConnectAsync('127.0.0.1', $simPort).Wait(500) -and $probe.Connected }
catch { $portBusy = $false }
finally { $probe.Dispose() }
if ($portBusy) { throw "Port $simPort is occupied by another service. The OCPI simulator was not started." }
if (!(Test-Path -LiteralPath (Join-Path $taskRoot ".local/$simName-state.json"))) {
    throw 'The local simulator has not been connected yet. Complete the OCPI connection setup first.'
}
$simArgs = @('"' + (Join-Path $taskRoot 'tools/ocpi-partner/server.mjs') + '"')
if ($DriverProvider) { $simArgs += '--driver-provider' }
$simProcess = Start-Process node.exe -ArgumentList $simArgs -WorkingDirectory $taskRoot -WindowStyle Hidden -PassThru `
    -RedirectStandardOutput (Join-Path $taskRoot ".local/$simName-service.out.log") `
    -RedirectStandardError (Join-Path $taskRoot ".local/$simName-service.err.log")
for ($attempt = 0; $attempt -lt 10; $attempt++) {
    if (Test-SimulatorReady) {
        Write-Host "Local OCPI simulator is ready on port $simPort."
        return
    }
    if ($simProcess.HasExited) { break }
    Start-Sleep -Milliseconds 250
}
throw "The OCPI simulator did not become ready. Check .local/$simName-service.err.log."
