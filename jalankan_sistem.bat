@echo off
cd /d "%~dp0"

php artisan config:clear
start "MQTT Worker" cmd /k "cd /d ""%~dp0"" && php artisan mqtt:worker"
start "Laravel Server" cmd /k "cd /d ""%~dp0"" && php artisan serve"

timeout /t 3 /nobreak >nul
start "" "http://127.0.0.1:8000"
