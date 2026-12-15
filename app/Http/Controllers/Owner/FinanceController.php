<?php

namespace App\Http\Controllers\Owner;

use App\Exports\EarningsExport;
use App\Http\Middleware\ConfirmFinancialAccess;
use App\Models\EarningsRecord;
use App\Models\LoginActivity;
use App\Services\AuditLogger;
use App\Services\EarningsReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;

/** Earnings & Reports — private, password re-confirmed, never exposed publicly. */
class FinanceController extends OwnerController
{
    public function __construct(private EarningsReportService $reports)
    {
    }

    public function confirmForm()
    {
        return view('owner.finance.confirm');
    }

    public function confirm(Request $request)
    {
        $request->validate(['password' => ['required', 'string']]);

        if (! Hash::check($request->password, $request->user()->password)) {
            LoginActivity::record('finance_unlock_failed', $request->user(), guard: 'web');
            throw ValidationException::withMessages(['password' => 'Incorrect password.']);
        }

        $request->session()->put(ConfirmFinancialAccess::SESSION_KEY, time());
        LoginActivity::record('finance_unlock', $request->user(), guard: 'web');

        $intended = $request->session()->pull('url.finance_intended', route('owner.earnings.index'));
        // Only follow internal earnings URLs.
        if (! Str::startsWith($intended, route('owner.earnings.index'))) {
            $intended = route('owner.earnings.index');
        }

        return redirect()->to($intended);
    }

    public function lock(Request $request)
    {
        $request->session()->forget(ConfirmFinancialAccess::SESSION_KEY);

        return redirect()->route('owner.dashboard')->with('success', 'Earnings & Reports locked.');
    }

    public function index(Request $request)
    {
        $restaurant = $this->restaurant();
        [$period, $start, $end, $label] = $this->period($request);

        return view('owner.finance.index', [
            'period' => $period,
            'periods' => EarningsReportService::PERIODS,
            'label' => $label,
            'start' => $start,
            'end' => $end,
            'summary' => $this->reports->summary($restaurant, $start, $end),
            'headline' => $this->reports->headline($restaurant),
            'series' => $this->reports->dailySeries($restaurant, $start, $end),
            'records' => EarningsRecord::forRestaurant($restaurant)
                ->whereBetween('record_date', [$start->toDateString(), $end->toDateString()])
                ->latest('record_date')->latest('id')->paginate(20)->withQueryString(),
            'today' => $restaurant->today(),
            'unlockMinutesLeft' => max(0, (int) ceil((config('myrestaurant.finance_confirm_minutes') * 60 - (time() - (int) session(ConfirmFinancialAccess::SESSION_KEY))) / 60)),
        ]);
    }

    /** Record a direct (walk-in) sale, paid immediately in cash or digitally. */
    public function store(Request $request)
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01', 'max:9999999'],
            'payment_method' => ['required', Rule::in(['cash', 'digital'])],
            'record_date' => ['required', 'date', 'before_or_equal:'.$this->restaurant()->now()->addDay()->toDateString()],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $record = $this->restaurant()->earningsRecords()->create($data + [
            'entry_type' => 'direct_sale',
            'is_received' => true,
            'created_by' => $request->user()->id,
        ]);
        AuditLogger::log('earnings.sale_recorded', $record, [], ['amount' => $record->amount, 'method' => $record->payment_method]);

        return back()->with('success', 'Sale of '.money($data['amount']).' recorded.');
    }

    public function export(Request $request, string $format)
    {
        $restaurant = $this->restaurant();
        [, $start, $end, $label] = $this->period($request);
        $summary = $this->reports->summary($restaurant, $start, $end);
        $records = $this->reports->records($restaurant, $start, $end);
        $file = Str::slug($restaurant->name.'-earnings-'.$start->toDateString().'-'.$end->toDateString());

        AuditLogger::log('earnings.exported', null, [], ['format' => $format, 'range' => $label], $restaurant->id);

        if ($format === 'pdf') {
            return Pdf::loadView('pdf.earnings', compact('restaurant', 'summary', 'records', 'label'))
                ->setPaper('a4')->download($file.'.pdf');
        }

        return Excel::download(new EarningsExport($restaurant, $summary, $records, $label), $file.'.xlsx');
    }

    private function period(Request $request): array
    {
        $period = array_key_exists($request->period, EarningsReportService::PERIODS) ? $request->period : 'today';
        $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);
        [$start, $end, $label] = $this->reports->range($this->restaurant(), $period, $request->from, $request->to);

        return [$period, $start, $end, $label];
    }
}
