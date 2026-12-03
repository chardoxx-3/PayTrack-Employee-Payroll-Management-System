@echo off
title Install PayTrack Desktop Shortcut
cd /d "%~dp0"

powershell -NoProfile -ExecutionPolicy Bypass -Command ^
  "$root = (Get-Location).Path; " ^
  "$desktop = [Environment]::GetFolderPath('Desktop'); " ^
  "$lnkPath = Join-Path $desktop 'PayTrack.lnk'; " ^
  "$wsh = New-Object -ComObject WScript.Shell; " ^
  "$s = $wsh.CreateShortcut($lnkPath); " ^
  "$s.TargetPath = 'wscript.exe'; " ^
  "$s.Arguments = '\"' + (Join-Path $root 'PayTrack.vbs') + '\"'; " ^
  "$s.WorkingDirectory = $root; " ^
  "$s.Description = 'PayTrack Employee Payroll Management System (LGU Offline App)'; " ^
  "$ico = Join-Path $root 'public\favicon.ico'; " ^
  "if (Test-Path $ico) { $s.IconLocation = $ico + ',0'; } " ^
  "$s.Save(); " ^
  "Write-Output ('CREATED_SHORTCUT=' + $lnkPath)"
