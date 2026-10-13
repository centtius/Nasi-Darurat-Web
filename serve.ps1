param([int]$Port = 8000)
$taskRouter = Join-Path $PSScriptRoot 'vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php'
Push-Location (Join-Path $PSScriptRoot 'public')
try {
    & 'C:\xampp\php\php.exe' -d extension=pdo_pgsql -d extension=pgsql -S "127.0.0.1:$Port" $taskRouter
    $taskExit = $LASTEXITCODE
} finally { Pop-Location }
exit $taskExit
