#!/usr/bin/env bash

# ! Run this file to start the project (Linux and macOS):
# !   1. finds PHP and MySQL (XAMPP, or the ones installed on the system)
# !   2. starts MySQL (if it is not running)
# !   3. imports the database (only the first time)
# !   4. starts the PHP server on http://localhost:8000
# !   5. opens the welcome page in the browser
#
# ! How to run it (from a terminal):
#       bash "run(mac_linux).sh"
#   or, once:   chmod +x "run(mac_linux).sh"     then:   ./"run(mac_linux).sh"
#   (the quotes are needed because of the ( ) in the name)
#
# ! To stop the app, press Ctrl+C in this terminal.

# ! run everything from the project folder (the folder of this file)
cd "$(dirname "$0")" || exit 1

URL="http://localhost:8000/src/Frontend/Pages/welcome/welcome.html"

stop() {
    echo
    echo "$1"
    exit 1
}

# ////////////////////////////
# ! 1. find PHP and MySQL
# ////////////////////////////

# if XAMPP is somewhere else, write its path here (ex: XAMPP_DIR="/home/me/lampp")
XAMPP_DIR=""

# Linux: /opt/lampp      macOS: /Applications/XAMPP/xamppfiles
if [ -z "$XAMPP_DIR" ] && [ -x "/opt/lampp/bin/php" ]; then
    XAMPP_DIR="/opt/lampp"
fi
if [ -z "$XAMPP_DIR" ] && [ -x "/Applications/XAMPP/xamppfiles/bin/php" ]; then
    XAMPP_DIR="/Applications/XAMPP/xamppfiles"
fi

if [ -n "$XAMPP_DIR" ]; then
    echo "[OK] XAMPP: $XAMPP_DIR"
    # so we can write "php" and "mysql" without the full path
    export PATH="$XAMPP_DIR/bin:$PATH"
else
    echo "[..] XAMPP was not found, using the PHP and MySQL installed on the system"
fi

command -v php >/dev/null 2>&1 || stop "[X] PHP was not found. Install XAMPP (or PHP), or write the XAMPP path in XAMPP_DIR."
command -v mysql >/dev/null 2>&1 || stop "[X] MySQL was not found. Install XAMPP (or MySQL / MariaDB), or write the XAMPP path in XAMPP_DIR."

echo "[OK] PHP: $(command -v php)"

# ////////////////////////////
# ! read the database settings from config.php
# ////////////////////////////

if [ ! -f "src/Backend/config/config.php" ]; then
    cp "src/Backend/config/config.example.php" "src/Backend/config/config.php"
    echo "[OK] config.php was missing, so it was copied from config.example.php"
fi

DB_USER="$(php -r 'require "src/Backend/config/config.php"; echo DB_USER;')"
DB_PASS="$(php -r 'require "src/Backend/config/config.php"; echo DB_PASSWORD;')"
DB_NAME="$(php -r 'require "src/Backend/config/config.php"; echo DB_NAME;')"

[ -n "$DB_USER" ] || stop "[X] Could not read DB_USER from src/Backend/config/config.php"

# the mysql commands read the password from here (so it is not asked every time)
export MYSQL_PWD="$DB_PASS"

# ////////////////////////////
# ! 2. start MySQL
# ////////////////////////////

mysql_is_running() {
    mysqladmin -u "$DB_USER" ping >/dev/null 2>&1
}

if mysql_is_running; then
    echo "[OK] MySQL is already running"
else
    echo "[..] Starting MySQL (it may ask for your password)..."

    if [ -x "$XAMPP_DIR/lampp" ]; then
        # XAMPP on Linux
        sudo "$XAMPP_DIR/lampp" startmysql
    elif [ -x "$XAMPP_DIR/xampp" ]; then
        # XAMPP on macOS
        sudo "$XAMPP_DIR/xampp" startmysql
    elif command -v brew >/dev/null 2>&1; then
        # MySQL / MariaDB installed with Homebrew
        brew services start mysql 2>/dev/null || brew services start mariadb
    elif command -v systemctl >/dev/null 2>&1; then
        # MySQL / MariaDB installed with the Linux package manager
        sudo systemctl start mysql 2>/dev/null || sudo systemctl start mariadb
    fi

    # wait until MySQL answers (max 20 seconds)
    WAITED_SECONDS=0
    until mysql_is_running; do
        WAITED_SECONDS=$((WAITED_SECONDS + 1))
        [ "$WAITED_SECONDS" -ge 20 ] && stop "[X] MySQL did not start. Start it yourself (XAMPP manager), then run this file again."
        sleep 1
    done

    echo "[OK] MySQL started"
fi

# ////////////////////////////
# ! 3. import the database (only if it does not exist yet)
# ////////////////////////////

if mysql -u "$DB_USER" -e "USE $DB_NAME" >/dev/null 2>&1; then
    echo "[OK] Database \"$DB_NAME\" already exists"
else
    echo "[..] Importing src/Database/FT.SQL..."
    mysql -u "$DB_USER" < "src/Database/FT.SQL" \
        || stop "[X] The import failed. Check the user and password in src/Backend/config/config.php"
    echo "[OK] Database imported"
fi

# ////////////////////////////
# ! 5. open the browser (after the server starts)
# ////////////////////////////

open_browser() {
    sleep 1
    if command -v open >/dev/null 2>&1 && [ "$(uname)" = "Darwin" ]; then
        open "$URL"                         # macOS
    elif command -v xdg-open >/dev/null 2>&1; then
        xdg-open "$URL" >/dev/null 2>&1     # Linux
    else
        echo "[!] Open this link in your browser: $URL"
    fi
}

# ////////////////////////////
# ! 4. start the PHP server
# ////////////////////////////

# is something already listening on port 8000?
if php -r 'exit(@fsockopen("127.0.0.1", 8000) ? 0 : 1);'; then
    echo "[OK] Something is already running on port 8000, using it"
    open_browser
    exit 0
fi

echo "[OK] PHP server starting on http://localhost:8000"
echo
echo " The app is running. To stop it, press Ctrl+C."
echo " (If this file started MySQL, it keeps running. Stop it from XAMPP if you want.)"
echo

open_browser &

# keeps running in this terminal until Ctrl+C
php -S localhost:8000
