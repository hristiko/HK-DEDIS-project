# Run from the project root using the local development database.
# Stop on the first failure.
$files = @(
    "tests/database_connection.php",
    "tests/authentication.php",
    "tests/player_explorer.php",
    "tests/squad_validation.php",
    "tests/squad_management.php"
)

foreach ($file in $files) {
    Write-Host "`nRunning $file"
    php $file
    if ($LASTEXITCODE -ne 0) {
        throw "Failed: $file"
    }
}

Write-Host "`nVersion 0.1 checks passed."
