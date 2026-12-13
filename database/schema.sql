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