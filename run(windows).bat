@echo off
title Fitness Tracker - starter

:: ! Double-click this file to run the project:
:: !   1. finds XAMPP
:: !   2. starts MySQL (if it is not running)
:: !   3. imports the database (only the first time)
:: !   4. starts the PHP server on http://localhost:8000
:: !   5. opens the welcome page in the browser

:: ! run everything from the project folder (the folder of this file)
cd /d "%~dp0"

:: ////////////////////////////
:: ! 1. find XAMPP
:: ////////////////////////////

:: if XAMPP is somewhere else, write its path here (ex: set "XAMPP_DIR=E:\xampp")
set "XAMPP_DIR="

if "%XAMPP_DIR%"=="" if exist "C:\xampp\php\php.exe" set "XAMPP_DIR=C:\xampp"
if "%XAMPP_DIR%"=="" if exist "D:\xampp\php\php.exe" set "XAMPP_DIR=D:\xampp"

if "%XAMPP_DIR%"=="" (
    echo [X] XAMPP was not found in C:\xampp or D:\xampp.
    echo     Open "run(windows).bat" and write the XAMPP path in "set XAMPP_DIR=".
    goto :stop
)

echo [OK] XAMPP: %XAMPP_DIR%

:: so we can write "php" and "mysql" without the full path
set "PATH=%XAMPP_DIR%\php;%XAMPP_DIR%\mysql\bin;%PATH%"

:: ////////////////////////////
:: ! read the database settings from config.php
:: ////////////////////////////

if not exist "src\Backend\config\config.php" (
    copy "src\Backend\config\config.example.php" "src\Backend\config\config.php" >nul
    echo [OK] config.php was missing, so it was copied from config.example.php
)

set "DB_USER="
set "DB_PASS="
set "DB_NAME="

for /f "delims=" %%a in ('php -r "require 'src/Backend/config/config.php'; echo DB_USER;"') do set "DB_USER=%%a"
for /f "delims=" %%a in ('php -r "require 'src/Backend/config/config.php'; echo DB_PASSWORD;"') do set "DB_PASS=%%a"
for /f "delims=" %%a in ('php -r "require 'src/Backend/config/config.php'; echo DB_NAME;"') do set "DB_NAME=%%a"

if "%DB_USER%"=="" (
    echo [X] Could not read DB_USER from src\Backend\config\config.php
    goto :stop
)

:: the mysql commands read the password from here (so it is not asked every time)
set "MYSQL_PWD=%DB_PASS%"

:: ////////////////////////////
:: ! 2. start MySQL
:: ////////////////////////////

:: another MySQL (installed alone) takes port 3306 and stops the XAMPP one
sc query MySQL84 2>nul | find "RUNNING" >nul
if not errorlevel 1 (
    echo [!] The Windows service "MySQL84" is running and uses port 3306.
    echo     Stop it from services.msc, then run this file again.
    goto :stop
)

mysqladmin -u "%DB_USER%" ping >nul 2>nul
if not errorlevel 1 (
    echo [OK] MySQL is already running
    goto :database
)

echo [..] Starting MySQL...
start "FT - MySQL (close to stop)" /min "%XAMPP_DIR%\mysql\bin\mysqld.exe" --defaults-file="%XAMPP_DIR%\mysql\bin\my.ini" --standalone

:: wait until MySQL answers (max 20 seconds)
set /a WAITED_SECONDS=0
:wait_mysql
timeout /t 1 /nobreak >nul
set /a WAITED_SECONDS+=1

mysqladmin -u "%DB_USER%" ping >nul 2>nul
if not errorlevel 1 (
    echo [OK] MySQL started
    goto :database
)

if %WAITED_SECONDS% lss 20 goto :wait_mysql

echo [X] MySQL did not start. Check the log: %XAMPP_DIR%\mysql\data\mysql_error.log
goto :stop

:: ////////////////////////////
:: ! 3. import the database (only if it does not exist yet)
:: ////////////////////////////

:database
mysql -u "%DB_USER%" -e "USE %DB_NAME%" >nul 2>nul
if not errorlevel 1 (
    echo [OK] Database "%DB_NAME%" already exists
    goto :server
)

echo [..] Importing src\Database\FT.SQL...
mysql -u "%DB_USER%" < "src\Database\FT.SQL"
if errorlevel 1 (
    echo [X] The import failed. Check the user and password in src\Backend\config\config.php
    goto :stop
)
echo [OK] Database imported

:: ////////////////////////////
:: ! 4. start the PHP server
:: ////////////////////////////

:server
netstat -ano | find ":8000 " | find "LISTENING" >nul
if not errorlevel 1 (
    echo [OK] Something is already running on port 8000, using it
    goto :browser
)

start "FT - PHP server (close to stop)" cmd /k php -S localhost:8000
echo [OK] PHP server started on http://localhost:8000

:: give the server a second before opening the browser
timeout /t 1 /nobreak >nul

:: ////////////////////////////
:: ! 5. open the browser
:: ////////////////////////////

:browser
start "" "http://localhost:8000/src/Frontend/Pages/welcome/welcome.html"

echo.
echo  The app is running. To stop it, close the "FT - PHP server" window
echo  (and the "FT - MySQL" window, if this file started MySQL).
echo.
timeout /t 8
exit /b 0

:stop
echo.
pause
exit /b 1
