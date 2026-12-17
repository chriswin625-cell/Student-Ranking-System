@echo off
echo ========================================================
echo Compiling C++ Student Ranking Engine (Data Structures)
echo ========================================================

REM Find clang++ or g++
set CXX=
where clang++ >nul 2>nul
if %errorlevel% equ 0 (
    set CXX=clang++
) else (
    where x86_64-w64-mingw32-clang++ >nul 2>nul
    if %errorlevel% equ 0 (
        set CXX=x86_64-w64-mingw32-clang++
    ) else (
        where g++ >nul 2>nul
        if %errorlevel% equ 0 (
            set CXX=g++
        ) else (
            if exist "C:\Users\chris\AppData\Local\Microsoft\WinGet\Packages\MartinStorsjo.LLVM-MinGW.UCRT_Microsoft.Winget.Source_8wekyb3d8bbwe\llvm-mingw-20261020-ucrt-x86_64\bin\clang++.exe" (
                set "CXX=C:\Users\chris\AppData\Local\Microsoft\WinGet\Packages\MartinStorsjo.LLVM-MinGW.UCRT_Microsoft.Winget.Source_8wekyb3d8bbwe\llvm-mingw-20261020-ucrt-x86_64\bin\clang++.exe"
            )
        )
    )
)

if "%CXX%"=="" (
    echo [ERROR] No C++ compiler found in PATH!
    pause
    exit /b 1
)

echo Using compiler: %CXX%
"%CXX%" -O2 -std=c++17 -static "%~dp0rank_engine.cpp" -o "%~dp0rank_engine.exe"

if %errorlevel% equ 0 (
    echo [SUCCESS] Compiled successfully to rank_engine.exe!
) else (
    echo [FAILED] Compilation failed.
)
