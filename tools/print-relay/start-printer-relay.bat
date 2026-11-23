@echo off
chcp 65001 >nul
title Bamboo Restaurant - Tu Dong In LAN (192.168.1.199:9100)
color 0A
cls
cd /d "D:\laragon\www\tastyigniter"
echo ====================================================================
echo   BAMBOO RESTAURANT — DỊCH VỤ TỰ ĐỘNG IN LAN (192.168.1.199:9100)
echo   Hệ thống: Cloud bamboorestaurant.vn -^> LAN Relay -^> Máy In
echo ====================================================================
echo.
echo [INFO] Đang khởi chạy kết nối tới máy in 192.168.1.199:9100...
echo [INFO] Cửa sổ này hiển thị trực quan mọi phiếu in được gửi ra máy in.
echo.

"D:\laragon\bin\php\php-8.3.30-Win32-vs16-x64\php.exe" bamboo-printer-relay.php
pause
