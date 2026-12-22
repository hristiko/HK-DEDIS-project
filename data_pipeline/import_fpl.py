CURRENT_SEASON = "2026/27"


POSITIONS = {
    1: "GK",
    2: "DEF",
    3: "MID",
    4: "FWD"
}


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


def import_clubs(cursor, teams):
    query = """
        INSERT INTO clubs (
            fpl_id,
            name,
            short_name
        )
        VALUES (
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
            "fpl_id": team["id"],
            "name": team["name"],
            "short_name": team["short_name"]
        }

        cursor.execute(query, values)

    cursor.execute(
        """
        SELECT fpl_id, id
        FROM clubs
        """
    )

    club_mapping = {
        fpl_id: club_id
        for fpl_id, club_id in cursor.fetchall()
    }

    print(f"Processed {len(teams)} clubs.")

    return club_mapping


def import_players(cursor, players, club_mapping):
    query = """
        INSERT INTO players (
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
