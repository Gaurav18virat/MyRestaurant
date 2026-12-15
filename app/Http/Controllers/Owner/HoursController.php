<?php

namespace App\Http\Controllers\Owner;

use App\Models\RestaurantHoliday;
use App\Models\RestaurantHour;
use App\Services\AuditLogger;
use App\Services\OpeningHoursService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class HoursController extends OwnerController
{
    public function edit(OpeningHoursService $service)
    {
        $restaurant = $this->restaurant()->load('profile', 'hours', 'holidays');
        $hours = collect(range(0, 6))->mapWithKeys(fn ($d) => [
            $d => $restaurant->hours->firstWhere('day_of_week', $d) ?? new RestaurantHour(['day_of_week' => $d, 'is_closed' => true]),
        ]);

        return view('owner.hours', [
            'restaurant' => $restaurant,
            'hours' => $hours,
            'holidays' => $restaurant->holidays()->whereDate('holiday_date', '>=', $restaurant->today())->get(),
            'openStatus' => $service->status($restaurant),
        ]);
    }

    public function update(Request $request)
    {
        $time = ['nullable', 'date_format:H:i'];
        $rules = [];
        foreach (range(0, 6) as $d) {
            $rules["days.$d.open_time"] = array_merge($time, ["required_unless:days.$d.is_closed,1"]);
            $rules["days.$d.close_time"] = array_merge($time, ["required_unless:days.$d.is_closed,1"]);
            foreach (['lunch_start', 'lunch_end', 'dinner_start', 'dinner_end'] as $f) {
                $rules["days.$d.$f"] = $time;
            }
        }
        $data = $request->validate($rules, [
            'days.*.open_time.required_unless' => 'Opening time is required for open days.',
            'days.*.close_time.required_unless' => 'Closing time is required for open days.',
        ]);

        $restaurant = $this->restaurant();
        DB::transaction(function () use ($restaurant, $data, $request) {
            foreach (range(0, 6) as $d) {
                $row = $data['days'][$d] ?? [];
                RestaurantHour::updateOrCreate(
                    ['restaurant_id' => $restaurant->id, 'day_of_week' => $d],
                    [
                        'is_closed' => $request->boolean("days.$d.is_closed"),
                        'open_time' => $row['open_time'] ?? null,
                        'close_time' => $row['close_time'] ?? null,
                        'lunch_start' => $row['lunch_start'] ?? null,
                        'lunch_end' => $row['lunch_end'] ?? null,
                        'dinner_start' => $row['dinner_start'] ?? null,
                        'dinner_end' => $row['dinner_end'] ?? null,
                    ]
                );
            }
        });
        AuditLogger::log('restaurant.hours_updated', $restaurant);

        return back()->with('success', 'Weekly schedule saved.');
    }

    /** Master open/closed switch and temporary closure. */
    public function status(Request $request)
    {
        $data = $request->validate([
            'temporary_closed_until' => ['nullable', 'date', 'after_or_equal:today'],
            'closure_message' => ['nullable', 'string', 'max:255'],
        ]);
        $this->restaurant()->profile()->updateOrCreate(['restaurant_id' => $this->restaurant()->id], [
            'is_open' => $request->boolean('is_open'),
            'temporary_closed_until' => $data['temporary_closed_until'] ?? null,
            'closure_message' => $data['closure_message'] ?? null,
        ]);

        return back()->with('success', 'Restaurant status updated.');
    }

    public function storeHoliday(Request $request)
    {
        $data = $request->validate([
            'holiday_date' => ['required', 'date', 'after_or_equal:today',
                Rule::unique('restaurant_holidays')->where('restaurant_id', $this->restaurant()->id)],
            'reason' => ['nullable', 'string', 'max:150'],
        ], ['holiday_date.unique' => 'This date is already marked as a holiday.']);

        $this->restaurant()->holidays()->create($data);

        return back()->with('success', 'Holiday added.');
    }

    public function destroyHoliday(RestaurantHoliday $holiday)
    {
        $holiday->delete();

        return back()->with('success', 'Holiday removed.');
    }
}
