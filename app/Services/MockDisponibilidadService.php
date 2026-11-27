<?php

namespace App\Services;

use App\Contracts\DisponibilidadServiceContract;
use Carbon\CarbonImmutable;

class MockDisponibilidadService implements DisponibilidadServiceContract
{
    /** Available window: 11:00–15:00, 30-min slots, Mon–Fri. */
    private const SLOT_START_HOUR = 11;

    private const SLOT_END_HOUR = 15;

    private const SLOT_DURATION_MINUTES = 30;

    private const AVAILABLE_DAYS_NEEDED = 4;

    /** Deterministic busy start times per weekday (1=Mon–5=Fri). */
    private const MOCK_BUSY = [
        1 => ['11:00', '12:30'],
        2 => ['11:30', '14:00'],
        3 => ['12:00', '13:30'],
        4 => ['11:00', '12:00', '14:30'],
        5 => ['11:00', '13:00'],
    ];

    public function rango(): array
    {
        $tz = config('whatsapp.flow_timezone', 'America/Guatemala');
        $today = CarbonImmutable::now($tz);
        $searchStart = $this->nextBusinessDay($today);

        $availableDays = [];
        $cursor = $searchStart;

        while (count($availableDays) < self::AVAILABLE_DAYS_NEEDED) {
            if ($this->isBusinessDay($cursor) && ! empty($this->horas($cursor->toDateString()))) {
                $availableDays[] = $cursor->toDateString();
            }
            $cursor = $cursor->addDay();
        }

        $minDate = CarbonImmutable::createFromFormat('Y-m-d', $availableDays[0], $tz);
        $maxDate = CarbonImmutable::createFromFormat('Y-m-d', end($availableDays), $tz);

        $blockedBetween = [];
        $cursor = $minDate;

        while ($cursor->lte($maxDate)) {
            if ($cursor->isWeekday() && ! in_array($cursor->toDateString(), $availableDays, true)) {
                $blockedBetween[] = $cursor->toDateString();
            }
            $cursor = $cursor->addDay();
        }

        return [
            'min_fecha' => $minDate->toDateString(),
            'max_fecha' => $maxDate->toDateString(),
            'fechas_bloqueadas' => $blockedBetween,
        ];
    }

    public function horas(string $fecha): array
    {
        $tz = config('whatsapp.flow_timezone', 'America/Guatemala');
        $date = CarbonImmutable::createFromFormat('Y-m-d', $fecha, $tz);

        if (! $date || ! $this->isBusinessDay($date)) {
            return [];
        }

        $weekday = (int) $date->dayOfWeekIso;
        $busy = self::MOCK_BUSY[$weekday] ?? [];

        $slots = [];
        $slotStart = $date->setTime(self::SLOT_START_HOUR, 0);
        $slotEndBound = $date->setTime(self::SLOT_END_HOUR, 0);

        while ($slotStart->lt($slotEndBound)) {
            if (! in_array($slotStart->format('H:i'), $busy, true)) {
                $slots[] = [
                    'id' => $slotStart->format('Y-m-d\TH:i'),
                    'title' => $this->formatHour($slotStart),
                ];
            }
            $slotStart = $slotStart->addMinutes(self::SLOT_DURATION_MINUTES);
        }

        return $slots;
    }

    private function nextBusinessDay(CarbonImmutable $from): CarbonImmutable
    {
        $day = $from->addDay();
        while (! $this->isBusinessDay($day)) {
            $day = $day->addDay();
        }

        return $day;
    }

    private function isBusinessDay(CarbonImmutable $date): bool
    {
        return $date->isWeekday();
    }

    private function formatHour(CarbonImmutable $dt): string
    {
        $hour = (int) $dt->format('g');
        $minutes = $dt->format('i');
        $ampm = $dt->format('A') === 'AM' ? 'a. m.' : 'p. m.';

        return "{$hour}:{$minutes} {$ampm}";
    }
}
