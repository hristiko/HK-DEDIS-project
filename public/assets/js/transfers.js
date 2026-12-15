const squadSelect = document.getElementById('transfer-squad');
const playerSelect = document.getElementById('transfer-player');
const submit = document.getElementById('transfer-submit');
const message = document.getElementById('transfer-message');
const results = document.getElementById('transfer-results');
let squads = [];
let players = [];
let busy = false;

function option(value, label) {
    const item = document.createElement('option');
    item.value = value;
    item.textContent = label;
    return item;
}
function money(value) { return `${value < 0 ? '-' : ''}£${(Math.abs(value) / 10).toFixed(1)}m`; }
async function request(url) {
    const response = await fetch(url, {credentials: 'same-origin', cache: 'no-store'});
    if (response.status === 401) window.location.assign('/auth.php');
    const data = await response.json();
    if (!response.ok || data.status !== 'ok') throw new Error(data.message || 'Request failed.');
    return data;
}
function updateSubmit() { submit.disabled = busy || !squadSelect.value || !playerSelect.value; }
function loadMembers() {
    results.hidden = true;
    const squad = squads.find(s => String(s.id) === squadSelect.value);
    playerSelect.replaceChildren(option('', 'Select a player'));
    if (squad) {
        for (const id of squad.player_ids) {
            const player = players.find(p => Number(p.id) === Number(id));
            if (player) playerSelect.appendChild(option(id, `${player.web_name} · ${player.position} · ${money(player.price)}`));
        }
        message.textContent = `${squad.player_ids.length}/15 players · ${money(squad.validation.remaining)} remaining before replacement.`;
    } else message.textContent = 'Select a saved squad.';
    updateSubmit();
}
function renderRecommendations(data) {
    const cards = document.getElementById('transfer-cards');
    cards.replaceChildren();
    document.getElementById('transfer-count').textContent = `${data.eligible_count} eligible replacement players.`;
    for (const [key, title, unit] of [['season_points', 'Highest season points', 'points'], ['recent_form', 'Best recent form', 'points per GW'], ['playing_time', 'Most recent playing time', 'minutes']]) {
        const card = document.createElement('div');
        card.className = 'squad-position';
        const heading = document.createElement('h3'); heading.textContent = title; card.append(heading);
        const player = data.recommendations[key];
        if (player === null) {
            const p = document.createElement('p'); p.textContent = 'No eligible player with a known value.'; card.append(p);
        } else {
            const link = document.createElement('a'); link.href = `/player.php?id=${encodeURIComponent(player.id)}`; link.textContent = player.web_name;
            const info = document.createElement('p'); info.textContent = `${player.club} · ${money(player.price)}`;
            const score = document.createElement('p'); score.textContent = `${Number(player.score).toFixed(key === 'recent_form' ? 2 : 0)} ${unit}`;
            const remaining = document.createElement('p'); remaining.textContent = `${money(player.remaining_budget)} remaining after replacement`;
            card.append(link, info, score, remaining);
        }
        cards.append(card);
    }
    results.hidden = false;
}
squadSelect.addEventListener('change', loadMembers);
playerSelect.addEventListener('change', () => { results.hidden = true; updateSubmit(); });
document.getElementById('transfer-form').addEventListener('submit', async event => {
    event.preventDefault();
    if (busy) return;
    busy = true; squadSelect.disabled = playerSelect.disabled = true; updateSubmit();
    results.hidden = true; message.textContent = 'Finding eligible players...';
    try {
        const query = new URLSearchParams({squad_id: squadSelect.value, player_id: playerSelect.value});
        const response = await request(`/api/transfers.php?${query}`);
        renderRecommendations(response.data); message.textContent = 'Recommendations use the saved squad.';
    } catch (error) { message.textContent = error.message; }
    finally { busy = false; squadSelect.disabled = playerSelect.disabled = false; updateSubmit(); }
});
request('/api/squads.php').then(data => {
    squads = data.squads; players = data.players;
    for (const squad of squads) squadSelect.appendChild(option(squad.id, squad.name));
    message.textContent = squads.length ? 'Select a saved squad.' : 'Create and save a squad first.';
}).catch(error => { message.textContent = error.message; });
