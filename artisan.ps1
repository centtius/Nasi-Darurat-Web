$taskPhp = 'C:\xampp\php\php.exe'
Push-Location $PSScriptRoot
try {
    & $taskPhp -d extension=pdo_pgsql -d extension=pgsql artisan @args
    $taskExit = $LASTEXITCODE
} finally { Pop-Location }
exit $taskExit
