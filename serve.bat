@echo off
setlocal
set "PHP_UPLOAD_TMP=%~dp0storage\framework\cache\data\php-upload-tmp"
if not exist "%PHP_UPLOAD_TMP%" mkdir "%PHP_UPLOAD_TMP%"
if not exist "%~dp0storage\logs" mkdir "%~dp0storage\logs"
echo Web: http://127.0.0.1:8000/admin
echo API: http://127.0.0.1:8000/api
pushd "%~dp0public"
C:\xampp\php\php.exe -d extension=pdo_pgsql -d extension=pgsql -d extension=intl -d "upload_tmp_dir=%PHP_UPLOAD_TMP%" -d upload_max_filesize=5M -d post_max_size=8M -d display_errors=0 -d display_startup_errors=0 -d log_errors=1 -d "error_log=%~dp0storage\logs\php-server.log" -S 127.0.0.1:8000 "%~dp0vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php"
set "PHP_SERVER_EXIT=%ERRORLEVEL%"
popd
exit /b %PHP_SERVER_EXIT%
