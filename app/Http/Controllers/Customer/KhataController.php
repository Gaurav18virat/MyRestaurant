<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\KhataAccount;
use App\Services\KhataService;
use Illuminate\Support\Facades\Auth;

/** A customer's own khata accounts. Every query is scoped to the logged-in customer. */
class KhataController extends Controller
{
    public function index()
    {
        $customer = Auth::guard('customer')->user();

        return view('customer.khata', [
            'customer' => $customer,
            'accounts' => $customer->khataAccounts()->with('restaurant.profile')->orderByDesc('balance')->get(),
        ]);
    }

    public function show(int $account, KhataService $khata)
    {
        $customer = Auth::guard('customer')->user();
        // Scoped lookup: another customer's account id simply returns 404.
        $account = KhataAccount::where('customer_id', $customer->id)->with('restaurant.profile')->findOrFail($account);

        return view('customer.khata-show', [
            'customer' => $customer,
            'account' => $account,
            'monthly' => $khata->monthlySummary($account),
            'ledger' => $khata->ledger($account)->reverse()->values()->take(100),
        ]);
    }
}
