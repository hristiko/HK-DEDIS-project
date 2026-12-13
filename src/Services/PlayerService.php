<?php declare(strict_types=1);

class PlayerService
{
    private PlayerRepository $repository;

    public function __construct(PlayerRepository $repository)
    {
        $this->repository = $repository;
    }

    public function getPreview(string $season): array
    {
        $players = $this->repository
            ->findPreviewBySeason($season);

        foreach ($players as &$player) {
            $player['price'] = (int) $player['price'];

            $player['price_millions'] =
                $player['price'] / 10;
        }

        unset($player);

        return $players;
    }
}