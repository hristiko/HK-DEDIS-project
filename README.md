# FPL Insight

FPL Insight is a web application for analysing Fantasy Premier League (FPL) player statistics, comparing players, building squads and exploring potential transfers.

The application uses CakePHP for the backend, HTML, CSS and JavaScript for the frontend, Python for data collection and processing, and MySQL for data storage. Player and fixture data are retrieved through the FPL API.

## Requirements

- PHP
- Composer
- Python
- MySQL
- Git

## Installation and setup

### 1. Clone the repository

```bash
git clone https://github.com/hristiko/HK-DEDIS-project.git
cd HK-DEDIS-project
```

### 2. Install PHP dependencies

```bash
composer install
```

### 3. Set up the Python environment

```powershell
python -m venv .venv
.\.venv\Scripts\Activate.ps1
python -m pip install -r requirements.txt
```

### 4. Set up the database

Create a MySQL database and execute the provided `schema.sql` file.

Configure the PHP and Python database connection settings with your database name, host, port, username and password. Both configurations must point to the same database.

### 5. Import FPL data

Once authorised to retrieve FPL data, run:

```powershell
$env:FPL_LIVE_AUTHORIZED = "1"
python -m data_pipeline.import_history
```

Enter the MySQL password when prompted.

The same command can be used to refresh the data.

### 6. Start the application

```powershell
.\bin\cake.bat server -H localhost -p 8000
```

Open the application in your browser at:

http://localhost:8000

## Project information

Developed as part of the Data Engineering and Distributed Information Systems course at the University of Primorska, FAMNIT.