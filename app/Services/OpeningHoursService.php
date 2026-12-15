<?php

namespace App\Services;

use App\Models\Restaurant;
use App\Models\RestaurantHour;
use Illuminate\Support\Carbon;

/**
 * Computes "Open Now / Closed Now / Opens at / Closes at" from the restaurant's
 * weekly schedule, holidays, temporary closure and manual switch, evaluated in
 * the restaurant's own timezone. Supports schedules that cross midnight.
 */
class OpeningHoursService
{
    /**
     * @return array{is_open: bool, label: string, detail: ?string, reason: ?string}
     */
    public function status(Restaurant $restaurant, ?Carbon $at = null): array
    {
        $tz = $restaurant->timezone ?: config('app.timezone');
        $now = ($at ? $at->copy() : Carbon::now())->setTimezone($tz);
        $profile = $restaurant->profile;
        $hours = $restaurant->relationLoaded('hours') ? $restaurant->hours : $restaurant->hours()->get();
        $hours = $hours->keyBy('day_of_week');
        $holidays = ($restaurant->relationLoaded('holidays') ? $restaurant->holidays : $restaurant->holidays()->get())
            ->map(fn ($h) => $h->holiday_date->toDateString())->all();

        if ($profile && ! $profile->is_open) {
            return $this->closed('Temporarily closed', $profile->closure_message);
        }

        if ($profile && $profile->temporary_closed_until && $now->toDateString() <= $profile->temporary_closed_until->toDateString()) {
            return $this->closed('Opens '.$profile->temporary_closed_until->copy()->addDay()->format('D, d M'), $profile->closure_message ?: 'Temporarily closed');
        }

        if ($hours->isEmpty()) {
            return ['is_open' => false, 'label' => 'Closed Now', 'detail' => 'Hours not available', 'reason' => null];
        }

        // 1) Still inside yesterday's shift that crosses midnight?
        $yesterday = $now->copy()->subDay();
        $window = $this->windowFor($yesterday, $hours, $holidays);
        if ($window && $now->between($window[0], $window[1])) {
            return $this->open($window[1]);
        }

        // 2) Inside today's shift?
        $window = $this->windowFor($now, $hours, $holidays);
        if ($window && $now->between($window[0], $window[1])) {
            return $this->open($window[1]);
        }

        // 3) Find the next opening within a week.
        $reason = in_array($now->toDateString(), $holidays, true) ? 'Holiday today' : null;
        for ($i = 0; $i <= 7; $i++) {
            $day = $now->copy()->addDays($i);
            $window = $this->windowFor($day, $hours, $holidays);
            if ($window && $window[0]->greaterThan($now)) {
                $when = $i === 0 ? '' : ($i === 1 ? ' tomorrow' : ' '.$window[0]->format('l'));

                return [
                    'is_open' => false,
                    'label' => 'Closed Now',
                    'detail' => 'Opens'.$when.' at '.$window[0]->format('g:i A'),
                    'reason' => $reason,
                ];
            }
        }

        return $this->closed('Closed Now', $reason);
    }

    /** @return array{0: Carbon, 1: Carbon}|null */
    private function windowFor(Carbon $day, $hours, array $holidays): ?array
    {
        /** @var RestaurantHour|null $h */
        $h = $hours->get($day->dayOfWeek);
        if (! $h || $h->is_closed || ! $h->open_time || ! $h->close_time || in_array($day->toDateString(), $holidays, true)) {
            return null;
        }

        $open = $day->copy()->setTimeFromTimeString($h->open_time);
        $close = $day->copy()->setTimeFromTimeString($h->close_time);
        if ($close->lessThanOrEqualTo($open)) {
            $close->addDay(); // e.g. 18:00 – 02:00
        }

        return [$open, $close];
    }

    private function open(Carbon $closesAt): array
    {
        return ['is_open' => true, 'label' => 'Open Now', 'detail' => 'Closes at '.$closesAt->format('g:i A'), 'reason' => null];
    }

    private function closed(string $detail, ?string $reason): array
    {
        return ['is_open' => false, 'label' => 'Closed Now', 'detail' => $detail, 'reason' => $reason];
    }
}
