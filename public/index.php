
<?php

$appName = 'FPL Insight';
$appVersion = '0.1.0';

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= htmlspecialchars($appName) ?></title>

    <link rel="stylesheet" href="/assets/css/style.css">
    <script src="/assets/js/app.js" defer></script>
</head>
<body>

    <header>
        <h1><?= htmlspecialchars($appName) ?></h1>
        <span>Version <?= htmlspecialchars($appVersion) ?></span>
    </header>

    <main>
        <h2>Fantasy Premier League Analysis</h2>

        <p>Explore player statistics and plan your FPL squads.</p>

        <section>
            <h3>System status</h3>

            <p id="api-status">Checking backend connection...</p>

            <button id="check-api">
                Check backend connection
            </button>
        </section>
    </main>

</body>
</html>
