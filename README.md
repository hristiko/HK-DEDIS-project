# FPL Insight

A DEDIS project for analysing 2026/27 Fantasy Premier League data and managing hypothetical squads.

CakePHP 5, PHP, Python, MySQL, JavaScript and Chart.js.

## Setup

Requirements: PHP 8.2+ (curl, intl, mbstring, pdo_mysql), Composer, MySQL 8+, Python.

1. Back up your existing database. Create a **new empty** database named `fpl_insight_current` and grant your application user access. Execute `database/schema.sql` in it. The revised schema is not compatible with an existing database; this setup does not transfer existing accounts or squads.
2. Run `composer install --no-dev`. Update `config/local.php` with your database credentials. Copy `config/database.python.example.json` to `config/database.python.local.json` and set the matching connection details.
3. Run `python -m pip install -r requirements.txt`.
4. With authorized FPL access, set `FPL_LIVE_AUTHORIZED=1` in your server environment (PowerShell: `$env:FPL_LIVE_AUTHORIZED = "1"`). Run `python data_pipeline/import_history.py`. Enter the database password when prompted, or supply `FPL_DB_PASSWORD` through the process environment.
5. Start with `php -S localhost:8000 -t webroot webroot/index.php` and open http://localhost:8000.

After restarting, start MySQL, set the API environment flag if needed, and run the PHP command again. Existing data in the new database persists. Run the importer whenever you need to refresh it.

## Author

Hristijan Kochovski — MSc Data Science, UP FAMNIT
