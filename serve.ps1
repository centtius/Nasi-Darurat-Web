param([int]$Port = 8000)
$ErrorActionPreference = 'Stop'
$taskRouter = Join-Path $PSScriptRoot 'vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php'
$uploadTemp = Join-Path $PSScriptRoot 'storage\framework\cache\data\php-upload-tmp'
$phpLog = Join-Path $PSScriptRoot 'storage\logs\php-server.log'
New-Item -ItemType Directory -Force -Path $uploadTemp | Out-Null
New-Item -ItemType Directory -Force -Path (Split-Path $phpLog -Parent) | Out-Null
Write-Host "Web: http://127.0.0.1:$Port/admin | API: http://127.0.0.1:$Port/api"
Push-Location (Join-Path $PSScriptRoot 'public')
try {
    & 'C:\xampp\php\php.exe' -d extension=pdo_pgsql -d extension=pgsql -d extension=intl `
        -d "upload_tmp_dir=$uploadTemp" -d upload_max_filesize=5M -d post_max_size=8M `
        -d display_errors=0 -d display_startup_errors=0 -d log_errors=1 `
        -d "error_log=$phpLog" -S "127.0.0.1:$Port" $taskRouter
    $taskExit = $LASTEXITCODE
} finally { Pop-Location }
exit $taskExit
