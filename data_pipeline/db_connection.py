import json
import os
from getpass import getpass
from pathlib import Path

import mysql.connector


def connect_database():
    config_dir = Path(__file__).resolve().parent.parent / "config"
    config_file = config_dir / "database.python.local.json"

    if not config_file.exists():
        config_file = config_dir / "database.python.example.json"

    with config_file.open(encoding="utf-8") as file:
        config = json.load(file)

    return mysql.connector.connect(
        host=config["host"],
        port=config["port"],
        database=config["database"],
        user=config["user"],
        password=os.environ.get("FPL_DB_PASSWORD") or getpass("MySQL password: "),
        connection_timeout=5
    )
