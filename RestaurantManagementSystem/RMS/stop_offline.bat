@echo off
setlocal enabledelayedexpansion

set "FOUND=0"
for /f "tokens=5" %%a in ('netstat -ano ^| findstr ":8000 " ^| findstr "LISTENING"') do (
    tasklist /FI "PID eq %%a" | findstr /I "php.exe" >nul 2>&1
    if !ERRORLEVEL!==0 (
        echo Stopping RMS offline server ^(PID %%a^)...
        taskkill /PID %%a /F >nul 2>&1
        set "FOUND=1"
    )
)

if "%FOUND%"=="0" (
    echo No RMS PHP server is currently running on port 8000.
) else (
    echo RMS offline server stopped.
)
endlocal
exit /b 0
