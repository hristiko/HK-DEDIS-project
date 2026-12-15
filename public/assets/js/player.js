async function loadProfile() {
    const status = document.getElementById('profile-status');
    const id = new URLSearchParams(window.location.search).get('id') || '';
    try {
        const query = new URLSearchParams({ mode: 'profile', id });
        const response = await fetch('/api/players.php?' + query.toString(), { cache: 'no-store' });
        if (response.status === 401) {
            window.location.assign('/auth.php');
            return;
        }
        const result = await response.json();
        if (!response.ok || result.status !== 'ok') {
            throw new Error(result.message || 'Unable to retrieve player information.');
        }
        const player = result.data;
        const positions = { GK: 'Goalkeeper', DEF: 'Defender', MID: 'Midfielder', FWD: 'Forward' };
        const fields = {
            'profile-name': player.web_name,
            'profile-full-name': `${player.first_name} ${player.last_name}`,
            'profile-club': player.club,
            'profile-position': positions[player.position] || player.position,
            'profile-price': `£${Number(player.price_millions).toFixed(1)}m`,
            'profile-season': result.season,
            'profile-points': player.total_points,
            'profile-minutes': player.minutes,
            'profile-goals': player.goals,
            'profile-assists': player.assists,
            'profile-clean-sheets': player.clean_sheets,
            'profile-bonus': player.bonus
        };
        for (const [id, value] of Object.entries(fields)) {
            document.getElementById(id).textContent = value ?? '—';
        }
        status.hidden = true;
        document.getElementById('player-profile').hidden = false;
        await loadHistory(id);
    } catch (error) {
        status.textContent = error.message;
        status.classList.add('error-message');
    }
}

async function loadHistory(id) {
    const status = document.getElementById('history-status');
    try {
        const query = new URLSearchParams({ mode: 'history', id });
        const response = await fetch('/api/players.php?' + query, { cache: 'no-store' });
        if (response.status === 401) {
            window.location.assign('/auth.php');
            return;
        }
        const result = await response.json();
        if (!response.ok || result.status !== 'ok') {
            throw new Error(result.message || 'Unable to retrieve history.');
        }
        const { gameweeks, prices, fixtures } = result.data;
        renderHistoryTable('gameweek', gameweeks.map(week => [
            week.gameweek_number, week.expected_demo_fixtures != null && Number(week.expected_demo_fixtures) === 0 && week.fixture_count == null ? 'Confirmed blank' : (week.fixture_count ?? 'No record'), week.total_points,
            week.minutes, week.goals, week.assists, week.clean_sheets, week.bonus
        ]));
        renderHistoryTable('price', prices.map(price => [
            price.observed_on, `£${Number(price.price_millions).toFixed(1)}m`
        ]));
        renderHistoryTable('fixture', fixtures.map(fixture => [
            fixture.gameweek_number ?? 'TBD', fixture.opponent, fixture.venue,
            fixture.kickoff_time ? fixture.kickoff_time.slice(0, 16) : 'TBD'
        ]));
        status.hidden = true;
        document.getElementById('profile-history').hidden = false;
        // Tables remain available if Chart.js cannot be loaded.
        try {
            renderProfileCharts(gameweeks, prices);
        } catch (error) {
            showChartMessage('Charts could not be displayed. The tables below contain the recorded data.');
        }
    } catch (error) {
        status.textContent = error.message;
        status.classList.add('error-message');
    }
}

function renderHistoryTable(prefix, rows) {
    const body = document.getElementById(prefix + '-rows');
    body.replaceChildren();
    for (const values of rows) {
        const row = document.createElement('tr');
        for (const value of values) {
            const cell = document.createElement('td');
            cell.textContent = value ?? '—';
            row.appendChild(cell);
        }
        body.appendChild(row);
    }
    document.getElementById(prefix + '-table').hidden = rows.length === 0;
    document.getElementById(prefix + '-empty').hidden = rows.length !== 0;
}

function showChartMessage(message) {
    const status = document.getElementById('chart-status');
    status.textContent = message;
    status.hidden = false;
    document.getElementById('performance-charts').hidden = true;
}

function renderProfileCharts(gameweeks, prices) {
    if (typeof Chart === 'undefined') {
        showChartMessage('Chart.js is unavailable. The historical tables are still available below.');
        return;
    }
    const labels = gameweeks.map(week => 'GW ' + week.gameweek_number);
    createGameweekChart('points-chart', labels, gameweeks.map(week => week.total_points), 'Points', '#37003c');
    createGameweekChart('cumulative-chart', labels, gameweeks.map(week => week.cumulative_points), 'Recorded points', '#16803c');
    createGameweekChart('minutes-chart', labels, gameweeks.map(week => week.minutes), 'Minutes', '#35618e');

    if (prices.length === 0) {
        showEmptyChart('price-chart');
        return;
    }
    // Use real date spacing rather than treating uneven observations as daily data.
    const observations = prices.map(price => ({
        x: Date.parse(price.observed_on + 'T00:00:00Z'),
        y: Number(price.price_millions)
    }));
    new Chart(document.getElementById('price-chart'), {
        type: 'line',
        data: { datasets: [{ label: 'Price (£m)', data: observations, borderColor: '#37003c', pointRadius: 4, tension: 0 }] },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { display: false }, tooltip: { callbacks: {
                title: items => new Date(items[0].parsed.x).toISOString().slice(0, 10),
                label: item => `£${item.parsed.y.toFixed(1)}m`
            } } },
            scales: {
                x: { type: 'linear', ticks: { maxTicksLimit: 5, callback: value => new Date(value).toISOString().slice(0, 10) } },
                y: { title: { display: true, text: 'Price (£m)' }, ticks: { callback: value => '£' + Number(value).toFixed(1) } }
            }
        }
    });
}

function showEmptyChart(id) {
    const canvas = document.getElementById(id);
    const message = document.createElement('p');
    message.className = 'muted';
    message.textContent = 'No recorded values available.';
    canvas.parentElement.replaceChildren(message);
}

function createGameweekChart(id, labels, values, label, color) {
    if (!values.some(value => value !== null)) {
        showEmptyChart(id);
        return;
    }
    new Chart(document.getElementById(id), {
        type: 'line',
        data: {
            labels,
            datasets: [{ label, data: values, borderColor: color, backgroundColor: color,
                pointRadius: 3, tension: 0, spanGaps: false }]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true, ticks: { precision: 0 }, title: { display: true, text: label } } }
        }
    });
}

loadProfile();
