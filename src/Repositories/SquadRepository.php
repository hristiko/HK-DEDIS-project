<?php
declare(strict_types=1);

class SquadRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function findSeasonId(string $season): ?int
    {
        $statement = $this->pdo->prepare('SELECT id FROM seasons WHERE name = ?');
        $statement->execute([$season]);
        $id = $statement->fetchColumn();
        return $id === false ? null : (int) $id;
    }

    // Only the fields needed by the squad editor are returned.
    public function findPlayers(int $seasonId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT p.id, p.web_name, p.position, p.price, p.club_id,
                    c.name AS club
             FROM players p JOIN clubs c ON c.id = p.club_id
                 AND c.season_id = p.season_id
             WHERE p.season_id = ? ORDER BY p.web_name, p.id'
        );
        $statement->execute([$seasonId]);
        return $statement->fetchAll();
    }

    public function findExternalIds(int $seasonId): array
    {
        $statement = $this->pdo->prepare('SELECT fpl_id, id FROM players WHERE season_id = ?');
        $statement->execute([$seasonId]);
        return array_column($statement->fetchAll(), 'id', 'fpl_id');
    }

    public function findAll(int $userId, int $seasonId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT s.id, s.name, s.budget, i.manager_id, i.gameweek_number, i.source
             FROM squads s LEFT JOIN squad_imports i ON i.squad_id = s.id
             WHERE s.user_id = ? AND s.season_id = ? ORDER BY s.id DESC'
        );
        $statement->execute([$userId, $seasonId]);
        return $statement->fetchAll();
    }

    public function findPlayerIds(int $squadId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT player_id FROM squad_players WHERE squad_id = ? ORDER BY player_id'
        );
        $statement->execute([$squadId]);
        return array_map('intval', $statement->fetchAll(PDO::FETCH_COLUMN));
    }

    public function save(int $userId, int $seasonId, ?int $id,
                         string $name, int $budget, array $playerIds, ?array $origin = null): ?int
    {
        $this->pdo->beginTransaction();
        try {
            if ($id === null) {
                $statement = $this->pdo->prepare(
                    'INSERT INTO squads (user_id, season_id, name, budget) VALUES (?, ?, ?, ?)'
                );
                $statement->execute([$userId, $seasonId, $name, $budget]);
                $id = (int) $this->pdo->lastInsertId();
            } else {
                // Lock and check ownership before changing the squad or its players.
                $statement = $this->pdo->prepare(
                    'SELECT id FROM squads WHERE id = ? AND user_id = ? AND season_id = ? FOR UPDATE'
                );
                $statement->execute([$id, $userId, $seasonId]);
                if ($statement->fetchColumn() === false) {
                    $this->pdo->rollBack();
                    return null;
                }
                $statement = $this->pdo->prepare(
                    'UPDATE squads SET name = ?, budget = ? WHERE id = ? AND user_id = ? AND season_id = ?'
                );
                $statement->execute([$name, $budget, $id, $userId, $seasonId]);
                $statement = $this->pdo->prepare('DELETE FROM squad_players WHERE squad_id = ?');
                $statement->execute([$id]);
            }
            $statement = $this->pdo->prepare(
                'INSERT INTO squad_players (squad_id, player_id) VALUES (?, ?)'
            );
            foreach ($playerIds as $playerId) {
                $statement->execute([$id, $playerId]);
            }
            if ($origin !== null) {
                $statement = $this->pdo->prepare(
                    'INSERT INTO squad_imports (squad_id, manager_id, gameweek_number, source) VALUES (?, ?, ?, ?)'
                );
                $statement->execute([$id, $origin['manager_id'], $origin['gameweek_number'], $origin['source']]);
            }
            $this->pdo->commit();
            return $id;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    public function delete(int $userId, int $seasonId, int $id): bool
    {
        $statement = $this->pdo->prepare(
            'DELETE FROM squads WHERE id = ? AND user_id = ? AND season_id = ?'
        );
        $statement->execute([$id, $userId, $seasonId]);
        return $statement->rowCount() === 1;
    }
}
