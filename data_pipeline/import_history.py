"""Import the player snapshot and historical data in one MySQL transaction."""
import argparse
import logging
import os

import mysql.connector
import requests

if __package__:
    from .db_connection import connect_database
    from .import_fpl import (CURRENT_SEASON, validate_data, import_season,
                             import_clubs, import_players)
    from .history_data import load_demo, load_live, validate_history
else:
    from db_connection import connect_database
    from import_fpl import (CURRENT_SEASON, validate_data, import_season,
                            import_clubs, import_players)
    from history_data import load_demo, load_live, validate_history


def import_gameweeks(cursor, season_id, gameweeks):
    sql = '''INSERT INTO gameweeks
                 (season_id, gameweek_number, name, deadline_time, finished, data_checked)
             VALUES (%s, %s, %s, %s, %s, %s)
             ON DUPLICATE KEY UPDATE name = %s, deadline_time = %s,
                 finished = %s, data_checked = %s'''
    for g in gameweeks:
        values = (g['name'], g['deadline'], g['finished'], g['checked'])
        cursor.execute(sql, (season_id, g['number'], *values, *values))
    cursor.execute('SELECT gameweek_number, id FROM gameweeks WHERE season_id = %s',
                   (season_id,))
    return dict(cursor.fetchall())


def import_fixtures(cursor, season_id, fixtures, clubs, gameweeks):
    sql = '''INSERT INTO fixtures
                 (season_id, fpl_id, gameweek_id, home_club_id, away_club_id,
                  kickoff_time, finished, home_score, away_score)
             VALUES (%s, %s, %s, %s, %s, %s, %s, %s, %s)
             ON DUPLICATE KEY UPDATE gameweek_id = %s, home_club_id = %s,
                 away_club_id = %s, kickoff_time = %s, finished = %s,
                 home_score = %s, away_score = %s'''
    for f in fixtures:
        values = (gameweeks.get(f['gameweek']), clubs[f['home']], clubs[f['away']],
                  f['kickoff'], f['finished'], f['home_score'], f['away_score'])
        cursor.execute(sql, (season_id, f['fpl_id'], *values, *values))
    cursor.execute('SELECT fpl_id, id FROM fixtures WHERE season_id = %s', (season_id,))
    return dict(cursor.fetchall())


def import_statistics(cursor, records, players, fixtures):
    sql = '''INSERT INTO player_fixture_stats
                 (player_id, fixture_id, was_home, total_points, minutes,
                  goals, assists, clean_sheets, bonus)
             VALUES (%s, %s, %s, %s, %s, %s, %s, %s, %s)
             ON DUPLICATE KEY UPDATE was_home = %s, total_points = %s, minutes = %s,
                 goals = %s, assists = %s, clean_sheets = %s, bonus = %s'''
    for h in records:
        values = (h['was_home'], h['total_points'], h['minutes'], h['goals'],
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
    mode = parser.add_mutually_exclusive_group()
    mode.add_argument('--live', action='store_true', help='Import the real FPL season (default).')
    mode.add_argument('--demo', action='store_true', help='Import the separate synthetic development season.')
    args = parser.parse_args()
    logging.basicConfig(level=logging.INFO, format='%(levelname)s: %(message)s')
    live = not args.demo
    if live and os.getenv('FPL_LIVE_AUTHORIZED') != '1':
        parser.error('Real FPL retrieval requires authorization. Set FPL_LIVE_AUTHORIZED=1 only after obtaining permission, or use --demo.')
    season = CURRENT_SEASON if live else 'DEMO'
    source = 'FPL' if live else 'DEMO'
    connection = None
    cursor = None
    try:
        print(f'Preparing {source} data for season {season}...')
        bootstrap, data = load_live(CURRENT_SEASON) if live else load_demo()
        validate_data(bootstrap)
        gameweeks, fixtures, records, prices = validate_history(bootstrap, data)
        if live:
            # Avoid inserting a different season under the configured season name.
            first = min(gameweeks, key=lambda g: g['number'])
            if not first['deadline'] or first['deadline'][:4] != season.split('/')[0]:
                raise ValueError('API season does not match CURRENT_SEASON in import_fpl.py.')
        print('Historical data validation successful.')

        connection = connect_database()
        cursor = connection.cursor()
        connection.start_transaction()
        season_id = import_season(cursor, season)
        clubs = import_clubs(cursor, season_id, bootstrap['teams'])
        import_players(cursor, season_id, bootstrap['elements'], clubs)
        cursor.execute('SELECT fpl_id, id FROM players WHERE season_id = %s', (season_id,))
        players = dict(cursor.fetchall())
        gw_mapping = import_gameweeks(cursor, season_id, gameweeks)
        fixture_mapping = import_fixtures(cursor, season_id, fixtures, clubs, gw_mapping)
        import_statistics(cursor, records, players, fixture_mapping)
        import_prices(cursor, prices, players)
        cursor.execute('''INSERT INTO data_updates (season_id, last_success_at, source)
                          VALUES (%s, UTC_TIMESTAMP(), %s)
                          ON DUPLICATE KEY UPDATE last_success_at = UTC_TIMESTAMP(), source = %s''',
                       (season_id, source, source))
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
