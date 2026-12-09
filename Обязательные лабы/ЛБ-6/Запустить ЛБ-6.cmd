@echo off
chcp 65001 >nul
setlocal

powershell.exe -NoProfile -NonInteractive -Command "$url='http://127.0.0.1:8006/'; try { $page=Invoke-WebRequest -UseBasicParsing -Uri $url -TimeoutSec 1; if($page.StatusCode -eq 200 -and $page.Content.Contains('styles/guestbook.css')){ Start-Process $url; exit 0 } } catch {} ; exit 1"
if not errorlevel 1 exit /b 0

set "PHP_EXE="
if exist "%~dp0.runtime\php.exe" set "PHP_EXE=%~dp0.runtime\php.exe"
if not defined PHP_EXE for /f "delims=" %%I in ('where.exe php.exe 2^>nul') do if not defined PHP_EXE set "PHP_EXE=%%I"
if not defined PHP_EXE if exist "C:\xampp\php\php.exe" set "PHP_EXE=C:\xampp\php\php.exe"
if not defined PHP_EXE goto :setup

echo Открываю гостевую книгу по адресу http://127.0.0.1:8006/
start "" /b powershell.exe -NoProfile -NonInteractive -Command "$url='http://127.0.0.1:8006/'; for($i=0; $i -lt 24; $i++){ try { $page=Invoke-WebRequest -UseBasicParsing -Uri $url -TimeoutSec 1; if($page.StatusCode -eq 200 -and $page.Content.Contains('styles/guestbook.css')){ Start-Process $url; break } } catch {} ; Start-Sleep -Milliseconds 250 }"
"%PHP_EXE%" -S 127.0.0.1:8006 -t "%~dp0public"
if errorlevel 1 pause
exit /b

:setup
echo Для запуска нужен PHP 8.2 или новее. Добавь PHP в PATH или распакуй PHP for Windows в папку .runtime.
pause
exit /b 1
