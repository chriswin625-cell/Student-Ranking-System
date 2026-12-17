@echo off
echo ========================================================
echo Setting Up Database in XAMPP MySQL: student_ranking_db
echo ========================================================

set MYSQL_EXE=
if exist "C:\xampp\mysql\bin\mysql.exe" (
    set "MYSQL_EXE=C:\xampp\mysql\bin\mysql.exe"
) else (
    where mysql >nul 2>nul
    if %errorlevel% equ 0 set MYSQL_EXE=mysql
)

if "%MYSQL_EXE%"=="" (
    echo [ERROR] mysql.exe not found! Please make sure XAMPP is installed in C:\xampp.
    pause
    exit /b 1
)

echo Importing database.sql into MySQL...
"%MYSQL_EXE%" -u root < "%~dp0database.sql"

if %errorlevel% equ 0 (
    echo [SUCCESS] Database 'student_ranking_db' imported successfully!
) else (
    echo [FAILED] Failed to import database. Make sure MySQL service is running in XAMPP.
)

pause
