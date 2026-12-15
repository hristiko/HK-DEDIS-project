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
}
