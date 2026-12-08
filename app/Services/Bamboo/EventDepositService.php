<?php

declare(strict_types=1);

namespace App\Services\Bamboo;

class EventDepositService
{
    /**
     * Default event deposit schedule initialized for AG-025.
     * Regular days require NO deposit; only configured events require per-adult deposits.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function defaultEvents(): array
    {
        return [
            [
                'name' => 'Giáng Sinh & Năm mới 2026',
                'dates' => ['2026-12-24', '2026-12-25', '2026-12-31', '2027-01-01'],
                'time_start' => '17:00',
                'time_end' => '22:00',
                'amount_per_adult' => 500000,
                'free_kids_under_age' => 12,
                'enabled' => true,
            ],
        ];
    }

    public static function defaultEventsJson(): string
    {
        return (string) json_encode(self::defaultEvents(), JSON_UNESCAPED_UNICODE);
    }

    /**
     * Parse and normalize event deposit rules from CMS settings JSON.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function parseEvents(?string $rawJson): array
    {
        if ($rawJson === null || trim($rawJson) === '') {
            return self::defaultEvents();
        }

        $decoded = json_decode($rawJson, true);
        if (!is_array($decoded)) {
            return self::defaultEvents();
        }

        $normalized = [];
        foreach ($decoded as $item) {
            if (!is_array($item)) {
                continue;
            }
            $name = trim((string) ($item['name'] ?? ''));
            if ($name === '') {
                continue;
            }

            $rawDates = $item['dates'] ?? [];
            if (is_string($rawDates)) {
                $rawDates = preg_split('/[\s,;]+/', $rawDates, -1, PREG_SPLIT_NO_EMPTY) ?: [];
            }
            $dates = [];
            if (is_array($rawDates)) {
                foreach ($rawDates as $d) {
                    $d = trim((string) $d);
                    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) {
                        $dates[] = $d;
                    }
                }
            }
            $dates = array_values(array_unique($dates));

            $timeStart = self::normalizeTime((string) ($item['time_start'] ?? '17:00'), '17:00');
            $timeEnd = self::normalizeTime((string) ($item['time_end'] ?? '22:00'), '22:00');
            $amountPerAdult = max(0, (int) round((float) ($item['amount_per_adult'] ?? 0)));
            $freeKidsUnderAge = max(0, min(18, (int) ($item['free_kids_under_age'] ?? 12)));
            $enabled = array_key_exists('enabled', $item) ? (bool) $item['enabled'] : true;

            $normalized[] = [
                'name' => $name,
                'dates' => $dates,
                'time_start' => $timeStart,
                'time_end' => $timeEnd,
                'amount_per_adult' => $amountPerAdult,
                'free_kids_under_age' => $freeKidsUnderAge,
                'enabled' => $enabled,
            ];
        }

        return $normalized;
    }

    /**
     * Evaluate whether a reservation on $date at $time requires an event deposit.
     * Regular days ALWAYS return deposit_required = false (legacy beach_sunset removed).
     *
     * @param  array<string, mixed>  $cms
     * @return array{
     *   deposit_required: bool,
     *   deposit_amount: int,
     *   deposit_unit_amount: int,
     *   deposit_reason: ?string,
     *   free_kids_under_age: int,
     *   event: ?array<string, mixed>
     * }
     */
    public static function evaluate(string $date, string $time, int $adults, array $cms = []): array
    {
        $cleanDate = trim($date);
        $cleanTime = self::normalizeTime($time, '18:00');
        $safeAdults = max(1, $adults);

        $rawJson = array_key_exists('deposit_events_json', $cms)
            ? (is_string($cms['deposit_events_json']) ? $cms['deposit_events_json'] : null)
            : null;
        $events = self::parseEvents($rawJson);

        foreach ($events as $event) {
            if (empty($event['enabled'])) {
                continue;
            }
            if (!in_array($cleanDate, $event['dates'], true)) {
                continue;
            }
            if ($cleanTime < $event['time_start'] || $cleanTime > $event['time_end']) {
                continue;
            }

            $unit = (int) ($event['amount_per_adult'] ?? 0);
            if ($unit <= 0) {
                continue;
            }

            return [
                'deposit_required' => true,
                'deposit_amount' => $unit * $safeAdults,
                'deposit_unit_amount' => $unit,
                'deposit_reason' => (string) $event['name'],
                'free_kids_under_age' => (int) ($event['free_kids_under_age'] ?? 12),
                'event' => $event,
            ];
        }

        return [
            'deposit_required' => false,
            'deposit_amount' => 0,
            'deposit_unit_amount' => 0,
            'deposit_reason' => null,
            'free_kids_under_age' => 12,
            'event' => null,
        ];
    }

    /**
     * Format VND amount like "1.500.000đ".
     */
    public static function formatVnd(int|float $amount): string
    {
        return number_format((float) $amount, 0, ',', '.') . 'đ';
    }

    protected static function normalizeTime(string $time, string $fallback): string
    {
        $t = substr(trim($time), 0, 5);
        if (preg_match('/^\d{2}:\d{2}$/', $t)) {
            return $t;
        }
        return $fallback;
    }
}
