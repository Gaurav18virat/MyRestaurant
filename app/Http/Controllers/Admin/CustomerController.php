<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Services\AuditLogger;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        return view('admin.customers.index', [
            'customers' => Customer::withCount('khataAccounts', 'reviews')
                ->withSum('khataAccounts as outstanding', 'balance')
                ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'like', "%$s%")->orWhere('mobile', 'like', "%$s%")))
                ->when($request->status === 'inactive', fn ($q) => $q->where('is_active', false))
                ->latest()->paginate(20)->withQueryString(),
        ]);
    }

    public function show(Customer $customer)
    {
        $customer->load(['khataAccounts.restaurant', 'reviews.restaurant']);

        return view('admin.customers.show', compact('customer'));
    }

    public function toggle(Customer $customer)
    {
        $customer->update(['is_active' => ! $customer->is_active]);
        AuditLogger::log($customer->is_active ? 'admin.customer_activated' : 'admin.customer_deactivated', $customer);

        return back()->with('success', 'Customer '.($customer->is_active ? 'activated' : 'deactivated').'.');
    }

    public function destroy(Customer $customer)
    {
        AuditLogger::log('admin.customer_deleted', $customer, $customer->only(['name']));
        $customer->update(['is_active' => false]);
        $customer->delete();

        return redirect()->route('admin.customers.index')->with('success', 'Customer deleted.');
    }
}
