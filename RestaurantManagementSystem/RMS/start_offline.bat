@echo off
setlocal enabledelayedexpansion

set "APP_DIR=%~dp0"
if "%APP_DIR:~-1%"=="\" set "APP_DIR=%APP_DIR:~0,-1%"

set "PHP_EXE="
where php >nul 2>&1
if %ERRORLEVEL%==0 (
    for /f "delims=" %%i in ('where php') do (
        set "PHP_EXE=%%i"
        goto :found_php
    )
)

set "WINGET_PHP=%LOCALAPPDATA%\Microsoft\WinGet\Packages\PHP.PHP.8.3_Microsoft.Winget.Source_8wekyb3d8bbwe\php.exe"
if exist "%WINGET_PHP%" (
    set "PHP_EXE=%WINGET_PHP%"
    goto :found_php
)

if exist "C:\xampp\php\php.exe" (
    set "PHP_EXE=C:\xampp\php\php.exe"
    goto :found_php
)

echo [ERROR] php.exe was not found on PATH or in standard folders.
pause
exit /b 1

:found_php
netstat -ano | findstr ":8000 " | findstr "LISTENING" >nul 2>&1
if not %ERRORLEVEL%==0 (
    echo Starting Restaurant Management System offline server on http://127.0.0.1:8000 ...
    start "RMS Offline Server" /MIN "%PHP_EXE%" -S 127.0.0.1:8000 -t "%APP_DIR%"
    timeout /t 2 /nobreak >nul
) else (
    echo Offline server is already running on http://127.0.0.1:8000
)

start "" "http://127.0.0.1:8000/index.php"
endlocal
exit /b 0
