<?php
declare(strict_types=1);
namespace App\Services;

use App\Model\Table\PlayersTable;
use InvalidArgumentException;
class PlayerService
{
    private PlayersTable $repository;

    public function __construct(PlayersTable $repository)
    {
        $this->repository = $repository;
    }

    private function preparePlayer(array $player): array
    {
        $player['price'] = (int) $player['price'];
        $player['price_millions'] = $player['price'] / 10;
        return $player;
    }

    public function getPreview(string $season): array
    {
        return array_map([$this, 'preparePlayer'],
            $this->repository->findPreviewBySeason($season));
    }

    // URL parameters arrive as strings. Reject arrays and invalid values.
    private function readParameter(array $input, string $key, string $default = ''): string
    {
        $value = $input[$key] ?? $default;
        if (!is_string($value)) {
            throw new InvalidArgumentException('Invalid ' . $key . '.');
        }
        return trim($value);
    }

    private function positiveInteger(string $value, string $label): int
    {
        $number = filter_var($value, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 2147483647]
        ]);
        if ($number === false) {
            throw new InvalidArgumentException('Invalid ' . $label . '.');
        }
        return $number;
    }

    private function parsePrice(string $value): ?int
    {
        if ($value === '') {
            return null;
        }
        if (!preg_match('/^\d{1,3}(\.\d)?$/D', $value)) {
            throw new InvalidArgumentException('Prices must be non-negative with at most one decimal place.');
        }
        return (int) round((float) $value * 10);
    }

    public function getSearch(string $season, array $input): array
    {
        $name = $this->readParameter($input, 'name');
        $club = $this->readParameter($input, 'club');
        $position = $this->readParameter($input, 'position');
        $sort = $this->readParameter($input, 'sort', 'points');
        $direction = $this->readParameter($input, 'direction', 'desc');
        $page = $this->positiveInteger($this->readParameter($input, 'page', '1'), 'page');
        $minPrice = $this->parsePrice($this->readParameter($input, 'min_price'));
        $maxPrice = $this->parsePrice($this->readParameter($input, 'max_price'));

        if (strlen($name) > 200) {
            throw new InvalidArgumentException('Search text is too long.');
        }
        if (!in_array($position, ['', 'GK', 'DEF', 'MID', 'FWD'], true)) {
            throw new InvalidArgumentException('Invalid position.');
        }
        if (!in_array($sort, ['name', 'price', 'points', 'minutes', 'goals', 'assists', 'clean_sheets', 'bonus'], true)) {
            throw new InvalidArgumentException('Invalid sort field.');
        }
        if (!in_array($direction, ['asc', 'desc'], true)) {
            throw new InvalidArgumentException('Invalid sort direction.');
        }
        if ($minPrice !== null && $maxPrice !== null && $minPrice > $maxPrice) {
            throw new InvalidArgumentException('Minimum price cannot exceed maximum price.');
        }

        $filters = [
            'name' => $name,
            'club' => $club === '' ? null : $this->positiveInteger($club, 'club'),
            'position' => $position,
            'min_price' => $minPrice,
            'max_price' => $maxPrice,
            'sort' => $sort,
            'direction' => $direction,
            'page' => $page
        ];
        $result = $this->repository->search($season, $filters);
        $result['data'] = array_map([$this, 'preparePlayer'], $result['data']);
        $result['clubs'] = $this->repository->findClubs($season);
        return $result;
    }

    public function getProfile(string $season, array $input): ?array
    {
        $id = $this->positiveInteger($this->readParameter($input, 'id'), 'player ID');
        $player = $this->repository->profileById($season, $id);
        return $player === null ? null : $this->preparePlayer($player);
    }
    public function getHistory(string $season, array $input): ?array
    {
        $id = $this->positiveInteger($this->readParameter($input, 'id'), 'player ID');
        if ($this->repository->profileById($season, $id) === null) {
            return null;
        }

        $gameweeks = $this->repository->findGameweekHistory($season, $id);
        $runningPoints = 0;
        foreach ($gameweeks as &$week) {
            foreach (['gameweek_number', 'fixture_count', 'total_points', 'minutes',
                      'goals', 'assists', 'clean_sheets', 'bonus'] as $field) {
                // SQL SUM values may be returned as strings; preserve NULL.
                $week[$field] = $week[$field] === null ? null : (int) $week[$field];
            }
            // Sum known recorded points, leaving a gap for unknown weeks.
            if ($week['total_points'] === null) {
                $week['cumulative_points'] = null;
            } else {
                $runningPoints += $week['total_points'];
                $week['cumulative_points'] = $runningPoints;
            }
        }
        unset($week);

        $prices = $this->repository->findPriceHistory($season, $id);
        foreach ($prices as &$price) {
            $price['price'] = (int) $price['price'];
            $price['price_millions'] = $price['price'] / 10;
        }
        unset($price);

        return [
            'gameweeks' => $gameweeks,
            'prices' => $prices,
            'fixtures' => $this->repository->findUpcomingFixtures($season, $id)
        ];
    }
    public function getComparisonOptions(string $season): array
    {
        return $this->repository->findComparisonOptions($season);
    }

    public function getComparison(string $season, array $input): ?array
    {
        $firstId = $this->positiveInteger($this->readParameter($input, 'first_id'), 'first player ID');
        $secondId = $this->positiveInteger($this->readParameter($input, 'second_id'), 'second player ID');
        if ($firstId === $secondId) {
            throw new InvalidArgumentException('Choose two different players.');
        }

        $players = [];
        foreach ([$firstId, $secondId] as $id) {
            $player = $this->repository->profileById($season, $id);
            if ($player === null) {
                return null;
            }
            $player = $this->preparePlayer($player);
            $weeks = $this->repository->findGameweekHistory($season, $id);
            foreach ($weeks as &$week) {
                foreach (['gameweek_number', 'total_points', 'minutes'] as $field) {
                    $week[$field] = $week[$field] === null ? null : (int) $week[$field];
                }
            }
            unset($week);
            $players[] = [
                'player' => $player,
                'metrics' => self::calculateMetrics($player, $weeks),
                'gameweeks' => $weeks
            ];
        }
        return $players;
    }

    // Gameweeks are ordered chronologically and already aggregated by SQL.
    public static function calculateMetrics(array $player, array $weeks): array
    {
        $points = array_filter(array_column($weeks, 'total_points'),
            static fn($value) => $value !== null);
        $recent = array_slice($weeks, -5);
        foreach ($recent as &$week) {
            // Fixed demo rosters allow a confirmed blank to count as zero.
            // In live data a missing row may also be caused by a club transfer.
            $expected = $week['expected_demo_fixtures'] ?? null;
            if ($expected !== null) {
                $recorded = (int) ($week['fixture_count'] ?? 0);
                if ((int) $expected === 0 && $recorded === 0) {
                    $week['total_points'] = 0;
                    $week['minutes'] = 0;
                } elseif ((int) $expected !== $recorded) {
                    $week['total_points'] = null;
                    $week['minutes'] = null;
                }
            }
        }
        unset($week);
        $recentPoints = array_filter(array_column($recent, 'total_points'),
            static fn($value) => $value !== null);
        $recentMinutes = array_filter(array_column($recent, 'minutes'),
            static fn($value) => $value !== null);
        $price = (int) $player['price'];
        $totalPoints = $player['total_points'];

        return [
            'average_points' => count($points) > 0 ? array_sum($points) / count($points) : null,
            'recorded_points_weeks' => count($points),
            'completed_weeks' => count($weeks),
            'recent_gameweeks' => array_map('intval', array_column($recent, 'gameweek_number')),
            'recent_points_weeks' => count($recentPoints),
            'recent_minutes_weeks' => count($recentMinutes),
            'recent_average_points' => count($recentPoints) === 5 ? array_sum($recentPoints) / 5 : null,
            'recent_total_minutes' => count($recentMinutes) === 5 ? array_sum($recentMinutes) : null,
            'points_per_million' => $price > 0 && $totalPoints !== null ? (float) $totalPoints / ($price / 10) : null
        ];
    }

    public function getDashboard(string $season): array
    {
        $data = $this->repository->findDashboardStatistics($season);
        foreach ($data['summary'] as &$value) {
            $value = $value === null ? null : (int) $value;
        }
        unset($value);

        foreach (['top_players', 'price_points'] as $key) {
            $data[$key] = array_map([$this, 'preparePlayer'], $data[$key]);
            foreach ($data[$key] as &$player) {
                $player['id'] = (int) $player['id'];
                $player['total_points'] = (int) $player['total_points'];
                if (array_key_exists('minutes', $player)) {
                    $player['minutes'] = $player['minutes'] === null ? null : (int) $player['minutes'];
                }
            }
            unset($player);
        }

        // Show all positions even when a season has no recorded points for one of them.
        $positions = array_column($data['positions'], null, 'position');
        $data['positions'] = [];
        foreach (['GK', 'DEF', 'MID', 'FWD'] as $position) {
            $row = $positions[$position] ?? [];
            $data['positions'][] = [
                'position' => $position,
                'player_count' => (int) ($row['player_count'] ?? 0),
                'recorded_count' => (int) ($row['recorded_count'] ?? 0),
                'average_points' => isset($row['average_points']) ? (float) $row['average_points'] : null
            ];
        }

        // Keep the same non-overlapping price intervals across all seasons.
        $bands = array_column($data['price_distribution'], 'player_count', 'price_band');
        $data['price_distribution'] = [];
        foreach (['Under 5', '5 to <6', '6 to <7', '7 to <8', '8 to <10', '10 and above'] as $i => $label) {
            $data['price_distribution'][] = [
                'range' => $label,
                'player_count' => (int) ($bands[$i] ?? 0)
            ];
        }
        return $data;
    }

}

