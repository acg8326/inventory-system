@echo off
title GoSevia Development Environment

echo Starting GoSevia Frontend and Backend...
echo.

echo Starting Frontend (Vue + Vite)...
start "GoSevia Frontend" cmd /k "cd /d C:\xampp\htdocs\gosevia\frontend && npm run dev"

timeout /t 3 /nobreak >nul

echo Starting Backend (Laravel + Sanctum)...
start "GoSevia Backend" cmd /k "cd /d C:\xampp\htdocs\gosevia\backend && php artisan serve --port=8000"

echo.
echo ========================================
echo   GoSevia Development Environment
echo ========================================
echo   Frontend: http://localhost:5173
echo   Backend:  http://localhost:8000 (Laravel API)
echo   Features: Eloquent ORM + Sanctum Auth
echo ========================================
echo ========================================
echo.
pause