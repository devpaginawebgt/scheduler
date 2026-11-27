<?php

namespace App\Services;

use App\Contracts\DisponibilidadServiceContract;
use App\Models\BlockedDate;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class GoogleDisponibilidadService implements DisponibilidadServiceContract
{
    /** Available window: 11:00–15:00, 30-min slots, Mon–Fri. */
    private const SLOT_START_HOUR = 11;

    private const SLOT_END_HOUR = 15;

    private const SLOT_DURATION_MINUTES = 30;

    private const AVAILABLE_DAYS_NEEDED = 4;

    private const MAX_SEARCH_DAYS = 60;

    public function __construct(
        private readonly CalendarService $calendar,
    ) {}

    public function rango(): array
    {
        $tz = config('whatsapp.flow_timezone', 'America/Guatemala');
        $today = CarbonImmutable::now($tz);
        $searchStart = $this->nextBusinessDay($today);
        $searchEnd = $today->addDays(self::MAX_SEARCH_DAYS);

        // DB blocked dates within the search window
        $dbBlocked = BlockedDate::whereBetween('date', [
            $searchStart->toDateString(),
            $searchEnd->toDateString(),
        ])->pluck('date')->map(fn ($d) => (string) $d)->all();

        // All-day calendar events
        $calendarBlocked = $this->calendar
            ->getEvents(
                Carbon::parse($searchStart->toDateString(), $tz),
                Carbon::parse($searchEnd->toDateString(), $tz),
            )
            ->filter(fn (array $event) => $event['all_day'] === true)
            ->map(fn (array $event) => Carbon::parse($event['start'])->toDateString())
            ->values()
            ->all();

        $hardBlocked = [...$dbBlocked, ...$calendarBlocked];

        // Single FreeBusy call for the full search window
        $windowBusySlots = $this->calendar->getBusySlots(
            Carbon::parse($searchStart->toDateString(), $tz)->startOfDay(),
            Carbon::parse($searchEnd->toDateString(), $tz)->endOfDay(),
        );

        // Find the next AVAILABLE_DAYS_NEEDED weekdays that have at least one open slot
        $availableDays = [];
        $cursor = $searchStart;

        while ($cursor->lte($searchEnd) && count($availableDays) < self::AVAILABLE_DAYS_NEEDED) {
            if ($cursor->isWeekday()) {
                $dateStr = $cursor->toDateString();

                if (! in_array($dateStr, $hardBlocked, true) && ! empty($this->computeSlots($cursor, $windowBusySlots))) {
                    $availableDays[] = $dateStr;
                }
            }

            $cursor = $cursor->addDay();
        }

        if (empty($availableDays)) {
            return [
                'min_fecha' => $searchStart->toDateString(),
                'max_fecha' => $searchStart->toDateString(),
                'fechas_bloqueadas' => [$searchStart->toDateString()],
            ];
        }

        $minDate = CarbonImmutable::createFromFormat('Y-m-d', $availableDays[0], $tz);
        $maxDate = CarbonImmutable::createFromFormat('Y-m-d', end($availableDays), $tz);

        // Block weekdays within the window that did not make it into availableDays
        $blockedBetween = [];
        $cursor = $minDate;

        while ($cursor->lte($maxDate)) {
            $dateStr = $cursor->toDateString();
            if ($cursor->isWeekday() && ! in_array($dateStr, $availableDays, true)) {
                $blockedBetween[] = $dateStr;
            }
            $cursor = $cursor->addDay();
        }

        $allBlocked = collect([...$hardBlocked, ...$blockedBetween])
            ->filter(fn (string $d) => $d >= $minDate->toDateString() && $d <= $maxDate->toDateString())
            ->unique()
            ->sort()
            ->values()
            ->all();

        return [
            'min_fecha' => $minDate->toDateString(),
            'max_fecha' => $maxDate->toDateString(),
            'fechas_bloqueadas' => $allBlocked,
        ];
    }

    public function horas(string $fecha): array
    {
        $tz = config('whatsapp.flow_timezone', 'America/Guatemala');
        $date = CarbonImmutable::createFromFormat('Y-m-d', $fecha, $tz);

        if (! $date || ! $date->isWeekday()) {
            return [];
        }

        if (BlockedDate::where('date', $fecha)->exists()) {
            return [];
        }

        $busySlots = $this->calendar->getBusySlots(
            Carbon::parse($fecha, $tz)->startOfDay(),
            Carbon::parse($fecha, $tz)->endOfDay(),
        );

        return $this->computeSlots($date, $busySlots);
    }

    /** @return list<array{id: string, title: string}> */
    private function computeSlots(CarbonImmutable $date, Collection $busySlots): array
    {
        $tz = config('whatsapp.flow_timezone', 'America/Guatemala');
        $slots = [];

        $slotStart = $date->setTime(self::SLOT_START_HOUR, 0)->setTimezone($tz);
        $slotEndBound = $date->setTime(self::SLOT_END_HOUR, 0)->setTimezone($tz);

        while ($slotStart->lt($slotEndBound)) {
            $slotEnd = $slotStart->addMinutes(self::SLOT_DURATION_MINUTES);

            if (! $this->slotOverlapsBusy($slotStart, $slotEnd, $busySlots)) {
                $slots[] = [
                    'id' => $slotStart->format('Y-m-d\TH:i'),
                    'title' => $this->formatHour($slotStart),
                ];
            }

            $slotStart = $slotEnd;
        }

        return $slots;
    }

    private function slotOverlapsBusy(
        CarbonImmutable $slotStart,
        CarbonImmutable $slotEnd,
        Collection $busySlots,
    ): bool {
        foreach ($busySlots as $busy) {
            $busyStart = CarbonImmutable::parse($busy['start']);
            $busyEnd = CarbonImmutable::parse($busy['end']);

            if ($slotStart->lt($busyEnd) && $slotEnd->gt($busyStart)) {
                return true;
            }
        }

        return false;
    }

    private function nextBusinessDay(CarbonImmutable $from): CarbonImmutable
    {
        $day = $from->addDay();

        while (! $day->isWeekday()) {
            $day = $day->addDay();
        }

        return $day;
    }

    private function formatHour(CarbonImmutable $dt): string
    {
        $hour = (int) $dt->format('g');
        $minutes = $dt->format('i');
        $ampm = $dt->format('A') === 'AM' ? 'a. m.' : 'p. m.';

        return "{$hour}:{$minutes} {$ampm}";
    }
}
