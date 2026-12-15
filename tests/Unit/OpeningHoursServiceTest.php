<?php

namespace Tests\Unit;

use App\Models\Restaurant;
use App\Models\RestaurantHoliday;
use App\Models\RestaurantHour;
use App\Models\RestaurantProfile;
use App\Services\OpeningHoursService;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\TestCase;

class OpeningHoursServiceTest extends TestCase
{
    private function restaurant(array $hours, array $holidays = [], array $profile = ['is_open' => true]): Restaurant
    {
        $r = new Restaurant(['timezone' => 'Asia/Kolkata']);
        $r->setRelation('profile', new RestaurantProfile($profile));
        $r->setRelation('hours', collect($hours)->map(fn ($h, $d) => new RestaurantHour(['day_of_week' => $d] + $h))->values());
        $r->setRelation('holidays', collect($holidays)->map(fn ($d) => new RestaurantHoliday(['holiday_date' => $d])));

        return $r;
    }

    private function week(string $open = '10:00', string $close = '23:00', array $closedDays = []): array
    {
        $h = [];
        foreach (range(0, 6) as $d) {
            $h[$d] = ['open_time' => $open, 'close_time' => $close, 'is_closed' => in_array($d, $closedDays, true)];
        }

        return $h;
    }

    private function at(string $time): Carbon
    {
        return Carbon::parse($time, 'Asia/Kolkata');
    }

    public function test_open_and_closes_at(): void
    {
        // 2026-12-09 is a Wednesday
        $s = (new OpeningHoursService)->status($this->restaurant($this->week()), $this->at('2026-12-09 12:00'));
        $this->assertTrue($s['is_open']);
        $this->assertSame('Open Now', $s['label']);
        $this->assertSame('Closes at 11:00 PM', $s['detail']);
    }

    public function test_closed_before_opening_shows_opens_at(): void
    {
        $s = (new OpeningHoursService)->status($this->restaurant($this->week()), $this->at('2026-12-09 08:30'));
        $this->assertFalse($s['is_open']);
        $this->assertSame('Opens at 10:00 AM', $s['detail']);
    }

    public function test_after_closing_opens_tomorrow(): void
    {
        $s = (new OpeningHoursService)->status($this->restaurant($this->week()), $this->at('2026-12-09 23:30'));
        $this->assertSame('Opens tomorrow at 10:00 AM', $s['detail']);
    }

    public function test_overnight_shift(): void
    {
        $r = $this->restaurant($this->week('18:00', '02:00'));
        $this->assertTrue((new OpeningHoursService)->status($r, $this->at('2026-12-10 01:00'))['is_open']);
        $this->assertFalse((new OpeningHoursService)->status($r, $this->at('2026-12-10 03:00'))['is_open']);
    }

    public function test_weekly_holiday_and_special_holiday(): void
    {
        // Wednesday (3) is weekly off
        $s = (new OpeningHoursService)->status($this->restaurant($this->week(closedDays: [3])), $this->at('2026-12-09 12:00'));
        $this->assertFalse($s['is_open']);
        $this->assertSame('Opens tomorrow at 10:00 AM', $s['detail']);

        $s = (new OpeningHoursService)->status($this->restaurant($this->week(), ['2026-12-09']), $this->at('2026-12-09 12:00'));
        $this->assertFalse($s['is_open']);
        $this->assertSame('Holiday today', $s['reason']);
    }

    public function test_manual_closed_switch_wins(): void
    {
        $s = (new OpeningHoursService)->status($this->restaurant($this->week(), [], ['is_open' => false]), $this->at('2026-12-09 12:00'));
        $this->assertFalse($s['is_open']);
    }

    public function test_uses_restaurant_timezone(): void
    {
        // 06:00 UTC = 11:30 IST => open
        $s = (new OpeningHoursService)->status($this->restaurant($this->week()), Carbon::parse('2026-12-09 06:00', 'UTC'));
        $this->assertTrue($s['is_open']);
    }
}
