import mysql.connector

from data_pipeline.db_connection import connect_database


def main():
    connection = None
    cursor = None
    try:
        connection = connect_database()
        cursor = connection.cursor()
        cursor.execute("SHOW TABLES")
        tables = {row[0] for row in cursor.fetchall()}
        required = {
            "seasons", "clubs", "players", "users", "squads", "squad_players",
            "gameweeks", "fixtures", "player_fixture_stats", "player_price_history",
            "data_updates", "squad_imports", "player_gameweek_stats"
        }
        print("Python database connection successful.")
        for table in sorted(required):
            print(f"- {table}: {'OK' if table in tables else 'MISSING'}")
        if not required.issubset(tables):
            raise SystemExit(1)
    except (mysql.connector.Error, OSError, ValueError, KeyError) as error:
        print(f"Database connection failed: {error}")
        raise SystemExit(1)
    finally:
        if cursor is not None:
            cursor.close()
        if connection is not None:
            connection.close()


if __name__ == "__main__":
    main()
