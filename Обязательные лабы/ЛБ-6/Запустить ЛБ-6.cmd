@echo off
chcp 65001 >nul
setlocal

set "PHP_EXE="
if exist "%~dp0.runtime\php.exe" set "PHP_EXE=%~dp0.runtime\php.exe"
if not defined PHP_EXE for /f "delims=" %%I in ('where.exe php.exe 2^>nul') do if not defined PHP_EXE set "PHP_EXE=%%I"
if not defined PHP_EXE if exist "C:\xampp\php\php.exe" set "PHP_EXE=C:\xampp\php\php.exe"
if not defined PHP_EXE goto :setup

echo Открой в браузере http://127.0.0.1:8006/
"%PHP_EXE%" -S 127.0.0.1:8006 -t "%~dp0public"
if errorlevel 1 pause
exit /b

:setup
echo Для запуска нужен PHP 8.2 или новее. Добавь PHP в PATH или распакуй PHP for Windows в папку .runtime.
pause
exit /b 1
