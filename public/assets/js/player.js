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
    } catch (error) {
        status.textContent = error.message;
        status.classList.add('error-message');
    }
}
loadProfile();
