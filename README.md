# FPL Insight

Version 0.3.1 of a DEDIS course project for exploring Fantasy Premier League (FPL) statistics and managing hypothetical squads.

## Features

- User registration, login and logout
- Player search, filtering, sorting and pagination
- Player profiles with gameweek statistics, price history, charts and upcoming fixtures
- Two-player comparison with performance metrics and charts
- Statistical dashboard and latest successful data update
- Squad creation and management with budget, position and club restrictions
- Transfer recommendations and published squad import by FPL Manager ID

## Technologies

PHP, Python, MySQL, HTML, CSS, JavaScript and Chart.js.

## Local setup

1. Create a MySQL database named `fpl_insight` and execute `database/schema.sql` as an administrator. Existing v0.3 databases need no migration.
2. Create a database user with SELECT, INSERT, UPDATE and DELETE permissions on `fpl_insight`.
3. Copy `config/database.example.php` to `config/local.php` and enter your database credentials. If needed, copy `config/database.python.example.json` to `config/database.python.local.json` and adjust the connection settings. Do not commit private configuration files.
4. Run the following commands in PowerShell from the project directory:

```powershell
python -m venv .venv
.\.venv\Scripts\Activate.ps1
python -m pip install -r requirements.txt
$env:FPL_LIVE_AUTHORIZED = "1" # Only after obtaining permission
python data_pipeline/import_history.py --live
php -S localhost:8000 -t public
```

Open [http://localhost:8000](http://localhost:8000), register and log in.

The default season is 2026/27. Authorized FPL data is imported directly from the FPL API. Live squad import retrieves published picks only. For optional demo mode, run `python data_pipeline/import_history.py --demo` and set `$env:FPL_MODE = "demo"` before starting PHP. Chart.js requires internet access.

## Author

Hristijan Kochovski — MSc Data Science, UP FAMNIT
