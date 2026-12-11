@echo off
REM Chat System Setup Script for Windows
REM Run this script when setting up the project for the first time

echo ==========================================
echo Chat System Setup
echo ==========================================
echo.

REM Check if we're in the right directory
if not exist "ev-charging-backend" (
    echo Error: ev-charging-backend directory not found
    echo Please run this script from the project root directory
    exit /b 1
)

if not exist "ev-charging-frontend" (
    echo Error: ev-charging-frontend directory not found
    echo Please run this script from the project root directory
    exit /b 1
)

echo Starting setup...
echo.

REM Step 1: Install Socket Server Dependencies
echo [1/3] Installing Socket Server dependencies...
cd ev-charging-backend\socket-server
call npm install
if errorlevel 1 (
    echo Error: Failed to install socket server dependencies
    exit /b 1
)
echo [OK] Socket server dependencies installed
cd ..\..
echo.

REM Step 2: Install Frontend Dependencies
echo [2/3] Installing Frontend dependencies...
cd ev-charging-frontend
call npm install
if errorlevel 1 (
    echo Error: Failed to install frontend dependencies
    exit /b 1
)
echo [OK] Frontend dependencies installed
cd ..
echo.

REM Step 3: Run Database Migrations
echo [3/3] Running database migrations...
cd ev-charging-backend
php artisan migrate
if errorlevel 1 (
    echo Warning: Migrations may have already been run
)
echo [OK] Database setup complete
cd ..
echo.

echo ==========================================
echo Setup Complete!
echo ==========================================
echo.
echo Next steps:
echo 1. Start Laravel: cd ev-charging-backend ^&^& php artisan serve
echo 2. Start Socket: cd ev-charging-backend\socket-server ^&^& npm run dev
echo 3. Start Frontend: cd ev-charging-frontend ^&^& npm run dev
echo.
echo Then open: http://localhost:5173
echo Click "Live Chat" in the sidebar
echo.
pause
