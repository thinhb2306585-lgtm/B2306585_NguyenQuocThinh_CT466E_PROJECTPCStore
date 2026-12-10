@echo off
chcp 65001 >nul
echo ====================================================================
echo KHOI DONG HE THONG WEBSITE TMDT LINH KIEN PC (NGINX + PHP-CGI)
echo ====================================================================

echo [1/3] Copy file cau hinh nginx.conf vao D:\Servers\nginx\conf\nginx.conf ...
copy /Y "D:\NLPROJECT\config\nginx\nginx.conf" "D:\Servers\nginx\conf\nginx.conf" >nul

echo [2/3] Khoi dong PHP FastCGI (127.0.0.1:9000) khong gioi han request ...
taskkill /F /IM php-cgi.exe >nul 2>&1
set "PHP_FCGI_MAX_REQUESTS=0"
set "PHP_FCGI_CHILDREN=4"
start "PHP-FastCGI-9000" /MIN cmd /c "set PHP_FCGI_MAX_REQUESTS=0&& D:\Servers\php\php-cgi.exe -b 127.0.0.1:9000"

echo [3/3] Khoi dong Nginx Web Server tu D:\Servers\nginx ...
taskkill /F /IM nginx.exe >nul 2>&1
cd /d "D:\Servers\nginx"
start "" "D:\Servers\nginx\nginx.exe"
cd /d "D:\NLPROJECT"

echo.
echo [HOAN TAT] Server da chay (HTTP/2 + HTTPS) tai: https://pcstore.localhost
echo Nhan phim bat ky de mo trinh duyet...
pause >nul
start https://pcstore.localhost
