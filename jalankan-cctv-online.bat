@echo off
title CCTV Monitoring Server (Multi-Threaded High Performance)
color 0A

echo ======================================================================
echo    MEMULAI SISTEM MONITORING CCTV TERPUSAT (MULTI-USER READY)
echo ======================================================================
echo.

echo [1/3] Menyiapkan Nginx Web Server (Port 8080 - Multi-Threaded HLS Streamer)...
taskkill /F /IM nginx.exe >nul 2>&1
start "" "D:\Framework_Naufal\projek-kelompok-5\bin\nginx\nginx-1.22.0\nginx.exe" -p "D:\Framework_Naufal\projek-kelompok-5\bin\nginx\nginx-1.22.0\" -c "D:\MonitoringCCTV\nginx-cctv.conf"
echo       - Nginx aktif di http://127.0.0.1:8080

echo.
echo [2/3] Menjalankan Laravel Backend API (Port 8000)...
start "Laravel Server (Port 8000)" cmd /k "php artisan serve --port=8000"

echo.
echo [3/3] Menjalankan Cloudflare Tunnel Online...
echo       - Tunnel diarahkan ke port 8080 (High Performance Nginx)
echo.
echo ======================================================================
echo  SISTEM BERJALAN! Link online akan muncul di bawah ini via Cloudflare:
echo ======================================================================
echo.

cloudflared tunnel --url http://127.0.0.1:8080

pause
