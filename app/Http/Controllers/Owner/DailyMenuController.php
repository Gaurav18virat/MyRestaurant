<?php

namespace App\Http\Controllers\Owner;

use App\Models\DailyMenuItem;
use App\Services\ImageService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Today's special menu — items scheduled for a specific date and meal. */
class DailyMenuController extends OwnerController
{
    public function __construct(private ImageService $images)
    {
    }

    public function index(Request $request)
    {
        $restaurant = $this->restaurant();
        $date = $this->dateParam($request->query('date')) ?? $restaurant->today();

        $items = DailyMenuItem::forRestaurant($restaurant)->whereDate('menu_date', $date)
            ->orderByRaw("CASE meal_type WHEN 'breakfast' THEN 1 WHEN 'lunch' THEN 2 WHEN 'dinner' THEN 3 WHEN 'snacks' THEN 4 ELSE 5 END")
            ->orderBy('name')->get()->groupBy('meal_type');

        // Dates in the next 2 weeks that already have items scheduled
        $scheduled = DailyMenuItem::forRestaurant($restaurant)
            ->whereBetween('menu_date', [$restaurant->today(), $restaurant->now()->addDays(14)->toDateString()])
            ->selectRaw('menu_date, COUNT(*) as cnt')->groupBy('menu_date')->pluck('cnt', 'menu_date')
            ->mapWithKeys(fn ($v, $k) => [Carbon::parse($k)->toDateString() => $v]);

        return view('owner.daily-menu.index', compact('items', 'date', 'scheduled', 'restaurant'));
    }

    public function create(Request $request)
    {
        $item = new DailyMenuItem([
            'menu_date' => $this->dateParam($request->query('date')) ?? $this->restaurant()->today(),
            'meal_type' => $request->query('meal', 'lunch'),
            'is_available' => true, 'is_active' => true, 'is_veg' => true,
        ]);

        return view('owner.daily-menu.form', compact('item'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $dates = $this->scheduleDates($request, $data['menu_date']);

        $imagePath = $request->hasFile('image')
            ? $this->images->store($request->file('image'), 'restaurants/'.$this->restaurant()->id.'/daily', 1000, 1000)
            : null;

        DB::transaction(function () use ($dates, $data, $imagePath) {
            foreach ($dates as $date) {
                $this->restaurant()->dailyMenuItems()->create(array_merge($data, ['menu_date' => $date, 'image_path' => $imagePath]));
            }
        });

        $msg = count($dates) > 1 ? 'Item scheduled for '.count($dates).' days.' : 'Item added to the menu.';

        return redirect()->route('owner.daily-menu.index', ['date' => $data['menu_date']])->with('success', $msg);
    }

    public function edit(DailyMenuItem $dailyMenuItem)
    {
        return view('owner.daily-menu.form', ['item' => $dailyMenuItem]);
    }

    public function update(Request $request, DailyMenuItem $dailyMenuItem)
    {
        $data = $this->validated($request);
        if ($request->hasFile('image')) {
            $data['image_path'] = $this->images->store($request->file('image'), 'restaurants/'.$this->restaurant()->id.'/daily', 1000, 1000);
            $this->deleteImageIfUnused($dailyMenuItem);
        } elseif ($request->boolean('remove_image')) {
            $this->deleteImageIfUnused($dailyMenuItem);
            $data['image_path'] = null;
        }
        $dailyMenuItem->update($data);

        return redirect()->route('owner.daily-menu.index', ['date' => $dailyMenuItem->menu_date->toDateString()])->with('success', 'Item updated.');
    }

    public function toggle(DailyMenuItem $dailyMenuItem, string $field)
    {
        $dailyMenuItem->update([$field => ! $dailyMenuItem->$field]);
        $msg = $field === 'is_available'
            ? ($dailyMenuItem->is_available ? 'Back in stock.' : 'Marked Out of Stock.')
            : ($dailyMenuItem->is_active ? 'Item activated.' : 'Item hidden from customers.');

        return $this->respond($msg, ['state' => $dailyMenuItem->$field]);
    }

    public function destroy(DailyMenuItem $dailyMenuItem)
    {
        $this->deleteImageIfUnused($dailyMenuItem);
        $dailyMenuItem->delete();

        return back()->with('success', 'Item removed.');
    }

    /** Copy all items from one date to another (e.g. repeat yesterday's thali). */
    public function copy(Request $request)
    {
        $data = $request->validate([
            'from_date' => ['required', 'date'],
            'to_date' => ['required', 'date', 'different:from_date'],
        ]);

        $source = DailyMenuItem::forRestaurant($this->restaurant())->whereDate('menu_date', $data['from_date'])->get();
        if ($source->isEmpty()) {
            return back()->with('error', 'No items found on '.Carbon::parse($data['from_date'])->format('d M Y').'.');
        }

        DB::transaction(function () use ($source, $data) {
            foreach ($source as $item) {
                $copy = $item->replicate(['deleted_at']);
                $copy->menu_date = $data['to_date'];
                $copy->is_available = true;
                $copy->save();
            }
        });

        return redirect()->route('owner.daily-menu.index', ['date' => $data['to_date']])
            ->with('success', $source->count().' items copied.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'price' => ['required', 'numeric', 'min:0', 'max:999999'],
            'meal_type' => ['required', Rule::in(array_keys(DailyMenuItem::MEAL_TYPES))],
            'menu_date' => ['required', 'date', 'after_or_equal:'.$this->restaurant()->now()->subDays(30)->toDateString()],
            'image' => ImageService::rules(),
            'repeat_until' => ['nullable', 'date', 'after:menu_date', 'before_or_equal:'.$this->restaurant()->now()->addDays(60)->toDateString()],
        ]);

        unset($data['image'], $data['repeat_until']);
        $data['is_veg'] = $request->boolean('is_veg');
        $data['is_available'] = $request->boolean('is_available');
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }

    private function scheduleDates(Request $request, string $start): array
    {
        $dates = [Carbon::parse($start)->toDateString()];
        if ($request->filled('repeat_until')) {
            $d = Carbon::parse($start);
            $end = Carbon::parse($request->repeat_until);
            while ($d->lt($end) && count($dates) < 61) {
                $d->addDay();
                $dates[] = $d->toDateString();
            }
        }

        return $dates;
    }

    private function deleteImageIfUnused(DailyMenuItem $item): void
    {
        // Scheduled copies may share one image file.
        if ($item->image_path && DailyMenuItem::withTrashed()->where('image_path', $item->image_path)->where('id', '!=', $item->id)->doesntExist()) {
            $this->images->delete($item->image_path);
        }
    }

    private function dateParam(?string $value): ?string
    {
        if (! $value) {
            return null;
        }
        try {
            return Carbon::createFromFormat('Y-m-d', $value)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }
}
