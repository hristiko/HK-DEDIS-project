-- Version 0.3: provenance of independent imported squads.
CREATE TABLE IF NOT EXISTS squad_imports (
    squad_id INT UNSIGNED PRIMARY KEY,
    manager_id INT UNSIGNED NOT NULL,
    gameweek_number INT UNSIGNED NOT NULL,
    source VARCHAR(20) NOT NULL,
    FOREIGN KEY (squad_id) REFERENCES squads(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
