
import argparse
import json
import os
from pathlib import Path

import requests
import mysql.connector

if __package__:
    from .db_connection import connect_database
else:
    from db_connection import connect_database


API_URL = "https://fantasy.premierleague.com/api/bootstrap-static/"
CURRENT_SEASON = "2026/27"

SAMPLE_FILE = Path(__file__).parent / "sample_bootstrap.json"

POSITIONS = {
    1: "GK",
    2: "DEF",
    3: "MID",
    4: "FWD"
}


def fetch_fpl_data(use_live_api):
    if use_live_api:
        print("Retrieving data from the FPL API...")

        response = requests.get(API_URL, timeout=30)
        response.raise_for_status()

        return response.json()

    print("Reading synthetic sample data...")

    with SAMPLE_FILE.open("r", encoding="utf-8") as file:
        return json.load(file)


def validate_data(data):
    teams = data["teams"]
    players = data["elements"]

    if not teams or not players:
        raise ValueError("The dataset contains no teams or players.")

    team_ids = set()

    for team in teams:
        team_id = team["id"]

        if type(team_id) is not int or team_id <= 0:
            raise ValueError("Invalid team ID.")

        if team_id in team_ids:
            raise ValueError(f"Duplicate team ID: {team_id}")

        if not team["name"] or not team["short_name"]:
            raise ValueError(f"Invalid team name: {team_id}")

        team_ids.add(team_id)

    player_ids = set()

    for player in players:
        player_id = player["id"]

        if type(player_id) is not int or player_id <= 0:
            raise ValueError("Invalid player ID.")

        if player_id in player_ids:
            raise ValueError(f"Duplicate player ID: {player_id}")

        if player["team"] not in team_ids:
            raise ValueError(f"Unknown club for player {player_id}")

        if player["element_type"] not in POSITIONS:
            raise ValueError(f"Invalid position for player {player_id}")

        if type(player["now_cost"]) is not int or player["now_cost"] <= 0:
            raise ValueError(f"Invalid price for player {player_id}")

        if not player["web_name"]:
            raise ValueError(f"Missing player name: {player_id}")

        for field in [
            "total_points",
            "minutes",
            "goals_scored",
            "assists",
            "clean_sheets",
            "bonus"
        ]:
            value = player.get(field)

            if value is not None:
                if type(value) is not int:
                    raise ValueError(
                        f"Invalid {field} for player {player_id}"
                    )

                if field != "total_points" and value < 0:
                    raise ValueError(
                        f"Negative {field} for player {player_id}"
                    )

        player_ids.add(player_id)

    print("Data validation successful.")


def import_season(cursor, season_name):
    cursor.execute(
        """
        INSERT INTO seasons (name)
        VALUES (%s)
        ON DUPLICATE KEY UPDATE name = name
        """,
        (season_name,)
    )

    cursor.execute(
        "SELECT id FROM seasons WHERE name = %s",
        (season_name,)
    )

    season_id = cursor.fetchone()[0]

    print(f"Season: {season_name}")

    return season_id


def import_clubs(cursor, season_id, teams):
    query = """
        INSERT INTO clubs (
            season_id,
            fpl_id,
            name,
            short_name
        )
        VALUES (
            %(season_id)s,
            %(fpl_id)s,
            %(name)s,
            %(short_name)s
        )
        ON DUPLICATE KEY UPDATE
            name = %(name)s,
            short_name = %(short_name)s
    """

    for team in teams:
        values = {
            "season_id": season_id,
            "fpl_id": team["id"],
            "name": team["name"],
            "short_name": team["short_name"]
        }

        cursor.execute(query, values)

    cursor.execute(
        """
        SELECT fpl_id, id
        FROM clubs
        WHERE season_id = %s
        """,
        (season_id,)
    )

    club_mapping = {
        fpl_id: club_id
        for fpl_id, club_id in cursor.fetchall()
    }

    print(f"Processed {len(teams)} clubs.")

    return club_mapping


def import_players(cursor, season_id, players, club_mapping):
    query = """
        INSERT INTO players (
            season_id,
            club_id,
            fpl_id,
            first_name,
            last_name,
            web_name,
            position,
            price,
            total_points,
            minutes,
            goals,
            assists,
            clean_sheets,
            bonus
        )
        VALUES (
            %(season_id)s,
            %(club_id)s,
            %(fpl_id)s,
            %(first_name)s,
            %(last_name)s,
            %(web_name)s,
            %(position)s,
            %(price)s,
            %(total_points)s,
            %(minutes)s,
            %(goals)s,
            %(assists)s,
            %(clean_sheets)s,
            %(bonus)s
        )
        ON DUPLICATE KEY UPDATE
            club_id = %(club_id)s,
            first_name = %(first_name)s,
            last_name = %(last_name)s,
            web_name = %(web_name)s,
            position = %(position)s,
            price = %(price)s,
            total_points = %(total_points)s,
            minutes = %(minutes)s,
            goals = %(goals)s,
            assists = %(assists)s,
            clean_sheets = %(clean_sheets)s,
            bonus = %(bonus)s
    """

    for player in players:
        values = {
            "season_id": season_id,
            "club_id": club_mapping[player["team"]],
            "fpl_id": player["id"],
            "first_name": player["first_name"],
            "last_name": player["second_name"],
            "web_name": player["web_name"],
            "position": POSITIONS[player["element_type"]],
            "price": player["now_cost"],
            "total_points": player.get("total_points"),
            "minutes": player.get("minutes"),
            "goals": player.get("goals_scored"),
            "assists": player.get("assists"),
            "clean_sheets": player.get("clean_sheets"),
            "bonus": player.get("bonus")
        }

        cursor.execute(query, values)

    print(f"Processed {len(players)} players.")


def main():
    parser = argparse.ArgumentParser()

    parser.add_argument(
        "--live",
        action="store_true",
        help="Retrieve live FPL data when authorized."
    )

    args = parser.parse_args()
    if args.live and os.getenv('FPL_LIVE_AUTHORIZED') != '1':
        parser.error('Live FPL retrieval requires authorization. Use import_history.py for a complete season import.')

    season_name = CURRENT_SEASON if args.live else "DEMO"

    connection = None
    cursor = None

    try:
        data = fetch_fpl_data(args.live)

        validate_data(data)

        connection = connect_database()
        cursor = connection.cursor()

        connection.start_transaction()

        season_id = import_season(cursor, season_name)

        club_mapping = import_clubs(
            cursor,
            season_id,
            data["teams"]
        )

        import_players(
            cursor,
            season_id,
            data["elements"],
            club_mapping
        )

        connection.commit()

        print("\nData import completed successfully.")

    except (
        requests.RequestException,
        mysql.connector.Error,
        ValueError,
        KeyError,
        TypeError,
        OSError
    ) as error:

        if connection is not None:
            connection.rollback()

        print(f"\nData import failed: {error}")

        raise SystemExit(1)

    finally:
        if cursor is not None:
            cursor.close()

        if connection is not None:
            connection.close()


if __name__ == "__main__":
    main()
