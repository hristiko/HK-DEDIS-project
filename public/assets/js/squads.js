const editor = document.getElementById('squad-editor');
const message = document.getElementById('squad-message');
const savedSelect = document.getElementById('saved-squads');
const nameInput = document.getElementById('squad-name');
const budgetInput = document.getElementById('squad-budget');
const positionInput = document.getElementById('picker-position');
const searchInput = document.getElementById('picker-search');
const playerSelect = document.getElementById('picker-player');
const addButton = document.getElementById('add-player');
const saveButton = document.getElementById('save-squad');
const deleteButton = document.getElementById('delete-squad');
const newButton = document.getElementById('new-squad');
const positionNames = {GK: 'Goalkeepers', DEF: 'Defenders', MID: 'Midfielders', FWD: 'Forwards'};

let players = [];
let squads = [];
let limits = {};
let clubLimit = 3;
let defaultBudget = 1000;
let squadId = null;
let selected = [];
let replaceId = null;
let dirty = false;
let busy = false;
let importToken = null;
const importButton = document.getElementById('import-button');
const importDisabled = importButton.disabled;

function money(value) {
    return `${value < 0 ? '-' : ''}£${(Math.abs(value) / 10).toFixed(1)}m`;
}

function showMessage(text, error = false) {
    message.textContent = text;
    message.className = error ? 'error-message' : '';
}

async function requestSquads(payload = null) {
    const options = {credentials: 'same-origin', cache: 'no-store'};
    if (payload !== null) {
        options.method = 'POST';
        options.headers = {'Content-Type': 'application/json'};
        options.body = JSON.stringify({...payload, csrf_token: editor.dataset.token});
    }
    const response = await fetch('/api/squads.php', options);
    if (response.status === 401) {
        window.location.assign('/auth.php');
        throw new Error('Authentication required.');
    }
    const result = await response.json();
    if (!response.ok || result.status !== 'ok') {
        throw new Error(result.message || 'Squad request failed.');
    }
    return result;
}

function makeOption(value, label) {
    const option = document.createElement('option');
    option.value = value;
    option.textContent = label;
    return option;
}

async function loadSquads(id = null) {
    const data = await requestSquads();
    players = data.players.map(p => ({...p, id: Number(p.id), price: Number(p.price), club_id: Number(p.club_id)}));
    squads = data.squads;
    limits = data.position_limits;
    clubLimit = data.club_limit;
    defaultBudget = data.default_budget;
    savedSelect.replaceChildren(makeOption('', 'New squad'));
    const summary = document.getElementById('saved-summary');
    summary.replaceChildren();
    for (const squad of squads) {
        const state = squad.validation.errors.length ? 'Needs attention' : (squad.validation.complete ? 'Complete' : 'Incomplete');
        savedSelect.appendChild(makeOption(squad.id, `${squad.name} — ${state}`));
        const item = document.createElement('li');
        item.textContent = `${squad.name}: ${squad.player_ids.length}/15 players, ${money(squad.validation.cost)} cost, ${money(squad.validation.remaining)} remaining — ${state}`;
        summary.appendChild(item);
    }
    if (!squads.length) {
        const item = document.createElement('li');
        item.textContent = 'No saved squads yet.';
        summary.appendChild(item);
    }
    openSquad(id);
    editor.hidden = false;
}

function openSquad(id) {
    const squad = squads.find(s => s.id === id);
    squadId = squad ? squad.id : null;
    importToken = null;
    document.getElementById('import-origin').textContent = squad && squad.manager_id !== null && squad.manager_id !== undefined
        ? `Source: ${squad.source} Manager ${squad.manager_id}, gameweek ${squad.gameweek_number}.` : '';
    selected = squad ? [...squad.player_ids] : [];
    nameInput.value = squad ? squad.name : '';
    budgetInput.value = ((squad ? squad.budget : defaultBudget) / 10).toFixed(1);
    savedSelect.value = squadId === null ? '' : String(squadId);
    dirty = false;
    cancelReplacement();
    searchInput.value = '';
    render();
}

function canDiscard() {
    return !dirty || window.confirm('Discard unsaved squad changes?');
}

function getBudget() {
    const value = budgetInput.value;
    if (!/^\d{1,3}(\.\d)?$/.test(value)) return null;
    const budget = Math.round(Number(value) * 10);
    return budget >= 1 && budget <= 9999 ? budget : null;
}

// The browser mirrors the rules for immediate feedback. PHP checks them again on save.
function evaluateDraft() {
    const counts = {GK: 0, DEF: 0, MID: 0, FWD: 0};
    const clubs = {};
    const errors = [];
    let cost = 0;
    for (const id of selected) {
        const player = players.find(p => p.id === id);
        if (!player) {
            errors.push('A selected player is not available in this season.');
            continue;
        }
        counts[player.position]++;
        clubs[player.club_id] = (clubs[player.club_id] || 0) + 1;
        cost += player.price;
    }
    if (selected.length > 15) errors.push('At most 15 players are allowed.');
    if (new Set(selected).size !== selected.length) errors.push('Duplicate players are not allowed.');
    for (const position of Object.keys(limits)) {
        if (counts[position] > limits[position]) errors.push(`At most ${limits[position]} ${position} players are allowed.`);
    }
    if (Object.values(clubs).some(count => count > clubLimit)) errors.push(`At most ${clubLimit} players from one club are allowed.`);
    const budget = getBudget();
    if (budget === null) errors.push('Enter a valid budget (£0.1m–£999.9m).');
    else if (cost > budget) errors.push('The squad exceeds its budget.');
    return {counts, cost, budget, errors};
}

function actionButton(label, callback) {
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'secondary-button';
    button.textContent = label;
    button.disabled = busy;
    button.addEventListener('click', callback);
    return button;
}

function render() {
    const result = evaluateDraft();
    document.getElementById('squad-count').textContent = `${selected.length} / 15`;
    document.getElementById('squad-cost').textContent = money(result.cost);
    const remaining = document.getElementById('squad-remaining');
    remaining.textContent = result.budget === null ? '—' : money(result.budget - result.cost);
    remaining.classList.toggle('error-message', result.budget !== null && result.cost > result.budget);
    const state = document.getElementById('squad-state');
    state.textContent = result.errors.length ? 'Needs attention — correct the following issues before saving.' :
        (selected.length === 15 ? 'Complete squad' : 'Incomplete squad — can be saved.');
    state.className = result.errors.length ? 'error-message' : (selected.length === 15 ? 'success-message' : 'muted');
    const errors = document.getElementById('squad-errors');
    errors.replaceChildren();
    for (const error of result.errors) {
        const li = document.createElement('li');
        li.textContent = error;
        errors.appendChild(li);
    }
    const positions = document.getElementById('squad-positions');
    positions.replaceChildren();
    for (const position of Object.keys(limits)) {
        const group = document.createElement('div');
        group.className = 'squad-position';
        const title = document.createElement('h3');
        title.textContent = `${positionNames[position]} (${result.counts[position]}/${limits[position]})`;
        group.appendChild(title);
        for (const player of players.filter(p => p.position === position && selected.includes(p.id))) {
            const row = document.createElement('div');
            row.className = 'squad-player';
            const details = document.createElement('span');
            details.textContent = `${player.web_name} · ${player.club} · ${money(player.price)}`;
            const actions = document.createElement('div');
            actions.className = 'squad-actions';
            actions.append(actionButton('Replace', () => startReplacement(player)),
                actionButton('Remove', () => removePlayer(player.id)));
            row.append(details, actions);
            group.appendChild(row);
        }
        positions.appendChild(group);
    }
    // Defensive handling if a selected player no longer belongs to the season.
    for (const id of selected.filter(id => !players.some(p => p.id === id))) {
        const row = document.createElement('div');
        row.textContent = `Unavailable player ${id} `;
        row.appendChild(actionButton('Remove', () => removePlayer(id)));
        positions.appendChild(row);
    }
    importButton.disabled = busy || importDisabled;
    document.getElementById('manager-id').disabled = busy || importDisabled;
    savedSelect.disabled = busy;
    newButton.disabled = busy;
    deleteButton.disabled = busy || squadId === null;
    nameInput.disabled = busy;
    budgetInput.disabled = busy;
    saveButton.disabled = busy || result.errors.length > 0;
    renderPicker();
}

function renderPicker() {
    const query = searchInput.value.trim().toLowerCase();
    const position = positionInput.value;
    const previous = playerSelect.value;
    const matches = players.filter(p => !selected.includes(p.id) &&
        (!position || p.position === position) && p.web_name.toLowerCase().includes(query));
    playerSelect.replaceChildren(makeOption('', 'Select a player'));
    for (const player of matches) {
        playerSelect.appendChild(makeOption(player.id, `${player.web_name} · ${player.club} · ${money(player.price)}`));
    }
    playerSelect.value = matches.some(p => String(p.id) === previous) ? previous : '';
    positionInput.disabled = busy || replaceId !== null;
    searchInput.disabled = busy;
    playerSelect.disabled = busy;
    addButton.disabled = busy || !playerSelect.value || (replaceId === null && selected.length >= 15);
    document.getElementById('cancel-replace').disabled = busy;
}

function startReplacement(player) {
    replaceId = player.id;
    positionInput.value = player.position;
    searchInput.value = '';
    document.getElementById('picker-title').textContent = `Replace ${player.web_name}`;
    addButton.textContent = 'Replace player';
    document.getElementById('cancel-replace').hidden = false;
    renderPicker();
    playerSelect.focus();
}

function cancelReplacement() {
    replaceId = null;
    positionInput.value = '';
    document.getElementById('picker-title').textContent = 'Add player';
    addButton.textContent = 'Add player';
    document.getElementById('cancel-replace').hidden = true;
}

function removePlayer(id) {
    selected = selected.filter(playerId => playerId !== id);
    if (replaceId === id) cancelReplacement();
    dirty = true;
    render();
}

positionInput.addEventListener('change', renderPicker);
searchInput.addEventListener('input', renderPicker);
playerSelect.addEventListener('change', renderPicker);
nameInput.addEventListener('input', () => { dirty = true; });
budgetInput.addEventListener('input', () => { dirty = true; render(); });
document.getElementById('cancel-replace').addEventListener('click', () => { cancelReplacement(); render(); });
addButton.addEventListener('click', () => {
    const id = Number(playerSelect.value);
    if (!players.some(p => p.id === id) || selected.includes(id)) return;
    if (replaceId !== null) {
        selected = selected.map(oldId => oldId === replaceId ? id : oldId);
        cancelReplacement();
    } else if (selected.length < 15) {
        selected.push(id);
    }
    dirty = true;
    render();
});
savedSelect.addEventListener('change', () => {
    if (canDiscard()) openSquad(savedSelect.value ? Number(savedSelect.value) : null);
    else savedSelect.value = squadId === null ? '' : String(squadId);
});
newButton.addEventListener('click', () => { if (canDiscard()) openSquad(null); });

document.getElementById('squad-form').addEventListener('submit', async event => {
    event.preventDefault();
    if (busy) return;
    const result = evaluateDraft();
    if (result.errors.length) return;
    busy = true;
    render();
    let saved = false;
    try {
        const response = await requestSquads({action: 'save', id: squadId,
            name: nameInput.value, budget: result.budget, player_ids: selected, import_token: importToken});
        squadId = response.id;
        dirty = false;
        saved = true;
        await loadSquads(response.id);
        showMessage(response.message);
    } catch (error) {
        showMessage(saved ? 'Squad saved, but the list could not be refreshed. Reload the page.' : error.message, true);
    } finally {
        busy = false;
        render();
    }
});

deleteButton.addEventListener('click', async () => {
    if (busy || squadId === null || !window.confirm('Delete this saved squad? Unsaved edits will also be lost.')) return;
    busy = true;
    render();
    let deleted = false;
    try {
        await requestSquads({action: 'delete', id: squadId});
        deleted = true;
        dirty = false;
        squadId = null;
        await loadSquads();
        showMessage('Squad deleted.');
    } catch (error) {
        showMessage(deleted ? 'Squad deleted, but the list could not be refreshed. Reload the page.' : error.message, true);
    } finally {
        busy = false;
        render();
    }
});

document.getElementById('import-form').addEventListener('submit', async event => {
    event.preventDefault();
    if (busy || importDisabled || !canDiscard()) return;
    const managerId = Number(document.getElementById('manager-id').value);
    if (!Number.isInteger(managerId) || managerId < 1 || managerId > 4294967295) return;
    busy = true;
    render();
    try {
        const response = await requestSquads({action: 'import', manager_id: managerId});
        openSquad(null);
        importToken = response.import_token;
        selected = response.data.player_ids.map(Number);
        nameInput.value = `Imported squad ${managerId}`;
        dirty = true;
        document.getElementById('import-origin').textContent = `Source: ${response.data.source} Manager ${managerId}, gameweek ${response.data.gameweek_number}. Unsaved copy.`;
        showMessage('Squad imported into the editor. Review its current cost and save your copy.');
    } catch (error) {
        showMessage(error.message, true);
    } finally { busy = false; render(); }
});

loadSquads().then(() => showMessage('')).catch(error => showMessage(error.message, true));
