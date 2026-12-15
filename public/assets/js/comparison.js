const comparisonForm = document.getElementById('comparison-form');
const firstSelect = document.getElementById('first-player');
const secondSelect = document.getElementById('second-player');
const compareButton = document.getElementById('compare-button');
const comparisonStatus = document.getElementById('comparison-status');
const comparisonResult = document.getElementById('comparison-result');
const metricSelect = document.getElementById('comparison-metric');
let comparison = null;
let barChart = null;
let lineChart = null;
const comparisonColors = ['#37003c', '#16803c'];

async function getPlayerData(parameters) {
    const response = await fetch('/api/players.php?' + new URLSearchParams(parameters), { cache: 'no-store' });
    if (response.status === 401) {
        window.location.assign('/auth.php');
        throw new Error('Authentication required.');
    }
    const result = await response.json();
    if (!response.ok || result.status !== 'ok') {
        throw new Error(result.message || 'Unable to retrieve player data.');
    }
    return result.data;
}

function showComparisonStatus(message, error = false) {
    comparisonStatus.textContent = message;
    comparisonStatus.className = error ? 'error-message' : 'muted';
}

async function loadComparisonOptions() {
    try {
        const players = await getPlayerData({ mode: 'comparison_options' });
        for (const player of players) {
            const label = `${player.first_name} ${player.last_name} (${player.club}, ${player.position})`;
            for (const select of [firstSelect, secondSelect]) {
                const option = document.createElement('option');
                option.value = player.id;
                option.textContent = label;
                select.appendChild(option);
            }
        }
        if (players.length < 2) {
            showComparisonStatus('At least two players are required to compare.');
            return;
        }
        firstSelect.disabled = secondSelect.disabled = compareButton.disabled = false;
        showComparisonStatus('Choose two different players.');
    } catch (error) {
        showComparisonStatus(error.message, true);
    }
}

comparisonForm.addEventListener('submit', async event => {
    event.preventDefault();
    comparisonResult.hidden = true;
    if (!firstSelect.value || !secondSelect.value || firstSelect.value === secondSelect.value) {
        showComparisonStatus('Choose two different players.', true);
        return;
    }
    firstSelect.disabled = secondSelect.disabled = compareButton.disabled = true;
    showComparisonStatus('Loading comparison...');
    try {
        comparison = await getPlayerData({ mode: 'comparison', first_id: firstSelect.value, second_id: secondSelect.value });
        renderComparison();
        comparisonResult.hidden = false;
        showComparisonStatus('Comparison loaded.');
        // The tables remain usable even when the external chart library is unavailable.
        try {
            renderComparisonCharts();
        } catch (error) {
            showComparisonChartMessage('Charts could not be displayed. The tables are still available.');
        }
    } catch (error) {
        showComparisonStatus(error.message, true);
    } finally {
        firstSelect.disabled = secondSelect.disabled = compareButton.disabled = false;
    }
});

function numberText(value, decimals = 0) {
    return value == null ? '—' : Number(value).toFixed(decimals);
}

function addComparisonRow(body, values) {
    const row = document.createElement('tr');
    for (const value of values) {
        const cell = document.createElement('td');
        cell.textContent = value ?? '—';
        row.appendChild(cell);
    }
    body.appendChild(row);
}

function renderComparison() {
    const [first, second] = comparison;
    const body = document.getElementById('comparison-rows');
    body.replaceChildren();
    document.getElementById('comparison-first-name').textContent = first.player.web_name;
    document.getElementById('comparison-second-name').textContent = second.player.web_name;
    const rows = [
        ['Club', item => item.player.club],
        ['Position', item => item.player.position],
        ['Price', item => `£${numberText(item.player.price_millions, 1)}m`],
        ['Total points', item => item.player.total_points],
        ['Minutes played', item => item.player.minutes],
        ['Goals', item => item.player.goals],
        ['Assists', item => item.player.assists],
        ['Clean sheets', item => item.player.clean_sheets],
        ['Bonus points', item => item.player.bonus],
        ['Average points per recorded GW', item => numberText(item.metrics.average_points, 2)],
        ['Recorded points coverage', item => `${item.metrics.recorded_points_weeks}/${item.metrics.completed_weeks} GW`],
        ['Recent gameweeks', item => item.metrics.recent_gameweeks.join(', ') || '—'],
        ['Last five average points', item => numberText(item.metrics.recent_average_points, 2)],
        ['Last five known points values', item => `${item.metrics.recent_points_weeks}/5 GW`],
        ['Last five total minutes', item => item.metrics.recent_total_minutes],
        ['Last five known minutes values', item => `${item.metrics.recent_minutes_weeks}/5 GW`],
        ['Points per £1m', item => numberText(item.metrics.points_per_million, 2)]
    ];
    for (const [label, read] of rows) {
        addComparisonRow(body, [label, read(first), read(second)]);
    }

    document.getElementById('first-points-heading').textContent = `${first.player.web_name} points`;
    document.getElementById('second-points-heading').textContent = `${second.player.web_name} points`;
    document.getElementById('first-minutes-heading').textContent = `${first.player.web_name} minutes`;
    document.getElementById('second-minutes-heading').textContent = `${second.player.web_name} minutes`;
    const historyBody = document.getElementById('comparison-history-rows');
    historyBody.replaceChildren();
    for (const week of comparisonWeeks()) {
        const a = first.gameweeks.find(record => record.gameweek_number === week);
        const b = second.gameweeks.find(record => record.gameweek_number === week);
        const recorded = (row, key) => row?.[key] ?? (row?.expected_demo_fixtures != null && Number(row.expected_demo_fixtures) === 0 && row.fixture_count == null ? 'Blank' : null);
        addComparisonRow(historyBody, [week, recorded(a, 'total_points'), recorded(b, 'total_points'), recorded(a, 'minutes'), recorded(b, 'minutes')]);
    }
    document.getElementById('comparison-history-note').hidden = comparisonWeeks().length !== 0;
}

function comparisonWeeks() {
    return [...new Set(comparison.flatMap(item => item.gameweeks.map(week => week.gameweek_number)))].sort((a, b) => a - b);
}

function showComparisonChartMessage(message) {
    const status = document.getElementById('comparison-chart-status');
    status.textContent = message;
    status.hidden = false;
    document.getElementById('comparison-charts').hidden = true;
}

function renderComparisonCharts() {
    if (typeof Chart === 'undefined') {
        showComparisonChartMessage('Chart.js is unavailable. The comparison tables are still available.');
        return;
    }
    document.getElementById('comparison-chart-status').hidden = true;
    document.getElementById('comparison-charts').hidden = false;
    renderComparisonBar();
    if (lineChart) { lineChart.destroy(); lineChart = null; }
    const weeks = comparisonWeeks();
    const datasets = comparison.map((item, index) => ({
        label: item.player.web_name,
        data: weeks.map(week => item.gameweeks.find(record => record.gameweek_number === week)?.total_points ?? null),
        borderColor: comparisonColors[index], backgroundColor: comparisonColors[index], spanGaps: false, tension: 0
    }));
    const hasPoints = datasets.some(dataset => dataset.data.some(value => value !== null));
    document.getElementById('comparison-history-empty').hidden = hasPoints;
    document.getElementById('comparison-line-area').hidden = !hasPoints;
    if (hasPoints) {
        lineChart = new Chart(document.getElementById('comparison-line'), {
            type: 'line', data: { labels: weeks.map(week => `GW ${week}`), datasets },
            options: { responsive: true, maintainAspectRatio: false }
        });
    }
}

function renderComparisonBar() {
    if (barChart) { barChart.destroy(); barChart = null; }
    const field = metricSelect.value;
    const values = comparison.map(item => {
        const value = item.player[field] ?? item.metrics[field];
        return value == null ? null : Number(value);
    });
    const hasValues = values.some(value => value !== null);
    document.getElementById('comparison-metric-empty').hidden = hasValues;
    document.getElementById('comparison-bar-area').hidden = !hasValues;
    if (!hasValues) return;
    barChart = new Chart(document.getElementById('comparison-bar'), {
        type: 'bar',
        data: { labels: comparison.map(item => item.player.web_name), datasets: [{
            label: metricSelect.options[metricSelect.selectedIndex].text, data: values, backgroundColor: comparisonColors
        }] },
        options: { responsive: true, maintainAspectRatio: false,
            plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
    });
}

metricSelect.addEventListener('change', () => {
    if (comparison && typeof Chart !== 'undefined') {
        try { renderComparisonBar(); }
        catch (error) { showComparisonChartMessage('Charts could not be displayed. The tables are still available.'); }
    }
});
loadComparisonOptions();
