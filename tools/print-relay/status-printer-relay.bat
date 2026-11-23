@echo off
chcp 65001 >nul
title Bamboo Restaurant - Kiem Tra Trang Thai May In LAN
color 0B
cls
echo ====================================================================
echo   BAMBOO RESTAURANT — KIỂM TRA TRẠNG THÁI MÁY IN LAN
echo ====================================================================
echo.

set "PID_FILE=D:\laragon\www\tastyigniter\storage\logs\bamboo-printer-relay.pid"
set "LOG_FILE=D:\laragon\www\tastyigniter\storage\logs\bamboo-printer-relay.log"

set "IS_RUNNING=0"
if exist "%PID_FILE%" (
    set /p RELAY_PID=<"%PID_FILE%"
    tasklist /FI "PID eq %RELAY_PID%" 2>nul | find /I "php.exe" >nul
    if not errorlevel 1 (
        set "IS_RUNNING=1"
        echo [1] Dịch vụ in nền (Relay Service) : [ DANG CHAY ] (PID: %RELAY_PID%)
    ) else (
        echo [1] Dịch vụ in nền (Relay Service) : [ DA DUNG ] (File PID cu)
    )
) else (
    echo [1] Dịch vụ in nền (Relay Service) : [ CHUA CHAY ]
)

echo.
echo [2] Đang kiểm tra kết nối tới Máy In LAN 192.168.1.199:9100...
powershell -NoProfile -Command "try { $client = New-Object System.Net.Sockets.TcpClient; $ar = $client.BeginConnect('192.168.1.199', 9100, $null, $null); $wait = $ar.AsyncWaitHandle.WaitOne(2000, $false); if ($wait -and $client.Connected) { Write-Host '    -> KẾT NỐI TỐT: Máy in 192.168.1.199:9100 đang online!' -ForegroundColor Green } else { Write-Host '    -> KHÔNG KẾT NỐI ĐƯỢC: Máy in tắt hoặc khác lớp mạng!' -ForegroundColor Red } $client.Close() } catch { Write-Host '    -> LỖI KẾT NỐI MÁY IN' -ForegroundColor Red }"

echo.
echo ====================================================================
echo   NHẬT KÝ IN GẦN ĐÂY (15 DÒNG MỚI NHẤT):
echo ====================================================================
if exist "%LOG_FILE%" (
    powershell -NoProfile -Command "Get-Content '%LOG_FILE%' -Encoding UTF8 -Tail 15"
) else (
    echo Chưa có dữ liệu nhật ký in.
)

echo.
echo ====================================================================
echo   LỰA CHỌN THAO TÁC:
echo   [1] Khởi động lại dịch vụ in chạy ngầm (Silent)
echo   [2] Khởi động dịch vụ in có cửa sổ trực quan
echo   [3] Dừng dịch vụ in
echo   [0] Thoát
echo ====================================================================
set /p CHOICE="Nhập lựa chọn của bạn (0-3): "

if "%CHOICE%"=="1" (
    echo Đang khởi động dịch vụ in ngầm...
    wscript "D:\laragon\www\tastyigniter\start-printer-relay-silent.vbs"
    timeout /t 2 >nul
    goto :status_reload
)
if "%CHOICE%"=="2" (
    start "Bamboo Print Relay" cmd /k "cd /d D:\laragon\www\tastyigniter && php bamboo-printer-relay.php"
    exit /b
)
if "%CHOICE%"=="3" (
    call "D:\laragon\www\tastyigniter\stop-printer-relay.bat"
    exit /b
)
exit /b

:status_reload
cls
call "%~f0"
