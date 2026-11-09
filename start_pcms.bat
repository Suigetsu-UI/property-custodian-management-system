@echo off
setlocal EnableDelayedExpansion
title Smart AssetTrack PCMS — Startup Launcher

cd /d "%~dp0"

echo ========================================================================
echo   Smart AssetTrack — Property Custodian Management System (PCMS)
echo   St. Agnes Academy of Caloocan
echo ========================================================================
echo.

:: Resolve PHP executable (check PATH first, then C:\xampp\php\php.exe)
set "PHP_EXE=php"
where php >nul 2>&1
if errorlevel 1 (
    if exist "C:\xampp\php\php.exe" (
        set "PHP_EXE=C:\xampp\php\php.exe"
    ) else (
        echo [ERROR] Could not locate php.exe in PATH or C:\xampp\php\php.exe.
        pause
        exit /b 1
    )
)

echo [1/5] Stopping any stale PHP server processes on ports 8000, 8101, 8102, 8111, and 8112...
for %%P in (8000 8101 8102 8111 8112) do (
    for /f "tokens=5" %%A in ('netstat -ano ^| findstr /R /C:":%%P .*LISTENING"') do (
        if not "%%A"=="0" (
            taskkill /F /PID %%A >nul 2>&1
        )
    )
)

echo [2/5] Starting Procurement Microservice on 127.0.0.1:8111...
start "PCMS Procurement Service (:8111)" /min "%PHP_EXE%" -S 127.0.0.1:8111 services/procurement/router.php

echo [3/5] Starting Property Core Microservice on 127.0.0.1:8112...
start "PCMS Property Core Service (:8112)" /min "%PHP_EXE%" -S 127.0.0.1:8112 services/property_core/router.php

echo [4/5] Starting Main PCMS Web App on localhost:8000...
start "PCMS Main Web App (:8000)" /min "%PHP_EXE%" -S localhost:8000 deploy/local_web_router.php

echo [5/5] Waiting 2 seconds for services to initialize...
timeout /t 2 /nobreak >nul

echo Opening http://localhost:8000/auth/login.php in default browser...
start "" "http://localhost:8000/auth/login.php"

echo.
echo All 3 PCMS runtimes are now running in minimized windows:
echo   - Main Web App:          http://localhost:8000/auth/login.php
echo   - Procurement Service:   http://127.0.0.1:8111/health
echo   - Property Core Service: http://127.0.0.1:8112/health
echo.
endlocal
exit /b 0
