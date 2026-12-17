function dashboardText(id, value) {
    document.getElementById(id).textContent = value ?? '—';
}

function dashboardPrice(price) {
    return price === null ? '—' : `£${Number(price).toFixed(1)}m`;
}

function dashboardGameweek(number) {
    return number === null ? 'Unavailable' : `GW ${number}`;
}

function dashboardPlayerLink(player) {
    const link = document.createElement('a');
    link.href = '/player.php?id=' + encodeURIComponent(player.id);
    link.textContent = player.web_name;
    return link;
}

function dashboardRows(id, rows, columns, emptyMessage) {
    const body = document.getElementById(id);
    body.replaceChildren();
    if (rows.length === 0) {
        const row = body.insertRow();
        const cell = row.insertCell();
        cell.colSpan = columns;
        cell.textContent = emptyMessage;
        return;
    }
    for (const values of rows) {
        const row = body.insertRow();
        for (const value of values) {
            const cell = row.insertCell();
            if (value instanceof HTMLElement) {
                cell.appendChild(value);
            } else {
                cell.textContent = value ?? '—';
            }
        }
    }
}

function dashboardChart(name, config, hasData) {
    if (!hasData) return;
    const area = document.getElementById(`dashboard-${name}-area`);
    area.hidden = false;
    try {
        new Chart(document.getElementById(`dashboard-${name}-chart`), config);
    } catch (error) {
        area.hidden = true;
        throw error;
    }
}

function dashboardBar(labels, values, label, horizontal = false) {
    return {
        type: 'bar',
        data: { labels, datasets: [{ label, data: values, backgroundColor: '#37003c' }] },
        options: {
            responsive: true, maintainAspectRatio: false,
            indexAxis: horizontal ? 'y' : 'x',
            plugins: { legend: { display: false } },
            scales: { [horizontal ? 'x' : 'y']: { beginAtZero: true } }
        }
    };
}

function renderDashboard(data, season) {
    const summary = data.summary;
    dashboardText('dashboard-season', season);
    dashboardText('dashboard-count', summary.player_count);
    dashboardText('dashboard-clubs', summary.club_count);
    dashboardText('dashboard-completed', summary.completed_gameweeks);
    dashboardText('dashboard-latest', dashboardGameweek(summary.latest_statistics_gameweek));
    dashboardText('dashboard-checked', dashboardGameweek(summary.latest_completed_gameweek));
    dashboardText('dashboard-update', data.update?.last_success_at ?? 'No successful import recorded');
    dashboardText('dashboard-source', data.update?.source === 'DEMO' ? 'Synthetic demo data' : data.update?.source === 'FPL' ? 'FPL API' : data.update?.source ?? 'Unavailable');
    const top = data.top_players;
    dashboardText('dashboard-leader', top.length ? `${top[0].web_name} (${top[0].total_points})` : 'Unavailable');
    dashboardRows('dashboard-rows', top.map(p => [dashboardPlayerLink(p), p.club, p.position,
        dashboardPrice(p.price_millions), p.total_points, p.minutes]), 6, 'No recorded season points.');
    dashboardRows('dashboard-position-rows', data.positions.map(p => [p.position,
        `${p.recorded_count} / ${p.player_count}`, p.average_points === null ? 'Unavailable' : p.average_points.toFixed(2)]), 3, 'No players available.');
    dashboardRows('dashboard-price-rows', data.price_distribution.map(p => [p.range, p.player_count]), 2, 'No prices available.');
    dashboardRows('dashboard-scatter-rows', data.price_points.map(p => [dashboardPlayerLink(p),
        dashboardPrice(p.price_millions), p.total_points]), 3, 'No recorded season points.');
    document.getElementById('dashboard').hidden = false;
    dashboardText('dashboard-status', summary.player_count ? '' : 'No players are stored for the active season. Complete the data import first.');

    const chartStatus = document.getElementById('dashboard-chart-status');
    if (typeof Chart === 'undefined') {
        chartStatus.textContent = 'Charts could not be loaded. The statistical tables are still available.';
        chartStatus.hidden = false;
        return;
    }
    try {
        dashboardChart('top', dashboardBar(top.map(p => p.web_name), top.map(p => p.total_points), 'Season points', true), top.length > 0);
        dashboardChart('position', dashboardBar(data.positions.map(p => p.position), data.positions.map(p => p.average_points), 'Average season points'), data.positions.some(p => p.average_points !== null));
        dashboardChart('price', dashboardBar(data.price_distribution.map(p => p.range), data.price_distribution.map(p => p.player_count), 'Players'), summary.player_count > 0);
        dashboardChart('scatter', {
            type: 'scatter',
            data: { datasets: [{ label: 'Players', backgroundColor: '#37003c',
                data: data.price_points.map(p => ({ x: p.price_millions, y: p.total_points, name: p.web_name })) }] },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: { legend: { display: false }, tooltip: { callbacks: {
                    label: context => `${context.raw.name}: £${context.raw.x.toFixed(1)}m, ${context.raw.y} points`
                } } },
                scales: { x: { title: { display: true, text: 'Price (£m)' } },
                    y: { title: { display: true, text: 'Season points' } } }
            }
        }, data.price_points.length > 0);
    } catch (error) {
        chartStatus.textContent = 'Some charts could not be displayed. The statistical tables are still available.';
        chartStatus.hidden = false;
        console.error(error);
    }
}

async function loadDashboard() {
    const status = document.getElementById('dashboard-status');
    try {
        const response = await fetch('/api/players.php?mode=dashboard', { cache: 'no-store' });
        if (response.status === 401) {
            window.location.assign('/auth.php');
            return;
        }
        const result = await response.json();
        if (!response.ok || result.status !== 'ok' || !result.data) {
            throw new Error(result.message || 'Unable to retrieve dashboard statistics.');
        }
        renderDashboard(result.data, result.season);
    } catch (error) {
        status.textContent = error.message;
        status.classList.add('error-message');
    }
}

if (document.getElementById('dashboard')) {
    loadDashboard();
}
