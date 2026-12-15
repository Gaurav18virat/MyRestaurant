<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\KhataAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\SeedsDemoData;
use Tests\TestCase;

class CustomerKhataOtpTest extends TestCase
{
    use RefreshDatabase, SeedsDemoData;

    protected function setUp(): void
    {
        parent::setUp();
        config(['myrestaurant.sms.show_otp_on_screen' => true]);
        $this->seedDemo();
    }

    private function loginAs(string $mobile): void
    {
        $this->post(route('customer.otp.send'), ['mobile' => $mobile])->assertRedirect(route('customer.otp.verify.form'));
        $code = session('demo_otp');
        $this->assertNotEmpty($code);
        $this->post(route('customer.otp.verify'), ['code' => $code])->assertRedirect(route('customer.khata'));
    }

    public function test_customer_sees_only_own_khata(): void
    {
        $this->loginAs('9822012345');

        $this->get(route('customer.khata'))->assertOk()->assertSee('Spice Garden')->assertSee('3,000');

        $own = KhataAccount::whereHas('customer', fn ($q) => $q->where('mobile', '9822012345'))->first();
        $this->get(route('customer.khata.show', $own->id))->assertOk()->assertSee('Monthly history');

        $other = KhataAccount::whereHas('customer', fn ($q) => $q->where('mobile', '9765432109'))->first();
        $this->get(route('customer.khata.show', $other->id))->assertNotFound();
    }

    public function test_wrong_code_fails_and_codes_are_single_use(): void
    {
        $this->post(route('customer.otp.send'), ['mobile' => '9822012345']);
        $code = session('demo_otp');
        $this->post(route('customer.otp.verify'), ['code' => '000000' === $code ? '111111' : '000000'])->assertSessionHasErrors('code');
        $this->post(route('customer.otp.verify'), ['code' => $code])->assertRedirect(route('customer.khata'));

        $this->post(route('customer.logout'));
        session(['otp_mobile' => '9822012345']);
        $this->post(route('customer.otp.verify'), ['code' => $code])->assertSessionHasErrors('code');
    }

    public function test_unknown_number_gets_same_message_but_no_code(): void
    {
        $this->post(route('customer.otp.send'), ['mobile' => '9000099999'])
            ->assertSessionHas('success')->assertSessionMissing('demo_otp');
        $this->assertDatabaseMissing('customer_otps', ['mobile' => '9000099999']);
    }

    public function test_khata_requires_login(): void
    {
        $this->get(route('customer.khata'))->assertRedirect(route('customer.login'));
    }

    public function test_deactivated_customer_cannot_log_in(): void
    {
        Customer::where('mobile', '9822012345')->update(['is_active' => false]);
        $this->post(route('customer.otp.send'), ['mobile' => '9822012345'])->assertSessionMissing('demo_otp');
    }
}
