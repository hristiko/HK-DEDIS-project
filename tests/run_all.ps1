# Run on the local development database with the Version 0.3.1 DEMO data.
# Run each file in its own PHP process and stop at the first failure.
$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent $PSScriptRoot
$files = @(
    "tests/database_connection.php",
    "tests/authentication.php",
    "tests/player_explorer.php",
    "tests/squad_validation.php",
    "tests/squad_management.php",
    "tests/history_data.php",
    "tests/player_history.php",
    "tests/player_comparison.php",
    "tests/dashboard.php",
    "tests/integration.php",
    "tests/transfers_import.php"
)

Push-Location $root
try {
    foreach ($file in $files) {
        Write-Host "`nRunning $file"
        php $file
        if ($LASTEXITCODE -ne 0) {
            throw "Failed: $file"
        }
    }
    Write-Host "`nVersion 0.3.1 checks passed."
} finally {
    Pop-Location
}
