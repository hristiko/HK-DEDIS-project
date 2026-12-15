"""Generate reproducible synthetic history from the existing demo players."""
import json
import random
from datetime import date, datetime, timedelta, timezone
from pathlib import Path

HERE = Path(__file__).parent
METRICS = ['total_points', 'goals_scored', 'assists', 'clean_sheets', 'bonus']


def timestamp(dt):
    return dt.strftime('%Y-%m-%dT%H:%M:%SZ')


def distribute(total, slots, rng, limit=None):
    values = [0] * len(slots)
    if total is None:
        return [None] * len(slots)
    if total < 0:  # Negative points are possible.
        return [-v for v in distribute(-total, slots, rng)]
    for _ in range(total):
        choices = [i for i in range(len(slots))
                   if limit is None or values[i] < limit]
        if not choices:
            raise ValueError('Not enough appearances for demo statistics.')
        values[rng.choice(choices)] += 1
    return values


def generate(bootstrap):
    rng = random.Random(42)
    clubs = [team['id'] for team in bootstrap['teams']]
    if len(clubs) != 6:
        raise ValueError('This demo generator expects six fictional clubs.')

    start = datetime(2026, 8, 15, 15, tzinfo=timezone.utc)
    events = [{'id': gw, 'name': f'Gameweek {gw}',
               'deadline_time': timestamp(start + timedelta(weeks=gw-1, hours=-2)),
               'finished': gw <= 15, 'data_checked': gw <= 15}
              for gw in range(1, 18)]

    # Round-robin pairings: each club plays once per normal gameweek.
    rotation = clubs[:]
    rounds = []
    for _ in range(5):
        rounds.append(list(zip(rotation[:3], reversed(rotation[3:]))))
        rotation = [rotation[0], rotation[-1], *rotation[1:-1]]

    fixtures = []
    for gw in range(1, 18):
        for home, away in rounds[(gw-1) % 5]:
            if ((gw-1)//5) % 2:
                home, away = away, home
            fixtures.append({'id': len(fixtures)+1, 'event': gw,
                             'team_h': home, 'team_a': away,
                             'kickoff_time': timestamp(start + timedelta(weeks=gw-1)),
                             'finished': gw <= 15,
                             'team_h_score': None, 'team_a_score': None})

    # Move one fixture from GW14 to GW13, creating a double and blank
    # gameweek for the affected clubs without changing season totals.
    moved = next(f for f in fixtures if f['event'] == 14)
    moved['event'] = 13
    moved['kickoff_time'] = timestamp(start + timedelta(weeks=12, days=3))

    history = []
    prices = []
    for player in bootstrap['elements']:
        games = sorted([f for f in fixtures if f['finished'] and
                        player['team'] in (f['team_h'], f['team_a'])],
                       key=lambda f: f['kickoff_time'])
        minutes = player['minutes']
        if minutes is None or minutes > 90 * len(games):
            raise ValueError('Demo minutes exceed available fixtures or are missing.')
        played = rng.sample(range(len(games)), (minutes+89)//90)
        mins = [0] * len(games)
        for i in played:
            mins[i] = min(90, minutes)
            minutes -= mins[i]
        stats = {k: distribute(player.get(k), played, rng,
                               {'clean_sheets': 1, 'bonus': 3}.get(k))
                 for k in METRICS}
        for i, f in enumerate(games):
            was_home = player['team'] == f['team_h']
            row = {'element': player['id'], 'fixture': f['id'],
                   'round': f['event'], 'was_home': was_home,
                   'opponent_team': f['team_a'] if was_home else f['team_h'],
                   'minutes': mins[i]}
            for k in METRICS:
                row[k] = (None if player.get(k) is None else
                          stats[k][played.index(i)] if i in played else 0)
            history.append(row)
        # Illustrative observations on fixed dates, not reconstructed live prices.
        for day, delta in [('2026-08-15', -2), ('2026-10-03', 1), ('2026-11-21', 0)]:
            prices.append({'element': player['id'], 'observed_on': day,
                           'price': player['now_cost'] + delta})
    return {'events': events, 'fixtures': fixtures, 'history': history,
            'prices': prices}


if __name__ == '__main__':
    bootstrap = json.loads((HERE / 'sample_bootstrap.json').read_text(encoding='utf-8'))
    data = generate(bootstrap)
    (HERE / 'sample_history.json').write_text(json.dumps(data, indent=2)+'\n', encoding='utf-8')
    print(f"Generated {len(data['events'])} gameweeks, {len(data['fixtures'])} fixtures, "
          f"{len(data['history'])} player-fixture records and {len(data['prices'])} price observations.")
