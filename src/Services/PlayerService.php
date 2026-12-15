<?php
declare(strict_types=1);

class PlayerService
{
    private PlayerRepository $repository;

    public function __construct(PlayerRepository $repository)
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
        $player = $this->repository->findById($season, $id);
        return $player === null ? null : $this->preparePlayer($player);
    }
    public function getHistory(string $season, array $input): ?array
    {
        $id = $this->positiveInteger($this->readParameter($input, 'id'), 'player ID');
        if ($this->repository->findById($season, $id) === null) {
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
}
