<?php
declare(strict_types=1);

class PlayerRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    private function playerQuery(): string
    {
        return "SELECT p.id, p.fpl_id, p.first_name, p.last_name,
                       p.web_name, p.position, p.price, p.total_points,
                       p.minutes, p.goals, p.assists, p.clean_sheets,
                       p.bonus, p.club_id, c.name AS club
                " . $this->playerJoins();
    }

    private function playerJoins(): string
    {
        return "FROM players AS p
                JOIN clubs AS c ON p.club_id = c.id
                    AND p.season_id = c.season_id
                JOIN seasons AS s ON p.season_id = s.id
                WHERE s.name = :season";
    }

    public function findPreviewBySeason(string $season): array
    {
        $statement = $this->pdo->prepare(
            $this->playerQuery() . ' ORDER BY p.total_points DESC, p.id ASC LIMIT 10'
        );
        $statement->execute(['season' => $season]);
        return $statement->fetchAll();
    }

    public function findClubs(string $season): array
    {
        $statement = $this->pdo->prepare(
            'SELECT c.id, c.name FROM clubs AS c
             JOIN seasons AS s ON c.season_id = s.id
             WHERE s.name = :season ORDER BY c.name, c.id'
        );
        $statement->execute(['season' => $season]);
        return $statement->fetchAll();
    }

    public function search(string $season, array $filters): array
    {
        $where = '';
        $params = ['season' => $season];

        if ($filters['name'] !== '') {
            // Escape LIKE wildcards so the search treats them as ordinary text.
            $name = strtr($filters['name'], ['!' => '!!', '%' => '!%', '_' => '!_']);
            $where .= " AND (p.web_name LIKE :web_name ESCAPE '!'
                       OR CONCAT(p.first_name, ' ', p.last_name) LIKE :full_name ESCAPE '!')";
            $params['web_name'] = '%' . $name . '%';
            $params['full_name'] = '%' . $name . '%';
        }
        if ($filters['club'] !== null) {
            $where .= ' AND p.club_id = :club';
            $params['club'] = $filters['club'];
        }
        if ($filters['position'] !== '') {
            $where .= ' AND p.position = :position';
            $params['position'] = $filters['position'];
        }
        if ($filters['min_price'] !== null) {
            $where .= ' AND p.price >= :min_price';
            $params['min_price'] = $filters['min_price'];
        }
        if ($filters['max_price'] !== null) {
            $where .= ' AND p.price <= :max_price';
            $params['max_price'] = $filters['max_price'];
        }

        // Use the same filters for the count and the actual player query.
        $count = $this->pdo->prepare('SELECT COUNT(*) ' . $this->playerJoins() . $where);
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $pageSize = 10;
        $pages = max(1, (int) ceil($total / $pageSize));
        $page = min($filters['page'], $pages);
        $offset = ($page - 1) * $pageSize;

        // SQL column names and sort directions cannot be bound as parameters.
        // Only these predefined expressions may be used in ORDER BY.
        $columns = [
            'name' => 'p.web_name', 'price' => 'p.price',
            'points' => 'p.total_points', 'minutes' => 'p.minutes',
            'goals' => 'p.goals', 'assists' => 'p.assists',
            'clean_sheets' => 'p.clean_sheets', 'bonus' => 'p.bonus'
        ];
        $column = $columns[$filters['sort']] ?? $columns['points'];
        $direction = $filters['direction'] === 'asc' ? 'ASC' : 'DESC';

        $sql = $this->playerQuery() . $where .
            " ORDER BY ($column IS NULL) ASC, $column $direction, p.id ASC
              LIMIT :page_size OFFSET :offset";
        $statement = $this->pdo->prepare($sql);
        foreach ($params as $key => $value) {
            $statement->bindValue(':' . $key, $value,
                is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $statement->bindValue(':page_size', $pageSize, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $statement->execute();

        return [
            'data' => $statement->fetchAll(),
            'total' => $total,
            'page' => $page,
            'page_size' => $pageSize,
            'total_pages' => $pages
        ];
    }

    public function findById(string $season, int $id): ?array
    {
        $statement = $this->pdo->prepare($this->playerQuery() . ' AND p.id = :id');
        $statement->execute(['season' => $season, 'id' => $id]);
        $player = $statement->fetch();
        return $player === false ? null : $player;
    }
    // Include every completed and checked gameweek, even if no record exists.
    public function findGameweekHistory(string $season, int $id): array
    {
        $statement = $this->pdo->prepare(
            'SELECT g.gameweek_number, g.name, h.fixture_count,
                    h.total_points, h.minutes, h.goals, h.assists,
                    h.clean_sheets, h.bonus,
                    CASE WHEN s.name = \'DEMO\' THEN (
                        SELECT COUNT(*) FROM fixtures f WHERE f.gameweek_id = g.id
                        AND f.season_id = p.season_id
                        AND (f.home_club_id = p.club_id OR f.away_club_id = p.club_id)
                    ) ELSE NULL END AS expected_demo_fixtures
             FROM players p
             JOIN seasons s ON s.id = p.season_id
             JOIN gameweeks g ON g.season_id = p.season_id
             LEFT JOIN player_gameweek_stats h ON h.player_id = p.id
                 AND h.gameweek_id = g.id AND h.season_id = p.season_id
             WHERE s.name = :season AND p.id = :id
                 AND g.finished = TRUE AND g.data_checked = TRUE
             ORDER BY g.gameweek_number'
        );
        $statement->execute(['season' => $season, 'id' => $id]);
        return $statement->fetchAll();
    }

    public function findRecentTransferData(int $seasonId, array $ids, bool $demo): array
    {
        if ($ids === []) return [];
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $expected = $demo ? ' (SELECT COUNT(*) FROM fixtures f WHERE f.gameweek_id = g.id
            AND f.season_id = p.season_id AND (f.home_club_id = p.club_id OR f.away_club_id = p.club_id)) ' : 'NULL';
        $statement = $this->pdo->prepare(
            "SELECT p.id, p.total_points AS season_points, g.gameweek_number,
                    h.fixture_count, h.total_points, h.minutes, $expected AS expected_demo_fixtures
             FROM players p
             LEFT JOIN gameweeks g ON g.season_id = p.season_id AND g.finished = TRUE AND g.data_checked = TRUE
             LEFT JOIN player_gameweek_stats h ON h.player_id = p.id AND h.gameweek_id = g.id
                 AND h.season_id = p.season_id
             WHERE p.season_id = ? AND p.id IN ($placeholders)
             ORDER BY p.id, g.gameweek_number"
        );
        $statement->execute([$seasonId, ...$ids]);
        $result = [];
        foreach ($statement->fetchAll() as $row) {
            $id = (int) $row['id'];
            if (!isset($result[$id])) $result[$id] = ['total_points' => $row['season_points'], 'weeks' => []];
            if ($row['gameweek_number'] !== null) $result[$id]['weeks'][] = $row;
        }
        return $result;
    }

    public function findPriceHistory(string $season, int $id): array
    {
        $statement = $this->pdo->prepare(
            'SELECT h.observed_on, h.price
             FROM player_price_history h
             JOIN players p ON p.id = h.player_id
             JOIN seasons s ON s.id = p.season_id
             WHERE s.name = :season AND p.id = :id
             ORDER BY h.observed_on'
        );
        $statement->execute(['season' => $season, 'id' => $id]);
        return $statement->fetchAll();
    }

    // Upcoming matches of the current club according to the stored snapshot.
    public function findUpcomingFixtures(string $season, int $id): array
    {
        $statement = $this->pdo->prepare(
            "SELECT f.fpl_id, g.gameweek_number, f.kickoff_time,
                    CASE WHEN f.home_club_id = p.club_id THEN a.name ELSE h.name END AS opponent,
                    CASE WHEN f.home_club_id = p.club_id THEN 'Home' ELSE 'Away' END AS venue
             FROM players p
             JOIN seasons s ON s.id = p.season_id
             JOIN fixtures f ON f.season_id = p.season_id
                 AND (f.home_club_id = p.club_id OR f.away_club_id = p.club_id)
             JOIN clubs h ON h.id = f.home_club_id AND h.season_id = f.season_id
             JOIN clubs a ON a.id = f.away_club_id AND a.season_id = f.season_id
             LEFT JOIN gameweeks g ON g.id = f.gameweek_id AND g.season_id = f.season_id
             WHERE s.name = :season AND p.id = :id AND f.finished = FALSE
             ORDER BY (f.kickoff_time IS NULL), f.kickoff_time,
                      (g.gameweek_number IS NULL), g.gameweek_number, f.fpl_id"
        );
        $statement->execute(['season' => $season, 'id' => $id]);
        return $statement->fetchAll();
    }
    public function findComparisonOptions(string $season): array
    {
        $statement = $this->pdo->prepare(
            'SELECT p.id, p.web_name, p.first_name, p.last_name,
                    p.position, c.name AS club ' . $this->playerJoins() .
            ' ORDER BY p.web_name, p.id'
        );
        $statement->execute(['season' => $season]);
        return $statement->fetchAll();
    }

    public function findDashboardStatistics(string $season): array
    {
        $statement = $this->pdo->prepare('SELECT id FROM seasons WHERE name = :season');
        $statement->execute(['season' => $season]);
        $seasonId = $statement->fetchColumn();
        $seasonId = $seasonId === false ? null : (int) $seasonId;

        $players = $this->dashboardRows(
            'SELECT COUNT(*) AS player_count FROM players WHERE season_id = :season_id',
            $seasonId
        )[0];
        $clubs = $this->dashboardRows(
            'SELECT COUNT(*) AS club_count FROM clubs WHERE season_id = :season_id',
            $seasonId
        )[0];
        $gameweeks = $this->dashboardRows(
            'SELECT COUNT(*) AS completed_gameweeks, MAX(gameweek_number) AS latest_completed_gameweek
             FROM gameweeks WHERE season_id = :season_id AND finished = TRUE AND data_checked = TRUE',
            $seasonId
        )[0];
        $history = $this->dashboardRows(
            'SELECT MAX(gameweek_number) AS latest_statistics_gameweek
             FROM player_gameweek_stats WHERE season_id = :season_id
             AND (total_points IS NOT NULL OR minutes IS NOT NULL OR goals IS NOT NULL
                  OR assists IS NOT NULL OR clean_sheets IS NOT NULL OR bonus IS NOT NULL)',
            $seasonId
        )[0];
        $updates = $this->dashboardRows(
            'SELECT last_success_at, source FROM data_updates WHERE season_id = :season_id',
            $seasonId
        );
        $leaders = $this->dashboardRows(
            'SELECT p.id, p.web_name, c.name AS club, p.position, p.price, p.total_points, p.minutes
             FROM players p JOIN clubs c ON c.id = p.club_id AND c.season_id = p.season_id
             WHERE p.season_id = :season_id AND p.total_points IS NOT NULL
             ORDER BY p.total_points DESC, p.id ASC LIMIT 10',
            $seasonId
        );
        $positions = $this->dashboardRows(
            'SELECT position, COUNT(*) AS player_count, COUNT(total_points) AS recorded_count,
                    AVG(total_points) AS average_points
             FROM players WHERE season_id = :season_id GROUP BY position',
            $seasonId
        );
        $prices = $this->dashboardRows(
            'SELECT CASE WHEN price < 50 THEN 0 WHEN price < 60 THEN 1
                         WHEN price < 70 THEN 2 WHEN price < 80 THEN 3
                         WHEN price < 100 THEN 4 ELSE 5 END AS price_band,
                    COUNT(*) AS player_count
             FROM players WHERE season_id = :season_id GROUP BY price_band ORDER BY price_band',
            $seasonId
        );
        $scatter = $this->dashboardRows(
            'SELECT id, web_name, price, total_points FROM players
             WHERE season_id = :season_id AND total_points IS NOT NULL ORDER BY price, id',
            $seasonId
        );

        return [
            'summary' => array_merge($players, $clubs, $gameweeks, $history),
            'update' => $updates[0] ?? null,
            'top_players' => $leaders,
            'positions' => $positions,
            'price_distribution' => $prices,
            'price_points' => $scatter
        ];
    }

    private function dashboardRows(string $sql, ?int $seasonId): array
    {
        $statement = $this->pdo->prepare($sql);
        $statement->execute(['season_id' => $seasonId]);
        return $statement->fetchAll();
    }

}
