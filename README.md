# FPL Insight

A DEDIS project for exploring current-season Fantasy Premier League statistics, comparing players, managing hypothetical squads and receiving transfer recommendations.

Built with CakePHP, PHP, Python, MySQL, JavaScript and Chart.js.

## Setup

Requirements: PHP 8.2 or newer (curl, intl, mbstring, pdo_mysql), Composer, MySQL and Python.

1. For a new database, create `fpl_insight` and execute `database/schema.sql`. Existing databases with the complete schema can be reused.
2. Run `composer install`. Enter your database details in `config/local.php` and copy `config/database.python.example.json` to `config/database.python.local.json` if needed.
3. Install Python dependencies with `python -m pip install -r requirements.txt`.
4. Import authorized FPL data with `python data_pipeline/import_history.py --live` after setting `FPL_LIVE_AUTHORIZED=1`.
5. Start the server with `php -S localhost:8000 -t webroot webroot/index.php`.

Open http://localhost:8000. Live data is the default. For local demonstration data use the importer's `--demo` flag and set `FPL_MODE=demo` before starting PHP. Chart.js is loaded from a CDN.

## Author

Hristijan Kochovski — MSc Data Science, UP FAMNIT
