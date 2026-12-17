@echo off
echo ========================================================
echo Launching Student Ranking System (DSA Project)
echo ========================================================

REM 1. Verify or compile C++ backend
if not exist "%~dp0backend\rank_engine.exe" (
    echo [INFO] Compiling C++ Data Structures Engine...
    call "%~dp0backend\compile.bat"
) else (
    echo [OK] C++ DSA Engine ready: backend\rank_engine.exe
)

REM 2. Determine PHP executable
set PHP_EXE=
if exist "C:\xampp\php\php.exe" (
    set "PHP_EXE=C:\xampp\php\php.exe"
) else (
    where php >nul 2>nul
    if %errorlevel% equ 0 set PHP_EXE=php
)

if "%PHP_EXE%"=="" (
    echo [ERROR] php.exe not found! Make sure XAMPP is installed in C:\xampp.
    pause
    exit /b 1
)

echo.
echo Starting local web server on http://localhost:8000
echo You can also access via XAMPP Apache if copied to C:\xampp\htdocs\student-ranking
echo.
start "" http://localhost:8000
"%PHP_EXE%" -S localhost:8000 -t "%~dp0"
