<div align="center">
<img src="./assets/images/FT logo.png" width="350px"/>

![HTML](https://img.shields.io/badge/HTML-E34F26?logo=html&logoColor=white)
![CSS](https://img.shields.io/badge/CSS-1572B6?logo=css&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-F7DF1E?logo=javascript&logoColor=black)
![PHP](https://img.shields.io/badge/PHP-3f0452?logo=PHP&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-black?logo=MySQL&logoColor=white)
</div>

## Table of Contents

1. [Introduction](#1-introduction)
   - [Roles of the members](#roles-of-the-members)
2. [Features](#2-features)
3. [Project Structure](#3-project-structure)
4. [How the Frontend Talks to the Backend](#4-how-the-frontend-talks-to-the-backend)
5. [Running Locally](#5-running-locally)
   - [5.1. Before you start (all ways)](#51-before-you-start-all-ways)
   - [5.2. Way 1: using the run script (easiest)](#52-way-1-using-the-run-script-easiest)
   - [5.3. Way 2: using Apache](#53-way-2-using-apache)
   - [5.4. Way 3: using the terminal (no Apache, no copying)](#54-way-3-using-the-terminal-no-apache-no-copying)
   - [5.5. Problems](#55-problems)

---

## 1. Introduction
**Fitness Tracker (FT)** is a web app for tracking meals, exercises, steps, and progress reports. It is the project for the Fundamentals of Web Programming course, made by Group (1):

### Roles of the members

---

| Name | Frontend | Backend | Else |
|---|---|---|---|
| Reda Alqatifi | welcome, home pages | database, home folder, includes(auth, db, response) | SRS, project architecture |
| Hassan Almomatten | reports page | reports folder, includes(helpers, formulas) | --- |
| Mohammed Alkhalifa | registration and profile pages | registraton, profile folders | --- |
| Ahmed Kouzi | exercises page | exercises folder | --- |
| Redwan Talib | diet page | diet folder | --- |

<br>

**Instructor:** Dr. Khalid Riadh

---

## 2. Features

| Page | What it does |
|---|---|
| **Welcome** | Landing page with its own navbar, and links to sign in or register. |
| **Login / Register** | Account forms. |
| **Home** | Daily summary of the user's fitness status. |
| **Diet** | Add, edit, and delete meals, choose a diet mode, and see the daily totals against the targets. |
| **Exercises** | Add, edit, and delete exercises with training days, choose an exercise mode, and enter today's steps (used for the burned calories). |
| **Reports** | Progress reports for a chosen period, including a custom From/To date range. |
| **Profile** | Edit the profile, change the password, or delete the account. |

All pages share a global header and footer, support **dark mode**, and have a **responsive layout**.

---

## 3. Project Structure

```
Fitness Tracker/
├── assets/
│   ├── ER_Diagram.png
│   ├── Logical_Schema.png
│   ├── icons/                      # GitHub, LinkedIn
│   └── images/                     # logo and card images
│
├── docs/
│   ├── SRS - FT (No IDs).docx / .pdf
│   ├── GitHub.docx / .pdf
│   ├── Notes.docx
│   └── edits.md                    # log of the backend-integration changes
│
├── src/
│   ├── Frontend/
│   │   ├── index.html
│   │   ├── global.css              # shared variables and styles
│   │   ├── navbar.css              # global header
│   │   ├── footer.css              # global footer
│   │   ├── main.js                 # dark mode, logout, getFromBackend(), sendToBackend()
│   │   └── Pages/
│   │       ├── welcome/            # welcome.html, welcome.css, welcome_navbar.css, welcome.js
│   │       ├── Forms/              # login.html, register.html, Form.css, Forms.js
│   │       ├── home/               # home.html, home.css, home.js
│   │       ├── diet/               # diet.html, diet.css, diet.js
│   │       ├── exercises/          # exercises.html, exercises.css, exercises.js
│   │       ├── reports/            # reports.html, reports.css, reports.js
│   │       └── profile/            # profile.html, profile.css, profile.js
│   │
│   ├── Backend/
│   │   ├── index.php
│   │   ├── config/
│   │   │   └── config.example.php  # copy to config.php (git-ignored)
│   │   ├── includes/               # db.php, auth.php, response.php, helpers.php, farmulas.php
│   │   ├── Registration/           # login.php, register.php, logout.php
│   │   ├── Home/                   # home.php
│   │   ├── Diet/                   # diet.php, diet_mode.php, meal_add.php, meal_edit.php, meal_delete.php
│   │   ├── Exercises/              # exercises.php, exercise_mode.php, exercise_add.php, exercise_edit.php, exercise_delete.php, steps.php
│   │   ├── Reports/                # reports.php
│   │   └── Profile/                # profile.php, edit_profile.php, change_password.php, delete_account.php
│   │
│   └── Database/
│       └── FT.SQL
│
├── .gitignore
├── run(windows).bat                # run the app on Windows
├── run(mac_linux).sh               # run the app on Linux / macOS
└── README.md
```

---

## 4. How the Frontend Talks to the Backend

Each page calls the PHP files using two shared functions in `main.js`:

| Function | What it does |
|---|---|
| `getFromBackend(api)` | GET request. Returns the JSON, or `null` on 401 (and redirects to the login page). |
| `sendToBackend(api, formData, messageElement, { redirectOn401 })` | POST request. Returns `true`/`false` and shows the backend's `message` in `messageElement`. |

The API paths are written in brackets, for example `../../../Backend/Registration/[login.php]`. The brackets are removed as each PHP file is finished. Until then, the pages fall back to demo data (and `localStorage` for custom exercises), so the frontend works on its own.

See [`docs/edits.md`](./docs/edits.md) for the full list of endpoints and changes.

---

## 5. Running Locally

> The commands below use `C:\xampp`. If XAMPP is installed somewhere else (for example `D:\xampp`), change the path.
>
> Do **not** open the pages by double-clicking the HTML files (`file://`). The PHP files and the login session only work through `http://localhost`.

### 5.1. Before you start (all ways)

1. Install [XAMPP](https://www.apachefriends.org/) (it has PHP + MySQL/MariaDB + Apache).
2. Open the **XAMPP Control Panel** and click **Start** next to **MySQL** (only for Way 2 and Way 3, the run script in Way 1 starts it for you).
3. Copy `src/Backend/config/config.example.php` to `src/Backend/config/config.php` and fill in your database settings (`DB_PASSWORD` is empty by default in XAMPP). `config.php` is git-ignored, so your password is never committed.

### 5.2. Way 1: using the run script (easiest)

If you have the dependencies above, the run script does everything for you: it starts MySQL, imports the database (first time only), starts the PHP server on `http://localhost:8000`, and opens the welcome page.

| OS | File | How to run it |
|---|---|---|
| **Windows** | [`run(windows).bat`](<run(windows).bat>) | Double-click it. |
| **Linux / macOS** | [`run(mac_linux).sh`](<run(mac_linux).sh>) | Open a terminal in the project folder and run `bash "run(mac_linux).sh"`. The quotes are needed because of the `( )` in the name. |

- The scripts look for XAMPP in its default folder (`C:\xampp` or `D:\xampp` on Windows, `/opt/lampp` on Linux, `/Applications/XAMPP/xamppfiles` on macOS). If yours is somewhere else, open the script and write the path in `XAMPP_DIR`.
- On Linux / macOS, if XAMPP is not found, `run(mac_linux).sh` uses the PHP and MySQL / MariaDB installed on the system (for example with Homebrew or `apt`). Starting MySQL may ask for your password (`sudo`).
- To stop the app: on Windows close the **FT - PHP server** window; on Linux / macOS press **Ctrl+C** in the terminal.

### 5.3. Way 2: using Apache

1. Put the project folder inside `C:\xampp\htdocs\`.
2. In the XAMPP Control Panel, click **Start** next to **Apache** (MySQL must be running too).
3. Open `http://localhost/phpmyadmin` → **Import** → choose `src/Database/FT.SQL` → **Go**.
4. Open the app:
   ```
   http://localhost/<project-folder>/src/Frontend/Pages/welcome/welcome.html
   ```

### 5.4. Way 3: using the terminal (no Apache, no copying)

1. Open a terminal **inside the project folder** (the folder that has `src/` and `assets/`).
2. Import the database (first time only, or after `FT.SQL` changes):
   - **cmd:**
     ```
     C:\xampp\mysql\bin\mysql -u root < src\Database\FT.SQL
     ```
   - **PowerShell** (it does not accept `<`, so pass it to cmd):
     ```
     cmd /c "C:\xampp\mysql\bin\mysql -u root < src\Database\FT.SQL"
     ```
3. Check that the tables are there (8 tables):
   ```
   C:\xampp\mysql\bin\mysql -u root -e "USE fitness_tracker; SHOW TABLES;"
   ```
4. Start the PHP server **from the project folder** (not from `src/`, because the pages load images from `assets/`):
   ```
   C:\xampp\php\php -S localhost:8000
   ```
   Keep this terminal open, closing it stops the server.
5. Open the app:
   ```
   http://localhost:8000/src/Frontend/Pages/welcome/welcome.html
   ```

> If your MySQL `root` has a password, add `-p` to the `mysql` commands (for example `mysql -u root -p -e "..."`), and type the password when asked.

### 5.5. Problems

| Problem | Fix |
|---|---|
| XAMPP: `MySQL shutdown unexpectedly` and the log says `Bind on TCP/IP port ... 3306` | Another MySQL is using port 3306 (for example the `MySQL84` Windows service). Open `services.msc`, stop it, and set its **Startup type** to **Manual**. Then start MySQL in XAMPP again. |
| `http://localhost/phpmyadmin` does not open | Apache is not running. Start it in XAMPP, or import with the terminal (5.4). |
| The page says `Could not connect to the database` | MySQL is not running, or `config.php` has a wrong user / password. |
| `Unknown database 'fitness_tracker'` | The database was not imported yet. |
| Something is wrong but no error shows | Press **F12** → **Network** → click the `.php` request → **Response**. PHP errors are written in the `php -S` terminal (Way 1 and Way 3) or in `C:\xampp\apache\logs\error.log` (Way 2). |

> To work on the frontend only, open the HTML pages directly. They use demo data when the backend isn't available.
