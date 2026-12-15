CREATE TABLE IF NOT EXISTS seasons (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(20) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS clubs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    season_id INT UNSIGNED NOT NULL,
    fpl_id INT UNSIGNED NOT NULL,
    name VARCHAR(100) NOT NULL,
    short_name VARCHAR(10) NOT NULL,

    UNIQUE (season_id, fpl_id),

    FOREIGN KEY (season_id)
        REFERENCES seasons(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS players (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    season_id INT UNSIGNED NOT NULL,
    club_id INT UNSIGNED NOT NULL,
    fpl_id INT UNSIGNED NOT NULL,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    web_name VARCHAR(100) NOT NULL,
    position ENUM('GK', 'DEF', 'MID', 'FWD') NOT NULL,
    price INT UNSIGNED NOT NULL,

    total_points INT DEFAULT NULL,
    minutes INT UNSIGNED DEFAULT NULL,
    goals INT UNSIGNED DEFAULT NULL,
    assists INT UNSIGNED DEFAULT NULL,
    clean_sheets INT UNSIGNED DEFAULT NULL,
    bonus INT UNSIGNED DEFAULT NULL,

    UNIQUE (season_id, fpl_id),

    INDEX idx_players_position (position),
    INDEX idx_players_price (price),
    INDEX idx_players_points (total_points),

    FOREIGN KEY (season_id)
        REFERENCES seasons(id),

    FOREIGN KEY (club_id)
        REFERENCES clubs(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS squads (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    season_id INT UNSIGNED NOT NULL,
    name VARCHAR(100) NOT NULL,
    budget INT UNSIGNED NOT NULL DEFAULT 1000,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE CASCADE,

    FOREIGN KEY (season_id)
        REFERENCES seasons(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS squad_players (
    squad_id INT UNSIGNED NOT NULL,
    player_id INT UNSIGNED NOT NULL,

    PRIMARY KEY (squad_id, player_id),

    FOREIGN KEY (squad_id)
        REFERENCES squads(id)
        ON DELETE CASCADE,

    FOREIGN KEY (player_id)
        REFERENCES players(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Version 0.2: additive migration. Run as the database administrator.
-- Select the existing application database before running this file.

CREATE TABLE IF NOT EXISTS gameweeks (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    season_id INT UNSIGNED NOT NULL,
    gameweek_number INT UNSIGNED NOT NULL,
    name VARCHAR(50) NOT NULL,
    deadline_time DATETIME DEFAULT NULL,
    finished BOOLEAN NOT NULL DEFAULT FALSE,
    data_checked BOOLEAN NOT NULL DEFAULT FALSE,
    UNIQUE (season_id, gameweek_number),
    FOREIGN KEY (season_id) REFERENCES seasons(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS fixtures (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    season_id INT UNSIGNED NOT NULL,
    fpl_id INT UNSIGNED NOT NULL,
    gameweek_id INT UNSIGNED DEFAULT NULL,
    home_club_id INT UNSIGNED NOT NULL,
    away_club_id INT UNSIGNED NOT NULL,
    kickoff_time DATETIME DEFAULT NULL,
    finished BOOLEAN NOT NULL DEFAULT FALSE,
    home_score INT UNSIGNED DEFAULT NULL,
    away_score INT UNSIGNED DEFAULT NULL,
    UNIQUE (season_id, fpl_id),
    FOREIGN KEY (season_id) REFERENCES seasons(id),
    FOREIGN KEY (gameweek_id) REFERENCES gameweeks(id),
    FOREIGN KEY (home_club_id) REFERENCES clubs(id),
    FOREIGN KEY (away_club_id) REFERENCES clubs(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS player_fixture_stats (
    player_id INT UNSIGNED NOT NULL,
    fixture_id INT UNSIGNED NOT NULL,
    was_home BOOLEAN NOT NULL,
    total_points INT DEFAULT NULL,
    minutes INT UNSIGNED DEFAULT NULL,
    goals INT UNSIGNED DEFAULT NULL,
    assists INT UNSIGNED DEFAULT NULL,
    clean_sheets INT UNSIGNED DEFAULT NULL,
    bonus INT UNSIGNED DEFAULT NULL,
    PRIMARY KEY (player_id, fixture_id),
    FOREIGN KEY (player_id) REFERENCES players(id),
    FOREIGN KEY (fixture_id) REFERENCES fixtures(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS player_price_history (
    player_id INT UNSIGNED NOT NULL,
    observed_on DATE NOT NULL,
    price INT UNSIGNED NOT NULL,
    PRIMARY KEY (player_id, observed_on),
    FOREIGN KEY (player_id) REFERENCES players(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS data_updates (
    season_id INT UNSIGNED PRIMARY KEY,
    last_success_at DATETIME NOT NULL,
    source VARCHAR(20) NOT NULL,
    FOREIGN KEY (season_id) REFERENCES seasons(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Derived gameweek statistics. No duplicate storage of the totals.
-- If a recorded fixture has an unknown metric, its gameweek sum is unknown.
-- A missing fixture record is NOT automatically a zero-point performance.
CREATE OR REPLACE SQL SECURITY INVOKER VIEW player_gameweek_stats AS
SELECT
    p.season_id,
    p.id AS player_id,
    g.id AS gameweek_id,
    g.gameweek_number,
    COUNT(*) AS fixture_count,
    CASE WHEN COUNT(h.total_points) = COUNT(*) THEN SUM(h.total_points) END AS total_points,
    CASE WHEN COUNT(h.minutes) = COUNT(*) THEN SUM(h.minutes) END AS minutes,
    CASE WHEN COUNT(h.goals) = COUNT(*) THEN SUM(h.goals) END AS goals,
    CASE WHEN COUNT(h.assists) = COUNT(*) THEN SUM(h.assists) END AS assists,
    CASE WHEN COUNT(h.clean_sheets) = COUNT(*) THEN SUM(h.clean_sheets) END AS clean_sheets,
    CASE WHEN COUNT(h.bonus) = COUNT(*) THEN SUM(h.bonus) END AS bonus
FROM player_fixture_stats h
JOIN players p ON p.id = h.player_id
JOIN fixtures f ON f.id = h.fixture_id AND f.season_id = p.season_id
JOIN gameweeks g ON g.id = f.gameweek_id AND g.season_id = p.season_id
WHERE f.finished = TRUE AND g.finished = TRUE AND g.data_checked = TRUE
GROUP BY p.season_id, p.id, g.id, g.gameweek_number;

-- Version 0.3: provenance of independent imported squads.
CREATE TABLE IF NOT EXISTS squad_imports (
    squad_id INT UNSIGNED PRIMARY KEY,
    manager_id INT UNSIGNED NOT NULL,
    gameweek_number INT UNSIGNED NOT NULL,
    source VARCHAR(20) NOT NULL,
    FOREIGN KEY (squad_id) REFERENCES squads(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
