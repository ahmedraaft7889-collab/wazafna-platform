<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Company;
use App\Models\Country;
use App\Models\JobListing;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\User;
use App\Services\Billing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class EmployerTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function employer(bool $verified = false): User
    {
        $company = Company::create(['name' => 'شركة النخبة', 'slug' => 'elite', 'verified' => $verified, 'country_id' => Country::where('code', 'SA')->value('id')]);

        return User::factory()->create(['role' => 'company', 'company_id' => $company->id]);
    }

    private function jobData(array $over = []): array
    {
        return $over + [
            'title' => 'محاسب عام في الرياض',
            'description' => "شركة النخبة تبحث عن محاسب عام بخبرة سنتين للعمل في مقر الشركة بالرياض.\n\nدوام كامل.",
            'category_id' => Category::firstOrCreate(['slug' => 'accounting'], ['name' => 'المحاسبة'])->id,
            'country_id' => Country::where('code', 'SA')->value('id'),
            'employment_type' => 'FULL_TIME', 'salary_period' => 'MONTH', 'salary_min' => 6000,
            'apply_whatsapp' => '966500000000',
        ];
    }

    public function test_pricing_page_lists_plans(): void
    {
        $this->get('/employers')->assertOk()->assertSee('احترافية')->assertSee('499');
    }

    public function test_company_registers_and_gets_free_plan(): void
    {
        $this->post('/employer/register', [
            'company' => 'مؤسسة الأمل للتجارة', 'name' => 'سارة', 'email' => 'HR@Amal.test', 'phone' => '966500000001',
            'country_id' => Country::where('code', 'SA')->value('id'), 'password' => 'strong-pass-1', 'password_confirmation' => 'strong-pass-1',
        ])->assertRedirect('/employer');

        $user = User::where('email', 'hr@amal.test')->first();
        $this->assertTrue($user->isEmployer());
        $this->assertFalse($user->company->verified);
        $this->assertSame('free', $user->company->activeSubscription()->plan->slug);
        $this->assertAuthenticatedAs($user);
        $this->get('/employer')->assertOk()->assertSee('مجانية');
    }

    public function test_unified_register_creates_seeker_or_company(): void
    {
        $this->get('/register')->assertOk()->assertSee('باحث عن وظيفة')->assertSee('شركة');
        $this->get('/employer/register?plan=pro')->assertRedirect(route('register', ['type' => 'company', 'plan' => 'pro']));

        $this->post('/register', ['type' => 'seeker', 'name' => 'أحمد', 'email' => 'Seeker@Test.test', 'password' => 'strong-pass-1', 'password_confirmation' => 'strong-pass-1'])
            ->assertRedirect('/account');
        $seeker = User::where('email', 'seeker@test.test')->first();
        $this->assertSame('seeker', $seeker->role);
        $this->get('/account')->assertOk()->assertSee('أهلًا أحمد');
        // الباحث عن عمل مايقدرش ينزّل وظايف
        $this->get('/employer/jobs/create')->assertForbidden();
        $this->post('/logout')->assertRedirect('/');

        $this->post('/register', [
            'type' => 'company', 'company' => 'مؤسسة النور', 'name' => 'منى', 'email' => 'hr@noor.test', 'phone' => '966500000009',
            'country_id' => Country::where('code', 'SA')->value('id'), 'password' => 'strong-pass-1', 'password_confirmation' => 'strong-pass-1',
        ])->assertRedirect('/employer');
        $this->assertTrue(User::where('email', 'hr@noor.test')->first()->isEmployer());
    }

    public function test_one_login_page_routes_each_role(): void
    {
        $this->post('/login', ['email' => $this->employer()->email, 'password' => 'password'])->assertRedirect('/employer');
    }

    public function test_honeypot_blocks_bots(): void
    {
        $this->post('/employer/register', ['company' => 'x', 'website' => 'spam'])->assertSessionHasErrors('website');
    }

    public function test_unverified_company_job_waits_for_review_and_uses_quota(): void
    {
        $user = $this->employer();
        $this->actingAs($user)->post('/employer/jobs', $this->jobData(['description' => "<script>alert(1)</script>شركة النخبة تبحث عن محاسب عام بخبرة سنتين للعمل في مقر الشركة بالرياض فورًا."]))
            ->assertRedirect('/employer');

        $job = JobListing::latest('id')->first();
        $this->assertSame('pending', $job->status);
        $this->assertSame($user->company_id, $job->company_id);
        $this->assertStringNotContainsString('<script>', $job->description);
        $this->assertSame(1, $user->company->activeSubscription()->jobs_used);
        $this->get($job->url())->assertNotFound(); // مش ظاهرة لحد الموافقة

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->post("/admin/jobs/{$job->id}/approve");
        $this->get($job->fresh()->url())->assertOk();
    }

    public function test_verified_company_publishes_immediately_with_plan_duration(): void
    {
        $user = $this->employer(true);
        $this->actingAs($user)->post('/employer/jobs', $this->jobData());
        $job = JobListing::latest('id')->first();
        $this->assertSame('published', $job->status);
        $this->assertEquals(30, (int) round(now()->diffInDays($job->expires_at)));
    }

    public function test_quota_is_enforced(): void
    {
        $user = $this->employer(true);
        $this->actingAs($user)->post('/employer/jobs', $this->jobData());
        $this->actingAs($user)->post('/employer/jobs', $this->jobData());
        $this->actingAs($user)->get('/employer/jobs/create')->assertRedirect('/employer/billing');
        $this->actingAs($user)->post('/employer/jobs', $this->jobData())->assertForbidden();
        $this->assertSame(2, JobListing::count());
    }

    public function test_apply_method_required(): void
    {
        $this->actingAs($this->employer())->post('/employer/jobs', $this->jobData(['apply_whatsapp' => '']))->assertSessionHasErrors('apply_email');
    }

    public function test_company_cannot_touch_other_companies_jobs(): void
    {
        $other = JobListing::create(['title' => 'x', 'slug' => 'x', 'published_at' => now()]);
        $user = $this->employer();
        $this->actingAs($user)->get("/employer/jobs/{$other->id}/edit")->assertNotFound();
        $this->actingAs($user)->post("/employer/jobs/{$other->id}/close")->assertNotFound();
        $this->actingAs($user)->get('/admin')->assertRedirect("/admin/login"); // بيخرج ويروح لدخول الإدارة
    }

    public function test_checkout_creates_moyasar_invoice_and_return_activates_plan(): void
    {
        config(['services.moyasar.secret' => 'sk_test_x', 'wazafna.payments.gulf_online' => true]);
        Http::fake([
            'api.moyasar.com/v1/invoices' => Http::response(['id' => 'inv-1', 'status' => 'initiated', 'url' => 'https://checkout.moyasar.com/invoices/inv-1', 'amount' => 49900, 'currency' => 'SAR'], 201),
            'api.moyasar.com/v1/invoices/inv-1' => Http::response(['id' => 'inv-1', 'status' => 'paid', 'amount' => 49900, 'currency' => 'SAR', 'payments' => []]),
        ]);
        $user = $this->employer();
        app(Billing::class)->current($user->company);

        $this->actingAs($user)->post('/employer/billing/pro')->assertRedirect('https://checkout.moyasar.com/invoices/inv-1');
        $payment = Payment::first();
        $this->assertSame(49900, $payment->amount);
        Http::assertSent(fn ($r) => $r->url() === 'https://api.moyasar.com/v1/invoices' && $r['amount'] === 49900 && $r->hasHeader('Authorization', 'Basic '.base64_encode('sk_test_x:')));

        $this->actingAs($user)->get("/employer/payments/{$payment->id}/return")->assertRedirect('/employer/billing');
        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertSame('pro', $user->company->activeSubscription()->plan->slug);

        // إشعار مكرر مايفعّلش مرتين
        $this->post('/webhooks/moyasar', ['id' => 'inv-1'])->assertNoContent();
        $this->assertSame(1, $user->company->subscriptions()->where('status', 'active')->count());
    }

    public function test_webhook_does_not_trust_payload_and_checks_amount(): void
    {
        config(['services.moyasar.secret' => 'sk_test_x', 'wazafna.payments.gulf_online' => true]);
        Http::fake(['api.moyasar.com/v1/invoices/inv-2' => Http::response(['id' => 'inv-2', 'status' => 'paid', 'amount' => 100, 'currency' => 'SAR'])]);
        $user = $this->employer();
        $payment = Payment::create(['company_id' => $user->company_id, 'plan_id' => Plan::where('slug', 'pro')->value('id'), 'amount' => 49900, 'provider_id' => 'inv-2']);

        $this->post('/webhooks/moyasar', ['id' => 'inv-2', 'status' => 'paid', 'amount' => 49900])->assertNoContent();
        $this->assertSame('failed', $payment->fresh()->status);
        $this->assertNull($user->company->activeSubscription());
    }

    public function test_gulf_checkout_says_coming_soon_while_disabled(): void
    {
        config(['services.moyasar.secret' => 'sk_test_x', 'wazafna.payments.gulf_online' => false]);
        $user = $this->employer();
        $this->actingAs($user)->get('/employer/billing')->assertSee('الدفع أونلاين قريبًا')->assertDontSee('/employer/billing/pro"', false);
        $this->actingAs($user)->from('/employer/billing')->post('/employer/billing/basic')
            ->assertRedirect('/employer/billing')->assertSessionHas('bad');
        $this->assertSame(0, Payment::count());
    }

    public function test_admin_assigns_plan_manually(): void
    {
        $user = $this->employer();
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->post("/admin/companies/{$user->company_id}/plan", ['plan_id' => Plan::where('slug', 'basic')->value('id')]);
        $this->assertSame('basic', $user->company->activeSubscription()->plan->slug);
        $this->actingAs($admin)->get('/admin/billing')->assertOk()->assertSee('شركة النخبة');
    }

    public function test_blocked_company_cannot_use_account(): void
    {
        $user = $this->employer();
        $user->company->update(['status' => 'blocked']);
        $this->actingAs($user)->get('/employer')->assertForbidden();
    }

    public function test_employer_pages_render_and_are_noindex(): void
    {
        $user = $this->employer();
        foreach (['/employer', '/employer/jobs/create', '/employer/company', '/employer/billing'] as $url) {
            $this->actingAs($user)->get($url)->assertOk()->assertSee('noindex', false);
        }
        $this->get('/robots.txt')->assertSee('Disallow: /employer/');
    }

    private function egyptian(): User
    {
        $company = Company::create(['name' => 'شركة القاهرة', 'slug' => 'cairo-co', 'country_id' => Country::where('code', 'EG')->value('id')]);

        return User::factory()->create(['role' => 'company', 'company_id' => $company->id]);
    }

    public function test_egyptian_company_pays_by_wallet_and_admin_approves(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        $user = $this->egyptian();
        $this->actingAs($user)->get('/employer/billing')->assertSee('1,199')->assertSee('جنيه');
        $this->actingAs($user)->post('/employer/billing/pro')->assertRedirect('/employer/billing/pro/wallet');
        $this->actingAs($user)->get('/employer/billing/pro/wallet')->assertOk()->assertSee('01033714121');

        $this->actingAs($user)->post('/employer/billing/pro/wallet', [
            'payer' => '01012345678',
            'receipt' => \Illuminate\Http\UploadedFile::fake()->image('r.png', 400, 800),
        ])->assertRedirect('/employer/billing');

        $payment = Payment::first();
        $this->assertSame(['review', 'EGP', 119900, 'wallet'], [$payment->status, $payment->currency, $payment->amount, $payment->provider]);
        \Illuminate\Support\Facades\Storage::disk('local')->assertExists($payment->receipt);
        $this->assertSame('free', app(Billing::class)->current($user->company)->plan->slug);

        // تاني تحويل وهو لسه بيتراجع: مرفوض
        $this->actingAs($user)->post('/employer/billing/pro/wallet', ['payer' => '01012345678', 'receipt' => \Illuminate\Http\UploadedFile::fake()->image('r.png')])
            ->assertSessionHas('bad');

        // الإيصال مش متاح غير للمدير
        $this->actingAs($user)->get("/admin/billing/payments/{$payment->id}/receipt")->assertRedirect("/admin/login");
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get('/admin/billing')->assertSee('شركة القاهرة')->assertSee('01012345678');
        $this->actingAs($admin)->get("/admin/billing/payments/{$payment->id}/receipt")->assertOk();

        $this->actingAs($admin)->post("/admin/billing/payments/{$payment->id}/review", ['decision' => 'approve']);
        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertSame('pro', $user->company->activeSubscription()->plan->slug);
        $this->actingAs($admin)->post("/admin/billing/payments/{$payment->id}/review", ['decision' => 'approve'])->assertNotFound();
    }

    public function test_admin_can_reject_wallet_transfer_with_reason(): void
    {
        $user = $this->egyptian();
        $payment = Payment::create(['company_id' => $user->company_id, 'plan_id' => Plan::where('slug', 'basic')->value('id'), 'amount' => 49900,
            'currency' => 'EGP', 'provider' => 'wallet', 'status' => 'review', 'payer' => '01012345678']);
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->post("/admin/billing/payments/{$payment->id}/review", ['decision' => 'reject', 'note' => 'المبلغ ماوصلش']);
        $this->assertSame('failed', $payment->fresh()->status);
        $this->actingAs($user)->get('/employer/billing')->assertSee('المبلغ ماوصلش');
        $this->assertNotSame('basic', $user->company->activeSubscription()?->plan->slug);
    }

    public function test_wallet_rejects_bad_number_and_gulf_companies(): void
    {
        $user = $this->egyptian();
        $this->actingAs($user)->post('/employer/billing/pro/wallet', ['payer' => '12345', 'receipt' => \Illuminate\Http\UploadedFile::fake()->image('r.png')])
            ->assertSessionHasErrors('payer');
        $this->actingAs($this->employer())->get('/employer/billing/pro/wallet')->assertNotFound();
    }
}
