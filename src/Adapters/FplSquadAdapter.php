<?php
declare(strict_types=1);
namespace App\Adapters;


use InvalidArgumentException;
use JsonException;
class FplSquadAdapter implements SquadImportAdapter
{
    // Translate FPL's picks representation to the internal import format.
    public static function adapt(array $payload, int $managerId, int $gameweek): array
    {
        $picks = $payload['picks'] ?? null;
        if (!is_array($picks) || count($picks) !== 15 || $gameweek < 1 || $gameweek > 38 ||
            ($payload['entry_history']['event'] ?? null) !== $gameweek) {
            throw new InvalidArgumentException('The published squad response is incomplete.');
        }
        $ids = [];
        foreach ($picks as $pick) {
            $id = $pick['element'] ?? null;
            if (!is_int($id) || $id < 1 || $id > 4294967295) {
                throw new InvalidArgumentException('The published squad contains an invalid player identifier.');
            }
            $ids[] = $id;
        }
        if (count(array_unique($ids)) !== 15) {
            throw new InvalidArgumentException('The published squad contains duplicate players.');
        }
        return ['manager_id' => $managerId, 'gameweek_number' => $gameweek,
            'external_ids' => $ids];
    }

    public function retrieve(int $managerId): array
    {
        $deadline = microtime(true) + 20;
        $entry = $this->get("entry/$managerId/", $deadline);
        if ($entry === null) throw new InvalidArgumentException('Manager not found.');
        $gameweek = $entry['current_event'] ?? null;
        if (!is_int($gameweek) || $gameweek < 1 || $gameweek > 38) {
            throw new InvalidArgumentException('No published gameweek is available for this manager.');
        }
        // Only a missing response permits falling back; transport errors do not.
        for (; $gameweek >= 1; $gameweek--) {
            $picks = $this->get("entry/$managerId/event/$gameweek/picks/", $deadline);
            if ($picks !== null) return self::adapt($picks, $managerId, $gameweek);
        }
        throw new InvalidArgumentException('No published squad was found.');
    }

    private function get(string $path, float $deadline): ?array
    {
        if (!function_exists('curl_init')) throw new FplRequestException('PHP cURL is unavailable.');
        $remaining = (int) floor(($deadline - microtime(true)) * 1000);
        if ($remaining <= 0) throw new FplRequestException('FPL request timed out.');
        $curl = curl_init('https://fantasy.premierleague.com/api/' . $path);
        curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT_MS => min(8000, $remaining), CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_USERAGENT => 'FPL Insight', CURLOPT_HTTPHEADER => ['Accept: application/json'],
            CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2]);
        try {
            $body = curl_exec($curl);
            $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
            if ($body === false) {
                error_log('FPL cURL: ' . curl_error($curl));
                throw new FplRequestException('Could not connect to FPL. Check the server internet connection and PHP cURL configuration.');
            }
            if ($status === 404) return null;
            if ($status === 429) throw new FplRequestException('FPL is rate limiting requests. Try again later.');
            if ($status === 401 || $status === 403) throw new FplRequestException('FPL refused access to the requested data.');
            if ($status !== 200 || strlen($body) > 1000000) throw new FplRequestException('FPL returned an unexpected response (HTTP ' . $status . ').');
            try {
                $data = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
            } catch (JsonException $exception) {
                throw new FplRequestException('Invalid FPL response.', 0, $exception);
            }
            if (!is_array($data)) throw new FplRequestException('Invalid FPL response.');
            return $data;
        } finally {
            curl_close($curl);
        }
    }
}

