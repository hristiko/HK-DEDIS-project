async function loadDashboard() {
    const status = document.getElementById('dashboard-status');
    try {
        const response = await fetch('/api/players.php', { cache: 'no-store' });
        if (response.status === 401) {
            window.location.assign('/auth.php');
            return;
        }
        const result = await response.json();
        if (!response.ok || result.status !== 'ok' || !Array.isArray(result.data)) {
            throw new Error(result.message || 'Unable to retrieve players.');
        }
        const players = result.data;
        document.getElementById('dashboard-season').textContent = result.season;
        document.getElementById('dashboard-count').textContent = players.length;
        const leader = players[0];
        document.getElementById('dashboard-leader').textContent =
            leader && leader.total_points !== null ? `${leader.web_name} (${leader.total_points})` : '—';

        const body = document.getElementById('dashboard-rows');
        body.replaceChildren();
        for (const player of players) {
            const price = player.price_millions === null ? '—' : `£${Number(player.price_millions).toFixed(1)}m`;
            const values = [player.club, player.position, price, player.total_points, player.minutes];
            const row = document.createElement('tr');
            const name = document.createElement('td');
            const link = document.createElement('a');
            link.href = '/player.php?id=' + encodeURIComponent(player.id);
            link.textContent = player.web_name;
            name.appendChild(link);
            row.appendChild(name);
            for (const value of values) {
                const cell = document.createElement('td');
                cell.textContent = value ?? '—';
                row.appendChild(cell);
            }
            body.appendChild(row);
        }
        document.getElementById('dashboard-table').hidden = players.length === 0;
        status.textContent = players.length ? `Showing ${players.length} players (preview).` : 'No players available.';
    } catch (error) {
        status.textContent = error.message;
        status.classList.add('error-message');
    }
}

if (document.getElementById('dashboard')) {
    loadDashboard();
}
