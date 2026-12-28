@echo off
setlocal
title Apollo AMC - Setup
cd /d "%~dp0"
echo.
echo ============================================================
echo   Apollo AMC - one-time setup
echo   Folder: %CD%
echo ============================================================
echo.

where php >nul 2>nul || (echo [X] PHP not found. Add C:\wamp64\bin\php\php8.2.0 to PATH. & goto :fail)
where composer >nul 2>nul || (echo [X] Composer not found. Install it from https://getcomposer.org & goto :fail)
where npm >nul 2>nul || (echo [X] Node.js not found. Install the LTS version from https://nodejs.org, then run SETUP.bat again. & goto :fail)
echo [OK] PHP, Composer and Node.js found.
echo.
echo Make sure WAMP is running ^(green icon^) so MySQL is available.
echo.

if not exist .env copy .env.example .env >nul
echo [1/4] Installing PHP packages...
call composer install --no-interaction
if errorlevel 1 goto :fail

echo.
echo [2/4] Preparing configuration, database and logins...
call php artisan config:clear >nul 2>nul
call php artisan apollo:install --demo --no-interaction
if errorlevel 1 goto :dbhelp

echo.
echo [3/4] Installing web app packages ^(first time can take a few minutes^)...
cd web
if not exist .env copy .env.example .env >nul
call npm install
if errorlevel 1 goto :fail
cd ..

echo.
echo [4/4] Setup complete. Starting Apollo AMC...
call "%~dp0START.bat"
goto :eof

:dbhelp
echo.
echo [X] Setup stopped. If the problem is the database, open .env in this folder and set:
echo        DB_DATABASE=apollo_amc
echo        DB_USERNAME=root
echo        DB_PASSWORD=     ^(your MySQL password, empty on a default WAMP install^)
echo     then run SETUP.bat again.
:fail
echo.
echo Setup did not finish. Read the message above, fix it, and run SETUP.bat again.
pause
exit /b 1
