@echo off
title Hentikan Server CCTV
color 0C

echo Menghentikan seluruh service CCTV (Nginx, PHP, FFmpeg)...
taskkill /F /IM nginx.exe >nul 2>&1
taskkill /F /IM ffmpeg.exe >nul 2>&1
echo Seluruh service berhasil dihentikan.
pause
