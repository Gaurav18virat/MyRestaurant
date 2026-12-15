<?php

namespace Tests\Feature;

use App\Http\Middleware\ConfirmFinancialAccess;
use App\Models\KhataAccount;
use App\Models\KhataPayment;
use App\Services\EarningsReportService;
use App\Services\KhataService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\SeedsDemoData;
use Tests\TestCase;

class KhataAndEarningsTest extends TestCase
{
    use RefreshDatabase, SeedsDemoData;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedDemo();
    }

    public function test_seeded_rahul_matches_spec_example(): void
    {
        $rahul = KhataAccount::whereHas('customer', fn ($q) => $q->where('mobile', '9822012345'))->first();
        $this->assertEquals(5000, (float) $rahul->total_purchases);
        $this->assertEquals(2000, (float) $rahul->total_paid);
        $this->assertEquals(3000, (float) $rahul->balance);
    }

    public function test_purchase_with_partial_payment_and_separate_payment_rows(): void
    {
        $account = app(KhataService::class)->openAccount($this->spice, 'Test', '9811111111');

        $this->actingAs($this->owner)->post(route('owner.khata.purchase', $account), [
            'transaction_date' => now()->toDateString(), 'description' => 'Bill', 'amount' => 1000, 'amount_paid' => 500, 'payment_method' => 'cash',
        ])->assertSessionHasNoErrors();

        $account->refresh();
        $this->assertEquals(1000, (float) $account->total_purchases);
        $this->assertEquals(500, (float) $account->total_paid);
        $this->assertEquals(500, (float) $account->balance);

        $this->post(route('owner.khata.payment', $account), ['payment_date' => now()->toDateString(), 'amount' => 200, 'payment_method' => 'digital'])
            ->assertSessionHasNoErrors();
        $this->assertSame(2, $account->payments()->count()); // each payment is its own row
        $this->assertEquals(300, (float) $account->fresh()->balance);

        // Overpayment is rejected
        $this->post(route('owner.khata.payment', $account), ['payment_date' => now()->toDateString(), 'amount' => 999, 'payment_method' => 'cash'])
            ->assertSessionHasErrors('payment_amount');
        $this->assertEquals(300, (float) $account->fresh()->balance);
    }

    public function test_payments_are_immutable(): void
    {
        $this->expectException(\LogicException::class);
        KhataPayment::first()->update(['amount' => 1]);
    }

    public function test_purchase_edit_is_audited_and_recalculates(): void
    {
        $account = app(KhataService::class)->openAccount($this->spice, 'Edit', '9812222222');
        $svc = app(KhataService::class);
        $txn = $svc->addPurchase($account, ['transaction_date' => now()->toDateString(), 'description' => 'Typo', 'amount' => 900], $this->owner);

        $this->actingAs($this->owner)->put(route('owner.khata.transaction.update', $txn), [
            'transaction_date' => now()->toDateString(), 'description' => 'Fixed', 'amount' => 600, 'reason' => 'Wrong amount',
        ])->assertSessionHasNoErrors();

        $this->assertEquals(600, (float) $account->fresh()->balance);
        $this->assertDatabaseHas('audit_logs', ['action' => 'khata.purchase_edited', 'auditable_id' => $txn->id]);
        $this->assertDatabaseHas('earnings_records', ['khata_transaction_id' => $txn->id, 'amount' => 600]);
    }

    public function test_unpaid_khata_is_not_counted_as_received(): void
    {
        $account = app(KhataService::class)->openAccount($this->spice, 'Credit', '9813333333');
        $svc = app(EarningsReportService::class);
        [$s, $e] = $svc->range($this->spice, 'today');
        $before = $svc->summary($this->spice, $s, $e);

        app(KhataService::class)->addPurchase($account, ['transaction_date' => $this->spice->today(), 'description' => 'Credit', 'amount' => 700, 'amount_paid' => 100], $this->owner);
        $after = $svc->summary($this->spice, $s, $e);

        $this->assertEquals($before['total_collected'] + 100, $after['total_collected']);
        $this->assertEquals($before['khata_credit_sales'] + 700, $after['khata_credit_sales']);
        $this->assertEquals($before['total_sales'] + 700, $after['total_sales']);
    }

    public function test_earnings_require_password_confirmation(): void
    {
        $this->actingAs($this->owner);
        $this->get(route('owner.earnings.index'))->assertRedirect(route('owner.finance.confirm'));

        $this->post(route('owner.finance.confirm'), ['password' => 'wrong'])->assertSessionHasErrors('password');
        $this->get(route('owner.earnings.index'))->assertRedirect(route('owner.finance.confirm'));

        $this->post(route('owner.finance.confirm'), ['password' => 'Owner@12345'])->assertRedirect(route('owner.earnings.index'));
        $this->get(route('owner.earnings.index'))->assertOk()->assertSee('Total collected')
            ->assertHeader('Cache-Control', 'must-revalidate, no-cache, no-store, private');
        $this->assertDatabaseHas('login_activities', ['user_id' => $this->owner->id, 'event' => 'finance_unlock']);

        // Expired unlock
        session([ConfirmFinancialAccess::SESSION_KEY => time() - 3600]);
        $this->get(route('owner.earnings.index'))->assertRedirect(route('owner.finance.confirm'));
    }

    public function test_exports_work_when_unlocked(): void
    {
        $this->actingAs($this->owner)->withSession([ConfirmFinancialAccess::SESSION_KEY => time()]);
        $this->get(route('owner.earnings.export', ['format' => 'pdf', 'period' => 'this_month']))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->get(route('owner.earnings.export', ['format' => 'excel', 'period' => 'this_month']))->assertOk();
        $this->get(route('owner.khata.ledger', KhataAccount::where('restaurant_id', $this->spice->id)->first()))->assertOk()->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_public_page_never_exposes_financial_or_customer_data(): void
    {
        $html = $this->get(route('restaurant.show', 'spice-garden'))->assertOk()->getContent();
        foreach (['Rahul Verma', '9822012345', 'Outstanding', 'Khata credit', 'Total collected', 'earnings'] as $secret) {
            $this->assertStringNotContainsStringIgnoringCase($secret, $html, "Public page leaked: $secret");
        }
    }
}
