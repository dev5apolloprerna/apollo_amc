@echo off
REM Starts the API (port 8000) and the web app (port 5173), then opens the login page.
cd /d "%~dp0"
start "Apollo AMC - API (keep open)" /D "%~dp0." cmd /k php artisan serve --host=127.0.0.1 --port=8000
start "Apollo AMC - Web (keep open)" /D "%~dp0web" cmd /k npm run dev
start "Apollo AMC - Reminders (keep open)" /D "%~dp0." cmd /k php artisan schedule:work
echo Waiting for the servers to start...
timeout /t 8 /nobreak >nul
start "" http://localhost:5173/login
echo.
echo   Company login : http://localhost:5173/login        owner@demo.apolloamc.test / Password@123
echo   Super Admin   : http://localhost:5173/admin/login  admin@apolloamc.test / Admin@Demo2026!
echo.
echo   On a phone (same Wi-Fi), open one of these addresses:
for /f "tokens=2 delims=:" %%a in ('ipconfig ^| findstr /c:"IPv4"') do for /f "tokens=*" %%b in ("%%a") do echo      http://%%b:5173/login
echo   Technician demo login: tech@demo.apolloamc.test / Password@123
echo.
echo   Keep the three new windows open while you use the app. Close them to stop.
echo.
pause
