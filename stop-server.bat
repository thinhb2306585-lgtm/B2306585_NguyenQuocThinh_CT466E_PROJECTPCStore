@echo off
chcp 65001 >nul
echo Dang tat Nginx va PHP-FastCGI...
taskkill /F /IM nginx.exe >nul 2>&1
taskkill /F /IM php-cgi.exe >nul 2>&1
echo Da tat hoan tat!
pause
