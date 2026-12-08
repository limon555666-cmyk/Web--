@echo off
chcp 65001 >nul
setlocal

set "PREVIOUS=%~dp0Необязательные лабы\ЛБ-11"
set "NODE_EXE="
if exist "%PREVIOUS%\.runtime\node.exe" set "NODE_EXE=%PREVIOUS%\.runtime\node.exe"
if not defined NODE_EXE for /f "delims=" %%I in ('where.exe node.exe 2^>nul') do if not defined NODE_EXE set "NODE_EXE=%%I"
if not defined NODE_EXE if exist "%ProgramFiles%\nodejs\node.exe" set "NODE_EXE=%ProgramFiles%\nodejs\node.exe"
if not defined NODE_EXE goto :setup

pushd "%PREVIOUS%" || goto :failed
if not exist "node_modules\vite\bin\vite.js" goto :setup
"%NODE_EXE%" "node_modules\typescript\bin\tsc" --noEmit || goto :failed
"%NODE_EXE%" "node_modules\vite\bin\vite.js" build || goto :failed
popd

set "OPEN_ARG=--open"
if /i "%~1"=="--no-open" set "OPEN_ARG="
"%NODE_EXE%" "%~dp0Обязательные лабы\ЛБ-3\materials\server.mjs" %OPEN_ARG%
if errorlevel 1 goto :failed
exit /b 0

:setup
echo Для первого запуска установи Node.js и pnpm, затем выполни pnpm install в папке ЛБ-11.
:failed
pause
exit /b 1
