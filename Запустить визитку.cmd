@echo off
chcp 65001 >nul
setlocal

set "NODE_EXE="
if exist "%~dp0Необязательные лабы\ЛБ-11\.runtime\node.exe" set "NODE_EXE=%~dp0Необязательные лабы\ЛБ-11\.runtime\node.exe"
if not defined NODE_EXE for /f "delims=" %%I in ('where.exe node.exe 2^>nul') do if not defined NODE_EXE set "NODE_EXE=%%I"
if not defined NODE_EXE if exist "%ProgramFiles%\nodejs\node.exe" set "NODE_EXE=%ProgramFiles%\nodejs\node.exe"
if not defined NODE_EXE (
    echo Для запуска нужен Node.js 22.12 или новее.
    pause
    exit /b 1
)

"%NODE_EXE%" "%~dp0Необязательные лабы\ЛБ-11\launch.mjs"
if errorlevel 1 (
    pause
    exit /b 1
)
start "" "http://vizitka.localhost:5000/profile.html"
