"""Run only with the local development database and FPL_MODE=demo."""
import re
import secrets
import requests

base = 'http://localhost:8000'
session = requests.Session()

def get(path, status=200):
    response = session.get(base + path, allow_redirects=False)
    assert response.status_code == status, (path, response.status_code)
    return response.json() if path.startswith('/api') else response.text

def post(path, status=200, **values):
    values.setdefault('csrf_token', token)
    response = session.post(base + '/api/' + path, json=values)
    assert response.status_code == status, (path, response.status_code, response.text[:150])
    return response.json()

def csrf(html):
    return re.search(r'name="csrf_token"\s*value="([^"]+)"', html)[1]

get('/api/players', 401)
get('/players', 302)
get('/api/health')
get('/assets/js/auth.js')
token = csrf(get('/auth?mode=register'))
credentials = dict(email=secrets.token_hex(7) + '@example.test', password='Temporary-password-123')
post('auth', 403, action='register', csrf_token='invalid', **credentials)
post('auth', 201, action='register', **credentials)
post('auth', 409, action='register', **credentials)
post('auth', 401, action='login', email=credentials['email'], password='invalid')
sid = session.cookies.get('FPLINSIGHT')
user = post('auth', action='login', **credentials)
assert 'password_hash' not in user['user'] and session.cookies.get('FPLINSIGHT') != sid
post('squads', 403, action='save')
token = csrf(get('/'))
for path in ('players', 'player?id=1', 'comparison', 'squads', 'transfers'):
    get('/' + path)
for mode in ('preview', 'dashboard', 'comparison_options', 'search&page=2&position=MID'):
    get('/api/players?mode=' + mode)
ids = [a['id'] for a in get('/api/players')['data']]
for mode in ('history', 'profile'):
    get('/api/players?mode=' + mode + '&id=' + str(ids[0]))
get('/api/players?mode=comparison&first_id=%s&second_id=%s' % tuple(ids[:2]))
get('/api/squads')
draft = post('squads', action='import', manager_id=1001)
args = dict(action='save', player_ids=draft['data']['player_ids'],
            name='Temporary squad', budget=1000, import_token=draft['import_token'])
squad_id = post('squads', 201, **args)['id']
post('squads', 422, **args)
assert get('/api/squads')['squads'][0]['manager_id'] == 1001
get('/api/transfers?squad_id=%s&player_id=%s' % (squad_id, args['player_ids'][0]))
post('squads', action='delete', id=squad_id)
post('auth', action='logout')
get('/api/squads', 401)
print('HTTP checks passed.')
