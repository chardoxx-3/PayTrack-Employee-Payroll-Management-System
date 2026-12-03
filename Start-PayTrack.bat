@echo off
title PayTrack Payroll System
cd /d "%~dp0"

set "PHP_BIN="
if exist "%~dp0runtime\php\php.exe" set "PHP_BIN=%~dp0runtime\php\php.exe"
if not defined PHP_BIN if exist "C:\php-8.3.25\php.exe" set "PHP_BIN=C:\php-8.3.25\php.exe"
if not defined PHP_BIN (
    for /f "delims=" %%i in ('where php 2^>nul') do if not defined PHP_BIN set "PHP_BIN=%%i"
)
if not defined PHP_BIN (
    powershell -NoProfile -Command "Add-Type -AssemblyName PresentationFramework; [System.Windows.MessageBox]::Show('PHP was not found. Install PHP or place portable PHP in runtime\php\php.exe.', 'PayTrack', 'OK', 'Error')"
    exit /b 1
)

rem Run any pending database migrations silently
"%PHP_BIN%" spark migrate >nul 2>&1

rem Start local server hidden on 127.0.0.1:8080 if not already running
powershell -NoProfile -Command "$c = New-Object System.Net.Sockets.TcpClient; try { $c.Connect('127.0.0.1', 8080); $c.Close(); exit 0 } catch { exit 1 }"
if errorlevel 1 (
    powershell -NoProfile -Command "Start-Process -FilePath '%PHP_BIN%' -ArgumentList 'spark','serve','--host','127.0.0.1','--port','8080' -WorkingDirectory '%~dp0' -WindowStyle Hidden"
    powershell -NoProfile -Command "for ($i=0; $i -lt 30; $i++) { try { $c = New-Object System.Net.Sockets.TcpClient; $c.Connect('127.0.0.1', 8080); $c.Close(); break } catch { Start-Sleep -Milliseconds 200 } }"
)

rem Launch in clean frameless App Mode (Edge / Chrome / Brave), fallback to default browser
set "APP_URL=http://127.0.0.1:8080"
set "BROWSER="
if exist "%ProgramFiles(x86)%\Microsoft\Edge\Application\msedge.exe" set "BROWSER=%ProgramFiles(x86)%\Microsoft\Edge\Application\msedge.exe"
if not defined BROWSER if exist "%ProgramFiles%\Microsoft\Edge\Application\msedge.exe" set "BROWSER=%ProgramFiles%\Microsoft\Edge\Application\msedge.exe"
if not defined BROWSER if exist "%ProgramFiles%\Google\Chrome\Application\chrome.exe" set "BROWSER=%ProgramFiles%\Google\Chrome\Application\chrome.exe"
if not defined BROWSER if exist "%ProgramFiles(x86)%\Google\Chrome\Application\chrome.exe" set "BROWSER=%ProgramFiles(x86)%\Google\Chrome\Application\chrome.exe"
if not defined BROWSER if exist "%LocalAppData%\BraveSoftware\Brave-Browser\Application\brave.exe" set "BROWSER=%LocalAppData%\BraveSoftware\Brave-Browser\Application\brave.exe"

if defined BROWSER (
    start "" "%BROWSER%" --app=%APP_URL% --window-size=1366,820
) else (
    start "" "%APP_URL%"
)
exit /b 0
