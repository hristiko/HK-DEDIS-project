<?php declare(strict_types=1);

class PlayerRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function findPreviewBySeason(string $season): array
    {
        $sql = "
            SELECT
                p.id,
                p.fpl_id,
                p.first_name,
                p.last_name,
                p.web_name,
                p.position,
                p.price,
                p.total_points,
                p.minutes,
                p.goals,
                p.assists,
                p.clean_sheets,
                p.bonus,
                c.name AS club
            FROM players AS p
            JOIN clubs AS c
                ON p.club_id = c.id
                AND p.season_id = c.season_id
            JOIN seasons AS s
                ON p.season_id = s.id
            WHERE s.name = :season
            ORDER BY p.total_points DESC, p.id ASC
            LIMIT 10
        ";

        $statement = $this->pdo->prepare($sql);

        $statement->execute([
            'season' => $season
        ]);

        return $statement->fetchAll();
    }
}