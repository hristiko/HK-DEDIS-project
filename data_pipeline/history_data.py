"""Load and validate gameweek, fixture and player history JSON."""
import json
from datetime import date, datetime, timezone
from pathlib import Path
from time import sleep

import requests

HERE = Path(__file__).parent
API_BASE = 'https://fantasy.premierleague.com/api/'
STAT_FIELDS = {
    'total_points': 'total_points',
    'minutes': 'minutes',
    'goals_scored': 'goals',
    'assists': 'assists',
    'clean_sheets': 'clean_sheets',
    'bonus': 'bonus'
}


def load_demo():
    bootstrap = json.loads((HERE / 'sample_bootstrap.json').read_text(encoding='utf-8'))
    history = json.loads((HERE / 'sample_history.json').read_text(encoding='utf-8'))
    return bootstrap, history


def load_live(expected_season):
    # Only use when authorized to retrieve and store FPL data.
    # Requests are sequential; any failure stops the import before writing to MySQL.
    with requests.Session() as session:
        def get_json(endpoint):
            try:
                response = session.get(API_BASE + endpoint, timeout=30,
                                       headers={'Accept': 'application/json'})
                response.raise_for_status()
                return response.json()
            except (requests.RequestException, ValueError) as error:
                raise ValueError(f'FPL request failed for {endpoint}: {error}') from error

        bootstrap = get_json('bootstrap-static/')
        # Check the season before requesting every player's history.
        first = min(bootstrap['events'], key=lambda event: event['id'])
        deadline = utc_datetime(first.get('deadline_time'))
        if not deadline or deadline[:4] != expected_season.split('/')[0]:
            raise ValueError('API season does not match the configured season.')
        if len(bootstrap['teams']) != 20 or len(bootstrap['events']) != 38 or not bootstrap['elements']:
            raise ValueError('The FPL season snapshot is incomplete.')
        print(f"Retrieved {len(bootstrap['elements'])} players, {len(bootstrap['teams'])} clubs and {len(bootstrap['events'])} gameweeks.", flush=True)
        observed_on = datetime.now(timezone.utc).date().isoformat()
        fixtures = get_json('fixtures/')
        history = []
        players = bootstrap['elements']
        for i, player in enumerate(players, 1):
            sleep(1)
            summary = get_json(f"element-summary/{player['id']}/")
            for row in summary['history']:
                if row['element'] != player['id']:
                    raise ValueError('Player history contains an unexpected player ID.')
                history.append(row)
            if i % 50 == 0 or i == len(players):
                print(f'Retrieved history for {i}/{len(players)} players.', flush=True)

    return bootstrap, {
        'events': bootstrap['events'],
        'fixtures': fixtures,
        'history': history,
        'prices': [{'element': p['id'], 'observed_on': observed_on,
                    'price': p['now_cost']} for p in players]
    }


def integer(value, label, minimum=0, nullable=False):
    if value is None and nullable:
        return None
    if type(value) is not int or (minimum is not None and value < minimum):
        raise ValueError(f'Invalid {label}: {value!r}')
    return value


def boolean(value, label):
    if type(value) is not bool:
        raise ValueError(f'Invalid {label}: {value!r}')
    return value


def utc_datetime(value):
    if value is None:
        return None
    dt = datetime.fromisoformat(value.replace('Z', '+00:00'))
    if dt.tzinfo is None:
        raise ValueError('Timestamp must include a time zone.')
    return dt.astimezone(timezone.utc).strftime('%Y-%m-%d %H:%M:%S')


def validate_history(bootstrap, data):
    club_ids = {t['id'] for t in bootstrap['teams']}
    players = {p['id']: p for p in bootstrap['elements']}
    events = {}
    fixtures = {}
    records = []
    prices = []

    for e in data['events']:
        gw = integer(e['id'], 'gameweek', 1)
        if gw in events or not isinstance(e['name'], str) or not e['name']:
            raise ValueError(f'Duplicate or invalid gameweek {gw}.')
        finished = boolean(e['finished'], 'gameweek finished')
        checked = boolean(e['data_checked'], 'gameweek checked')
        if checked and not finished:
            raise ValueError(f'Gameweek {gw} is checked but not finished.')
        events[gw] = {'number': gw, 'name': e['name'],
                      'deadline': utc_datetime(e.get('deadline_time')),
                      'finished': finished, 'checked': checked}
    if not events:
        raise ValueError('No gameweeks found.')

    for f in data['fixtures']:
        fid = integer(f['id'], 'fixture ID', 1)
        gw = integer(f['event'], 'fixture gameweek', 1, nullable=True)
        home = integer(f['team_h'], 'home club', 1)
        away = integer(f['team_a'], 'away club', 1)
        if fid in fixtures or (gw is not None and gw not in events):
            raise ValueError(f'Duplicate fixture or unknown gameweek: {fid}.')
        if home not in club_ids or away not in club_ids or home == away:
            raise ValueError(f'Invalid clubs for fixture {fid}.')
        fixtures[fid] = {'fpl_id': fid, 'gameweek': gw, 'home': home, 'away': away,
                         'kickoff': utc_datetime(f.get('kickoff_time')),
                         'finished': boolean(f['finished'], 'fixture finished'),
                         'home_score': integer(f.get('team_h_score'), 'home score', nullable=True),
                         'away_score': integer(f.get('team_a_score'), 'away score', nullable=True)}
    if not fixtures:
        raise ValueError('No fixtures found.')

    seen = set()
    for h in data['history']:
        pid = integer(h['element'], 'history player', 1)
        fid = integer(h['fixture'], 'history fixture', 1)
        gw = integer(h['round'], 'history gameweek', 1)
        key = (pid, fid)
        if pid not in players or fid not in fixtures or gw not in events or key in seen:
            raise ValueError(f'Unknown or duplicate history record: {key}.')
        seen.add(key)
        f = fixtures[fid]
        if f['gameweek'] != gw:
            raise ValueError(f'Fixture {fid} and history gameweek do not match.')
        # Do not publish provisional statistics from an unfinished gameweek.
        if not (events[gw]['finished'] and events[gw]['checked']):
            continue
        if not f['finished']:
            raise ValueError(f'History points to unfinished fixture {fid}.')
        was_home = boolean(h['was_home'], 'home/away flag')
        opponent = f['away'] if was_home else f['home']
        if integer(h['opponent_team'], 'opponent', 1) != opponent:
            raise ValueError(f'Incorrect opponent for fixture {fid}.')
        # The player's current club is not used to infer their historical club.
        record = {'player': pid, 'fixture': fid, 'was_home': was_home}
        for external, internal in STAT_FIELDS.items():
            record[internal] = integer(h.get(external), external,
                                       None if external == 'total_points' else 0,
                                       nullable=True)
        records.append(record)

    if not records and any(f['finished'] and f['gameweek'] is not None and
                           events[f['gameweek']]['finished'] and
                           events[f['gameweek']]['checked'] for f in fixtures.values()):
        raise ValueError('Completed fixtures exist but no historical records were retrieved.')

    seen = set()
    latest = {}
    for p in data['prices']:
        pid = integer(p['element'], 'price player', 1)
        observed = date.fromisoformat(p['observed_on']).isoformat()
        key = (pid, observed)
        price = integer(p['price'], 'observed price', 1)
        if pid not in players or key in seen:
            raise ValueError(f'Unknown or duplicate price observation: {key}.')
        seen.add(key)
        prices.append({'player': pid, 'date': observed, 'price': price})
        if pid not in latest or observed > latest[pid][0]:
            latest[pid] = (observed, price)
    if set(latest) != set(players):
        raise ValueError('Missing current price observations.')
    for pid, (_, price) in latest.items():
        if price != players[pid]['now_cost']:
            raise ValueError(f'Latest observed price differs from current price for {pid}.')

    return list(events.values()), list(fixtures.values()), records, prices
