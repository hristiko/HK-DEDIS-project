# FPL Insight

A DEDIS course project for exploring Fantasy Premier League player statistics and planning hypothetical squads. This is a local development prototype, not a deployed service.

## Requirements

- PHP with PDO MySQL, sessions and JSON
- Python 3 and pip
- MySQL Community Server (tested by the project owner on MySQL 8.4)
- A web browser

## Local setup (Windows PowerShell)

1. Create a database named `fpl_insight` and execute `database/schema.sql` in it using MySQL Workbench. Create a dedicated database user with SELECT, INSERT, UPDATE and DELETE permissions on that database.
2. Copy `config/database.example.php` to `config/local.php` and fill in the database settings. Never commit that file.
3. Copy `config/database.python.example.json` to `config/database.python.local.json` if your Python connection settings differ from the local defaults. The Python scripts prompt for the password; no password is needed in the JSON file.
4. From the project root, run:

```powershell
python -m venv .venv
.\.venv\Scripts\Activate.ps1
python -m pip install -r requirements.txt
php tests/database_connection.php
python -m tests.database_connection
python data_pipeline/import_fpl.py
php -S localhost:8000 -t public
```

Open http://localhost:8000, register a local test account and log in.

The sample importer creates/updates six fictional clubs and 36 fictional players in the DEMO season. Repeated imports update matching records instead of duplicating them. Existing sample values may be updated to match the supplied JSON. No database reset is required.

## Current development stage

- PHP/MySQL connection and relational schema
- Python JSON importer, validation and upserts
- Registration, login, logout and protected player preview API
- Shared page layout, navigation and player preview dashboard

Player Explorer supports name search, club and position filters, price ranges, sorting and pagination. Individual player profiles display the stored season statistics. The Squad Builder supports creating, editing, replacing players in, saving and deleting hypothetical squads. Gameweek history, fixtures, comparison and recommendations are not yet implemented. The dashboard displays up to ten players, not the total number of players in the database.

The application uses synthetic data by default. The optional `--live` importer is reserved for authorized FPL API access and has not been verified here. Scheduled updates and faculty hosting are planned, not implemented.

## Configuration and security

The PHP and Python database settings are separate because they use different configuration formats. Set them to the same database. Keep private files out of Git. The development server is for local use only; production HTTPS, rate limiting and deployment configuration require further work.

## Player Explorer checks

Re-import the corrected demo JSON (Stage A used an incorrect goals key for some players). After importing the demo data, run `php tests/player_explorer.php` from the project root. This read-only integration test checks the actual MySQL queries. Log in and open `/players.php` to test the interface, including player profile links and the empty-results state.

The protected `/api/players.php` endpoint retains the default dashboard preview. Use `?mode=search` for paginated records (parameters `name`, `club`, `position`, `min_price`, `max_price`, `sort`, `direction`, `page`) and `?mode=profile&id=...` for one player. The ID is the internal database ID. Prices in URL filters are in millions of pounds.

## Squad Builder checks

Open `/squads.php` after logging in. Create and name a squad, select players, and save it. A named incomplete or empty draft can be saved. The default budget is £100m and can be changed for each hypothetical squad. Budget and player prices are represented in tenths of a million in the API. On loading saved squads, the application recalculates costs using the latest stored prices; invalid squads are flagged rather than deleted. Refresh the page to obtain updated prices.

Run `php tests/squad_validation.php` to test the rules without connecting to MySQL. Then run `php tests/squad_management.php` on your local development database with the 36-player DEMO dataset imported. This integration test creates two temporary test accounts and squads and cleans them up on completion, including ordinary failures. Do not run it against a production database. It tests ownership, saving, editing, replacement, removal, invalid requests, transaction rollback and deletion. It does not modify existing users, squads or player prices.

The protected `/api/squads.php` endpoint uses GET to load the editor and POST with a valid session token for save and delete actions. The selected player IDs and budget are validated on the server, using the active season and authenticated account. No database migration or new dependency is required for Stage C.
