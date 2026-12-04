<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Country;
use App\Models\JobListing;
use App\Models\Page;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_security_headers_and_no_store_on_sensitive_routes(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('X-Permitted-Cross-Domain-Policies', 'none')
            ->assertHeader('Content-Security-Policy', "frame-ancestors 'self'; base-uri 'self'; object-src 'none'; upgrade-insecure-requests")
            ->assertHeaderMissing('X-Powered-By');

        $admin = User::create(['name' => 'Admin', 'email' => 'sec-admin@example.com', 'password' => 'secret-123', 'role' => 'admin']);
        $cc = (string) $this->actingAs($admin)->get('/admin')->assertOk()->headers->get('Cache-Control');
        $this->assertStringContainsString('no-store', $cc);
    }

    public function test_admin_pages_keep_their_tool_scripts(): void
    {
        // أداة الرواتب (/salaries) صفحة من جدول pages وشغالة بسكربت جوه المحتوى
        Page::create(['title' => 'دليل الرواتب', 'slug' => 'tool-page', 'status' => 'published',
            'body' => '<div class="wz-sal"><style>.wz-sal{color:red}</style><button id="sbtn">اعرف الراتب</button><script>window.salTool=1</script></div>']);

        $html = $this->get('/tool-page')->assertOk()->getContent();
        $this->assertStringContainsString('<script>window.salTool=1</script>', $html);
        $this->assertStringContainsString('.wz-sal{color:red}', $html);
    }

    public function test_xss_payloads_are_stripped_from_job_descriptions(): void
    {
        $sa = Country::where('code', 'SA')->first();
        $payload = '<p>وصف نظيف</p><script>alert("xss")</script><img src=x onerror="alert(1)"><iframe src="https://evil.test"></iframe><a href="javascript:alert(1)">اضغط</a>';
        $job = JobListing::create([
            'title' => 'وظيفة آمنة', 'slug' => 'safe-job',
            'country_id' => $sa->id, 'description' => $payload, 'published_at' => now(),
        ]);

        $html = $this->get($job->url())->assertOk()->getContent();
        $this->assertStringContainsString('وصف نظيف', $html);
        $this->assertStringNotContainsString('<script>alert("xss")</script>', $html);
        $this->assertStringNotContainsString('onerror=', $html);
        $this->assertStringNotContainsString('<iframe', $html);
        $this->assertStringNotContainsString('javascript:alert', $html);
    }

    public function test_idor_and_broken_access_control_are_blocked(): void
    {
        $sa = Country::where('code', 'SA')->first();
        $coA = Company::create(['name' => 'شركة أ', 'slug' => 'co-a', 'country_id' => $sa->id, 'verified' => true]);
        $coB = Company::create(['name' => 'شركة ب', 'slug' => 'co-b', 'country_id' => $sa->id, 'verified' => true]);

        $userA = User::create(['name' => 'أ', 'email' => 'a@co.test', 'password' => 'secret-123', 'role' => 'company', 'company_id' => $coA->id]);
        $seeker = User::create(['name' => 'باحث', 'email' => 'seeker@test.com', 'password' => 'secret-123', 'role' => 'seeker']);
        $jobB = JobListing::create(['title' => 'وظيفة ب', 'slug' => 'job-b', 'company_id' => $coB->id, 'country_id' => $sa->id, 'published_at' => now()]);
        $draftJob = JobListing::create(['title' => 'مسودة', 'slug' => 'draft-job', 'company_id' => $coA->id, 'country_id' => $sa->id, 'status' => 'draft']);

        // شركة أ ماينفعش تعدّل أو تقفل وظيفة شركة ب
        $this->actingAs($userA)->get("/employer/jobs/{$jobB->id}/edit")->assertNotFound();
        $this->actingAs($userA)->post("/employer/jobs/{$jobB->id}/close")->assertNotFound();

        // باحث ماينفعش يدخل لوحة الشركة ولا لوحة الأدمن
        $this->actingAs($seeker)->get('/employer')->assertForbidden();
        $this->actingAs($seeker)->get('/admin/users')->assertRedirect('/admin/login');

        // ماينفعش حفظ أو تقديم على وظيفة مسودة
        $this->actingAs($seeker)->post(route('account.jobs.save', $draftJob))->assertNotFound();
        $this->actingAs($seeker)->post(route('account.jobs.apply', $draftJob))->assertNotFound();
    }

    public function test_privilege_escalation_via_register_is_blocked(): void
    {
        $this->post('/register', [
            'name' => 'مهاجم', 'email' => 'attacker@example.com',
            'password' => 'Password123!', 'password_confirmation' => 'Password123!',
            'role' => 'admin',
        ])->assertRedirect('/account');

        $user = User::firstWhere('email', 'attacker@example.com');
        $this->assertSame('seeker', $user->role);
        $this->assertFalse($user->isAdmin());
    }

    public function test_admin_login_rate_limiting_blocks_brute_force(): void
    {
        User::create(['name' => 'Admin', 'email' => 'bf@example.com', 'password' => 'correct-pass', 'role' => 'admin']);
        for ($i = 0; $i < 5; $i++) {
            $this->post('/admin/login', ['email' => 'bf@example.com', 'password' => 'wrong-pass']);
        }
        $this->post('/admin/login', ['email' => 'bf@example.com', 'password' => 'wrong-pass'])
            ->assertSessionHasErrors('email');
    }

    public function test_contact_honeypot_and_moyasar_webhook_spoofing_are_blocked(): void
    {
        Mail::fake();
        // فخ البوتات في /contact
        $this->post('/contact', [
            'topic' => 'باحث عن عمل', 'name' => 'Bot', 'email' => 'bot@example.com',
            'message' => 'Spam message here 12345', 'website' => 'https://spam.test',
        ])->assertSessionHasErrors('website');
        Mail::assertNothingSent();

        // Webhook مزيف بمبلغ غلط مايفعّلش الباقة
        $sa = Country::where('code', 'SA')->first();
        $co = Company::create(['name' => 'شركة', 'slug' => 'co-pay', 'country_id' => $sa->id]);
        $plan = Plan::firstOrCreate(['slug' => 'pro'], ['name' => 'برو', 'price' => 199, 'currency' => 'SAR', 'job_limit' => 10, 'active' => true]);
        $payment = Payment::create(['company_id' => $co->id, 'plan_id' => $plan->id, 'amount' => 19900, 'currency' => 'SAR', 'provider' => 'moyasar', 'provider_id' => 'inv_fake_1', 'status' => 'initiated']);

        Http::fake(['api.moyasar.com/*' => Http::response(['id' => 'inv_fake_1', 'status' => 'paid', 'amount' => 100, 'currency' => 'SAR'])]);
        $this->postJson('/webhooks/moyasar', ['id' => 'inv_fake_1', 'status' => 'paid'])->assertNoContent();
        $this->assertSame('failed', $payment->fresh()->status);
    }

    public function test_database_backup_command_creates_compressed_backup(): void
    {
        Storage::fake('local');
        $this->artisan('wazafna:backup-db')->assertExitCode(0);
        $files = Storage::disk('local')->files('backups');
        $this->assertCount(1, $files);
        $this->assertStringEndsWith('.gz', $files[0]);
    }
}
