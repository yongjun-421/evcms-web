$ErrorActionPreference = 'Stop'
Set-Location -LiteralPath (Split-Path $PSScriptRoot -Parent)
$env:APP_ENV = 'testing'
$env:CACHE_STORE = 'array'
$env:SESSION_DRIVER = 'array'
$env:BCRYPT_ROUNDS = '4'
& php vendor/phpunit/phpunit/phpunit --no-configuration --bootstrap vendor/autoload.php tests/Integration/MobileRegistrationTest.php
exit $LASTEXITCODE
