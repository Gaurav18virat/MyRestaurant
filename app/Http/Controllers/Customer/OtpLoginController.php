<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Services\OtpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class OtpLoginController extends Controller
{
    public function __construct(private OtpService $otp)
    {
    }

    public function show()
    {
        return view('customer.login');
    }

    public function send(Request $request)
    {
        $request->merge(['mobile' => normalize_mobile($request->mobile)]);
        $request->validate(['mobile' => ['required', 'regex:/^[6-9]\d{9}$/']], ['mobile.regex' => 'Enter a valid 10-digit mobile number.']);

        $customer = Customer::where('mobile', $request->mobile)->where('is_active', true)->first();
        $request->session()->put('otp_mobile', $request->mobile);

        // Only registered khata customers get a code, but the response is the same either way.
        $flash = ['success' => 'If this number has a Khata account, a 6-digit code has been sent by SMS.'];
        if ($customer) {
            $code = $this->otp->send($customer->mobile);
            if (config('myrestaurant.sms.show_otp_on_screen')) {
                $flash['demo_otp'] = $code;
            }
        }

        return redirect()->route('customer.otp.verify.form')->with($flash);
    }

    public function verifyForm(Request $request)
    {
        if (! $request->session()->has('otp_mobile')) {
            return redirect()->route('customer.login');
        }

        return view('customer.verify', ['mobile' => mask_mobile($request->session()->get('otp_mobile'))]);
    }

    public function verify(Request $request)
    {
        $request->validate(['code' => ['required', 'digits:6']]);
        $mobile = $request->session()->get('otp_mobile');

        $customer = $mobile ? Customer::where('mobile', $mobile)->where('is_active', true)->first() : null;
        if (! $customer || ! $this->otp->verify($mobile, $request->code)) {
            throw ValidationException::withMessages(['code' => 'Invalid or expired code. Please try again.']);
        }

        Auth::guard('customer')->login($customer);
        $request->session()->forget('otp_mobile');
        $request->session()->regenerate();
        $customer->update(['last_login_at' => now()]);

        return redirect()->intended(route('customer.khata'));
    }

    public function logout(Request $request)
    {
        Auth::guard('customer')->logout();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'You have been logged out of your Khata account.');
    }
}
