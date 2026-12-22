"""Import the player snapshot and historical data in one MySQL transaction."""
import argparse
import logging
import os

import mysql.connector
import requests

if __package__:
    from .db_connection import connect_database
    from .import_fpl import (CURRENT_SEASON, validate_data,
                             import_clubs, import_players)
    from .history_data import load_live, validate_history
else:
    from db_connection import connect_database
    from import_fpl import (CURRENT_SEASON, validate_data,
                            import_clubs, import_players)
    from history_data import load_live, validate_history


def import_gameweeks(cursor, gameweeks):
    sql = '''INSERT INTO gameweeks
                 (gameweek_number, name, deadline_time, finished, data_checked)
             VALUES (%s, %s, %s, %s, %s)
             ON DUPLICATE KEY UPDATE name = %s, deadline_time = %s,
                 finished = %s, data_checked = %s'''
    for g in gameweeks:
        values = (g['name'], g['deadline'], g['finished'], g['checked'])
        cursor.execute(sql, (g['number'], *values, *values))
    cursor.execute('SELECT gameweek_number, id FROM gameweeks')
    return dict(cursor.fetchall())


def import_fixtures(cursor, fixtures, clubs, gameweeks):
    sql = '''INSERT INTO fixtures
                 (fpl_id, gameweek_id, home_club_id, away_club_id,
                  kickoff_time, finished, home_score, away_score)
             VALUES (%s, %s, %s, %s, %s, %s, %s, %s)
             ON DUPLICATE KEY UPDATE gameweek_id = %s, home_club_id = %s,
                 away_club_id = %s, kickoff_time = %s, finished = %s,
                 home_score = %s, away_score = %s'''
    for f in fixtures:
        values = (gameweeks.get(f['gameweek']), clubs[f['home']], clubs[f['away']],
                  f['kickoff'], f['finished'], f['home_score'], f['away_score'])
        cursor.execute(sql, (f['fpl_id'], *values, *values))
    cursor.execute('SELECT fpl_id, id FROM fixtures')
    return dict(cursor.fetchall())


def import_statistics(cursor, records, players, fixtures, clubs):
    sql = '''INSERT INTO player_fixture_stats
                 (player_id, fixture_id, club_id, total_points, minutes,
                  goals, assists, clean_sheets, bonus)
             VALUES (%s, %s, %s, %s, %s, %s, %s, %s, %s)
             ON DUPLICATE KEY UPDATE club_id = %s, total_points = %s, minutes = %s,
                 goals = %s, assists = %s, clean_sheets = %s, bonus = %s'''
    for h in records:
        values = (clubs[h['club']], h['total_points'], h['minutes'], h['goals'],
                  h['assists'], h['clean_sheets'], h['bonus'])
        cursor.execute(sql, (players[h['player']], fixtures[h['fixture']],
                             *values, *values))


def import_prices(cursor, records, players):
    sql = '''INSERT INTO player_price_history (player_id, observed_on, price)
             VALUES (%s, %s, %s)
             ON DUPLICATE KEY UPDATE price = %s'''
    for p in records:
        cursor.execute(sql, (players[p['player']], p['date'], p['price'], p['price']))


def main():
    parser = argparse.ArgumentParser(description='Import current snapshot and history.')
    parser.parse_args()
    logging.basicConfig(level=logging.INFO, format='%(levelname)s: %(message)s')
    if os.getenv('FPL_LIVE_AUTHORIZED') != '1':
        parser.error('Set FPL_LIVE_AUTHORIZED=1 when authorized to access the API.')
    connection = None
    cursor = None
    try:
        bootstrap, data = load_live(CURRENT_SEASON)
        validate_data(bootstrap)
        gameweeks, fixtures, records, prices = validate_history(bootstrap, data)
        print('Historical data validation successful.')

        connection = connect_database()
        cursor = connection.cursor()
        connection.start_transaction()
        clubs = import_clubs(cursor, bootstrap['teams'])
        import_players(cursor, bootstrap['elements'], clubs)
        cursor.execute('SELECT fpl_id, id FROM players')
        players = dict(cursor.fetchall())
        gw_mapping = import_gameweeks(cursor, gameweeks)
        fixture_mapping = import_fixtures(cursor, fixtures, clubs, gw_mapping)
        import_statistics(cursor, records, players, fixture_mapping, clubs)
        import_prices(cursor, prices, players)
        cursor.execute('''INSERT INTO data_updates (id, last_success_at)
                          VALUES (1, UTC_TIMESTAMP())
                          ON DUPLICATE KEY UPDATE last_success_at = UTC_TIMESTAMP()''')
        connection.commit()
        logging.info('Processed %d gameweeks, %d fixtures, %d player-fixture records and %d price observations.',
                     len(gameweeks), len(fixtures), len(records), len(prices))
        logging.info('Historical data import completed successfully.')
    except (mysql.connector.Error, requests.RequestException, OSError,
            ValueError, KeyError, TypeError, AttributeError) as error:
        if connection is not None:
            connection.rollback()
        logging.error('Historical import failed: %s', error)
        raise SystemExit(1)
    finally:
        if cursor is not None:
            cursor.close()
        if connection is not None:
            connection.close()


if __name__ == '__main__':
    main()
