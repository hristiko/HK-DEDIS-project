<?php
declare(strict_types=1);
namespace App\Model\Table;

use Cake\ORM\Table;
class PlayersTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->belongsTo('Clubs');
        $this->hasMany('PlayerFixtureStats');
        $this->hasMany('PlayerPriceHistory');
    }

    private function queryRows(string $sql, array $params = []): \Cake\Database\StatementInterface
    {
        $types = [];
        foreach ($params as $key => $value) {
            $types[$key] = is_int($value) ? 'integer' : 'string';
        }
        return $this->getConnection()->execute($sql, $params, $types);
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
                WHERE 1=1";
    }

    public function findPreview(): array
    {
        $statement = $this->queryRows(
            $this->playerQuery() . ' ORDER BY p.total_points DESC, p.id ASC LIMIT 10');
        return $statement->fetchAll('assoc');
    }

    public function findClubs(): array
    {
        $statement = $this->queryRows(
            'SELECT c.id, c.name FROM clubs AS c
             ORDER BY c.name, c.id');
        return $statement->fetchAll('assoc');
    }

    public function search(array $filters): array
    {
        $where = '';
        $params = [];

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
        $count = $this->queryRows('SELECT COUNT(*) ' . $this->playerJoins() . $where, $params);
        $total = (int) ($count->fetch('num')[0] ?? 0);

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
        $params['page_size'] = $pageSize;
        $params['offset'] = $offset;
        $statement = $this->queryRows($sql, $params);

        return [
            'data' => $statement->fetchAll('assoc'),
            'total' => $total,
            'page' => $page,
            'page_size' => $pageSize,
            'total_pages' => $pages
        ];
    }

    public function profileById(int $id): ?array
    {
        $statement = $this->queryRows($this->playerQuery() . ' AND p.id = :id', ['id' => $id]);
        $player = $statement->fetch('assoc');
        return $player === false ? null : $player;
    }
    // Include every completed and checked gameweek, even if no record exists.
    public function findGameweekHistory(int $id): array
    {
        $statement = $this->queryRows(
            'SELECT g.gameweek_number, g.name, h.fixture_count,
                    h.total_points, h.minutes, h.goals, h.assists,
                    h.clean_sheets, h.bonus
             FROM players p
             CROSS JOIN gameweeks g
             LEFT JOIN player_gameweek_stats h ON h.player_id = p.id
                 AND h.gameweek_id = g.id
             WHERE p.id = :id
                 AND g.finished = TRUE AND g.data_checked = TRUE
             ORDER BY g.gameweek_number', ['id' => $id]);
        return $statement->fetchAll('assoc');
    }

    public function findRecentTransferData(array $ids): array
    {
        if ($ids === []) return [];
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $statement = $this->queryRows(
            "SELECT p.id, p.total_points AS season_points, g.gameweek_number,
                    h.fixture_count, h.total_points, h.minutes
             FROM players p
             LEFT JOIN gameweeks g ON g.finished = TRUE AND g.data_checked = TRUE
             LEFT JOIN player_gameweek_stats h ON h.player_id = p.id AND h.gameweek_id = g.id
                
             WHERE p.id IN ($placeholders)
             ORDER BY p.id, g.gameweek_number", $ids);
        $result = [];
        foreach ($statement->fetchAll('assoc') as $row) {
            $id = (int) $row['id'];
            if (!isset($result[$id])) $result[$id] = ['total_points' => $row['season_points'], 'weeks' => []];
            if ($row['gameweek_number'] !== null) $result[$id]['weeks'][] = $row;
        }
        return $result;
    }

    public function findPriceHistory(int $id): array
    {
        $statement = $this->queryRows(
            'SELECT h.observed_on, h.price
             FROM player_price_history h
             JOIN players p ON p.id = h.player_id
             WHERE p.id = :id
             ORDER BY h.observed_on', ['id' => $id]);
        return $statement->fetchAll('assoc');
    }

    // Upcoming matches of the current club according to the stored snapshot.
    public function findUpcomingFixtures(int $id): array
    {
        $statement = $this->queryRows(
            "SELECT f.fpl_id, g.gameweek_number, f.kickoff_time,
                    CASE WHEN f.home_club_id = p.club_id THEN a.name ELSE h.name END AS opponent,
                    CASE WHEN f.home_club_id = p.club_id THEN 'Home' ELSE 'Away' END AS venue
             FROM players p
             JOIN fixtures f ON (f.home_club_id = p.club_id OR f.away_club_id = p.club_id)
             JOIN clubs h ON h.id = f.home_club_id
             JOIN clubs a ON a.id = f.away_club_id
             LEFT JOIN gameweeks g ON g.id = f.gameweek_id
             WHERE p.id = :id AND f.finished = FALSE
             ORDER BY (f.kickoff_time IS NULL), f.kickoff_time,
                      (g.gameweek_number IS NULL), g.gameweek_number, f.fpl_id", ['id' => $id]);
        return $statement->fetchAll('assoc');
    }
    public function findComparisonOptions(): array
    {
        $statement = $this->queryRows(
            'SELECT p.id, p.web_name, p.first_name, p.last_name,
                    p.position, c.name AS club ' . $this->playerJoins() .
            ' ORDER BY p.web_name, p.id');
        return $statement->fetchAll('assoc');
    }

    public function findDashboardStatistics(): array
    {
        $players = $this->dashboardRows(
            'SELECT COUNT(*) AS player_count FROM players'
        )[0];
        $clubs = $this->dashboardRows(
            'SELECT COUNT(*) AS club_count FROM clubs'
        )[0];
        $gameweeks = $this->dashboardRows(
            'SELECT COUNT(*) AS completed_gameweeks, MAX(gameweek_number) AS latest_completed_gameweek
             FROM gameweeks WHERE finished = TRUE AND data_checked = TRUE'
        )[0];
        $history = $this->dashboardRows(
            'SELECT MAX(gameweek_number) AS latest_statistics_gameweek
             FROM player_gameweek_stats
             WHERE (total_points IS NOT NULL OR minutes IS NOT NULL OR goals IS NOT NULL
                  OR assists IS NOT NULL OR clean_sheets IS NOT NULL OR bonus IS NOT NULL)'
        )[0];
        $updates = $this->dashboardRows(
            'SELECT last_success_at FROM data_updates WHERE id = 1'
        );
        $leaders = $this->dashboardRows(
            'SELECT p.id, p.web_name, c.name AS club, p.position, p.price, p.total_points, p.minutes
             FROM players p JOIN clubs c ON c.id = p.club_id
             WHERE p.total_points IS NOT NULL
             ORDER BY p.total_points DESC, p.id ASC LIMIT 10'
        );
        $positions = $this->dashboardRows(
            'SELECT position, COUNT(*) AS player_count, COUNT(total_points) AS recorded_count,
                    AVG(total_points) AS average_points
             FROM players GROUP BY position'
        );
        $prices = $this->dashboardRows(
            'SELECT CASE WHEN price < 50 THEN 0 WHEN price < 60 THEN 1
                         WHEN price < 70 THEN 2 WHEN price < 80 THEN 3
                         WHEN price < 100 THEN 4 ELSE 5 END AS price_band,
                    COUNT(*) AS player_count
             FROM players GROUP BY price_band ORDER BY price_band'
        );
        $scatter = $this->dashboardRows(
            'SELECT id, web_name, price, total_points FROM players
             WHERE total_points IS NOT NULL ORDER BY price, id'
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

    private function dashboardRows(string $sql): array
    {
        $statement = $this->queryRows($sql);
        return $statement->fetchAll('assoc');
    }

}

