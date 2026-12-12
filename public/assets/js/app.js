
async function checkBackend() {
    const statusElement = document.getElementById('api-status');

    statusElement.textContent = 'Checking backend connection...';

    try {
        const response = await fetch('/api/health.php');

        if (!response.ok) {
            throw new Error('Backend request failed');
        }

        const data = await response.json();

        statusElement.textContent = data.message;
        statusElement.style.color = 'green';

    } catch (error) {
        statusElement.textContent = 'Backend connection failed';
        statusElement.style.color = 'red';

        console.error(error);
    }
}

document
    .getElementById('check-api')
    .addEventListener('click', checkBackend);

checkBackend();
