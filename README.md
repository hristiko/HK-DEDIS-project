# FPL Insight

Version 0.3 of a DEDIS course project for exploring Fantasy Premier League (FPL) statistics and managing hypothetical squads.

## Features

- User registration, login and logout
- Player search, filtering, sorting and pagination
- Player profiles with gameweek statistics, price history, charts and upcoming fixtures
- Two-player comparison with performance metrics and charts
- Statistical dashboard and latest successful data update
- Squad creation and management with budget, position and club restrictions
- Transfer recommendations and published squad import (demo Manager ID 1001)

## Technologies

PHP, Python, MySQL, HTML, CSS, JavaScript and Chart.js.

## Local setup

1. Create a MySQL database named `fpl_insight` and execute `database/schema.sql` as an administrator. For an existing v0.2 database, execute `database/03_imports.sql` instead.
2. Create a database user with SELECT, INSERT, UPDATE and DELETE permissions on `fpl_insight`.
3. Copy `config/database.example.php` to `config/local.php` and enter your database credentials. If needed, copy `config/database.python.example.json` to `config/database.python.local.json` and adjust the connection settings. Do not commit private configuration files.
4. Run the following commands in PowerShell from the project directory:

```powershell
python -m venv .venv
.\.venv\Scripts\Activate.ps1
python -m pip install -r requirements.txt
python data_pipeline/import_history.py
php -S localhost:8000 -t public
```

Open [http://localhost:8000](http://localhost:8000), register and log in.

The application uses synthetic FPL-style data by default. Live API access requires authorization and is disabled by default for squad import. Chart.js is loaded from a CDN and requires internet access for charts.

## Author

Hristijan Kochovski — MSc Data Science, UP FAMNIT
