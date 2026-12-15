const filters = document.getElementById('player-filters');
const statusMessage = document.getElementById('players-status');
const table = document.getElementById('players-table');
const pagination = document.getElementById('player-pagination');
const previous = document.getElementById('previous-page');
const next = document.getElementById('next-page');
let currentPage = 1;
let appliedFilters = new URLSearchParams(new FormData(filters));
let loading = false;

async function loadPlayers(page = 1) {
    if (loading) return;
    loading = true;
    filters.querySelectorAll('input, select, button').forEach(element => element.disabled = true);
    previous.disabled = true;
    next.disabled = true;
    statusMessage.classList.remove('error-message');
    statusMessage.textContent = 'Loading players...';
    table.hidden = true;
    pagination.hidden = true;

    const query = new URLSearchParams(appliedFilters);
    query.set('mode', 'search');
    query.set('page', page);

    try {
        const response = await fetch('/api/players.php?' + query.toString(), { cache: 'no-store' });
        if (response.status === 401) {
            window.location.assign('/auth.php');
            return;
        }
        const result = await response.json();
        if (!response.ok || result.status !== 'ok') {
            throw new Error(result.message || 'Unable to retrieve players.');
        }
        updateClubs(result.clubs);
        renderPlayers(result.data);
        currentPage = result.page;
        if (result.total === 0) {
            statusMessage.textContent = 'No players match the selected filters.';
            return;
        }
        const start = (result.page - 1) * result.page_size + 1;
        const end = start + result.data.length - 1;
        statusMessage.textContent = `Showing ${start}–${end} of ${result.total} players.`;
        document.getElementById('page-info').textContent = `Page ${result.page} of ${result.total_pages}`;
        previous.disabled = result.page <= 1;
        next.disabled = result.page >= result.total_pages;
        table.hidden = false;
        pagination.hidden = false;
    } catch (error) {
        statusMessage.textContent = error.message;
        statusMessage.classList.add('error-message');
    } finally {
        loading = false;
        filters.querySelectorAll('input, select, button').forEach(element => element.disabled = false);
    }
}

function updateClubs(clubs) {
    const select = document.getElementById('club-filter');
    select.replaceChildren(new Option('All clubs', ''));
    for (const club of clubs) {
        select.add(new Option(club.name, club.id));
    }
    select.value = appliedFilters.get('club') || '';
}

function renderPlayers(players) {
    const body = document.getElementById('player-rows');
    body.replaceChildren();
    for (const player of players) {
        const row = document.createElement('tr');
        const name = document.createElement('td');
        const link = document.createElement('a');
        link.href = '/player.php?id=' + encodeURIComponent(player.id);
        link.textContent = player.web_name;
        name.appendChild(link);
        row.appendChild(name);

        const values = [player.club, player.position,
            `£${Number(player.price_millions).toFixed(1)}m`,
            player.total_points, player.minutes, player.goals, player.assists,
            player.clean_sheets, player.bonus];
        for (const value of values) {
            const cell = document.createElement('td');
            cell.textContent = value ?? '—';
            row.appendChild(cell);
        }
        body.appendChild(row);
    }
}

filters.addEventListener('submit', event => {
    event.preventDefault();
    appliedFilters = new URLSearchParams(new FormData(filters));
    loadPlayers(1);
});
document.getElementById('reset-filters').addEventListener('click', () => {
    filters.reset();
    appliedFilters = new URLSearchParams(new FormData(filters));
    loadPlayers(1);
});
previous.addEventListener('click', () => loadPlayers(currentPage - 1));
next.addEventListener('click', () => loadPlayers(currentPage + 1));
loadPlayers();
