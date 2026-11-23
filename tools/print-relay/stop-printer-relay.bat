@echo off
chcp 65001 >nul
title Bamboo Restaurant - Dung Dich Vu In LAN
color 0C
cls
echo ====================================================================
echo   BAMBOO RESTAURANT — DỪNG DỊCH VỤ TỰ ĐỘNG IN LAN
echo ====================================================================
echo.

set "PID_FILE=D:\laragon\www\tastyigniter\storage\logs\bamboo-printer-relay.pid"

if exist "%PID_FILE%" (
    set /p RELAY_PID=<"%PID_FILE%"
    echo [INFO] Tìm thấy tiến trình PID: %RELAY_PID%
    taskkill /F /PID %RELAY_PID% 2>nul
    del "%PID_FILE%" 2>nul
    echo [OK] Đã dừng tiến trình dịch vụ in Bamboo PID %RELAY_PID%.
) else (
    echo [WARN] Không tìm thấy file PID. Đang kiểm tra tiến trình php...
    wmic process where "name='php.exe' and CommandLine like '%%bamboo-printer-relay.php%%'" call terminate 2>nul
    echo [OK] Đã gửi lệnh dừng tới toàn bộ tiến trình in Bamboo.
)

set "LOCK_FILE=D:\laragon\www\tastyigniter\storage\logs\bamboo-printer-relay.lock"
if exist "%LOCK_FILE%" del "%LOCK_FILE%" 2>nul

echo.
echo Hoàn tất. Bấm phím bất kỳ để đóng cửa sổ.
pause >nul
