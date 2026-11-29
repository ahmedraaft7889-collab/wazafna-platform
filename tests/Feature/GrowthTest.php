<?php

namespace Tests\Feature;

use App\Mail\ConfirmSubscription;
use App\Mail\JobAlert;
use App\Mail\NewsletterMail;
use App\Models\AdSlot;
use App\Models\Category;
use App\Models\Country;
use App\Models\JobListing;
use App\Models\Location;
use App\Models\Newsletter;
use App\Models\Subscriber;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class GrowthTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function admin(): User
    {
        return User::create(['name' => 'A', 'email' => 'admin@x.test', 'password' => 'secret-pass-1', 'role' => 'admin']);
    }

    private function job(Location $loc, ?Category $cat = null, array $attrs = []): JobListing
    {
        return JobListing::create($attrs + ['title' => 'محاسب', 'slug' => 'accountant', 'location_id' => $loc->id, 'country_id' => $loc->country_id,
            'category_id' => $cat?->id, 'published_at' => now()]);
    }

    public function test_egypt_is_open_with_cities_and_pound(): void
    {
        $eg = Country::where('code', 'EG')->first();
        $this->assertTrue((bool) $eg->active);
        $cairo = Location::where('slug', 'cairo')->first();
        $this->assertSame($eg->id, $cairo->country_id);
        $this->assertGreaterThanOrEqual(30, Location::where('country_id', $eg->id)->count());

        $this->job($cairo, null, ['salary_min' => 9000]);
        $this->get('/jobs/egypt')->assertOk()->assertSee('وظائف مصر');
        $this->get('/jobs/cairo')->assertOk()->assertSee('جنيه');
        $this->get('/')->assertSee('وظائف مصر');

        // تشغيل الـ seeder تاني مايكررش المدن
        $before = Location::count();
        $this->seed();
        $this->assertSame($before, Location::count());
    }

    public function test_alert_signup_confirm_send_and_one_click_unsubscribe(): void
    {
        Mail::fake();
        $cairo = Location::where('slug', 'cairo')->first();
        $acc = Category::create(['name' => 'المحاسبة', 'slug' => 'accounting']);

        $this->post('/alerts', ['email' => 'Sara@Example.com', 'location_id' => $cairo->id, 'category_id' => $acc->id])
            ->assertRedirect()->assertSessionHas('alert_ok');
        $sub = Subscriber::firstWhere('email', 'sara@example.com');
        $this->assertNull($sub->confirmed_at);
        $this->assertSame($cairo->country_id, $sub->country_id); // المدينة بتحدد الدولة
        Mail::assertSent(ConfirmSubscription::class, fn ($m) => $m->hasTo('sara@example.com'));

        // قبل التأكيد مفيش تنبيهات
        $this->artisan('wazafna:send-alerts')->assertSuccessful();
        Mail::assertNotSent(JobAlert::class);

        $this->get("/alerts/confirm/{$sub->token}")->assertOk()->assertSee('اتأكد');
        $sub->update(['checked_at' => now()->subDays(2), 'last_sent_at' => now()->subHour()]);

        $match = $this->job($cairo, $acc, ['title' => 'محاسب عام في القاهرة']);
        $this->job($cairo, null, ['title' => 'سواق']);                                // مجال تاني
        $this->job(Location::where('slug', 'giza')->first(), $acc, ['title' => 'محاسب في الجيزة']); // مدينة تانية
        $this->job($cairo, $acc, ['title' => 'قديمة', 'published_at' => now()->subDays(3)]);     // قبل آخر إرسال

        $this->artisan('wazafna:send-alerts')->assertSuccessful();
        Mail::assertSent(JobAlert::class, fn ($m) => $m->jobs->pluck('id')->all() === [$match->id]);

        // التشغيل التاني في نفس اليوم مايبعتش تاني
        $this->artisan('wazafna:send-alerts')->assertSuccessful();
        Mail::assertSent(JobAlert::class, 1);

        // زرار إلغاء الاشتراك في جيميل: POST من غير CSRF
        $this->post("/alerts/unsubscribe/{$sub->token}", ['List-Unsubscribe' => 'One-Click'])->assertOk();
        $this->assertNotNull($sub->fresh()->unsubscribed_at);
    }

    public function test_alert_email_renders_with_unsubscribe_header(): void
    {
        $cairo = Location::where('slug', 'cairo')->first();
        $sub = Subscriber::create(['email' => 'a@b.test', 'location_id' => $cairo->id, 'confirmed_at' => now()]);
        $mail = new JobAlert($sub, collect([$this->job($cairo, null, ['title' => 'مهندس مدني'])]));
        $html = $mail->render();
        $this->assertStringContainsString('مهندس مدني', $html);
        $this->assertStringContainsString(route('alerts.unsubscribe', $sub->token), $html);
        $this->assertStringContainsString('One-Click', $mail->headers()->text['List-Unsubscribe-Post']);
    }

    public function test_active_subscriber_cannot_be_changed_by_someone_else_and_bots_are_ignored(): void
    {
        Mail::fake();
        $sub = Subscriber::create(['email' => 'x@y.test', 'confirmed_at' => now(), 'category_id' => null]);
        $this->post('/alerts', ['email' => 'x@y.test', 'category_id' => Category::create(['name' => 'ت', 'slug' => 't'])->id])
            ->assertSessionHas('alert_ok');
        $this->assertNull($sub->fresh()->category_id);

        $this->post('/alerts', ['email' => 'bot@y.test', 'website' => 'http://spam']);
        $this->assertFalse(Subscriber::where('email', 'bot@y.test')->exists());
        Mail::assertNothingSent();
    }

    public function test_subscriber_manages_preferences_with_token(): void
    {
        $sub = Subscriber::create(['email' => 'm@y.test', 'confirmed_at' => now()]);
        $this->get("/alerts/manage/{$sub->token}")->assertOk()->assertSee('m@y.test');
        $this->put("/alerts/manage/{$sub->token}", ['frequency' => 'weekly', 'alerts' => 1, 'newsletter' => 0])->assertRedirect();
        $this->assertSame('weekly', $sub->fresh()->frequency);
        $this->assertFalse($sub->fresh()->newsletter);
    }

    public function test_newsletter_goes_out_in_batches_within_hourly_budget(): void
    {
        Mail::fake();
        config(['wazafna.mail_per_hour' => 2]);
        foreach (['a', 'b', 'c'] as $x) {
            Subscriber::create(['email' => "$x@n.test", 'confirmed_at' => now(), 'newsletter' => true]);
        }
        Subscriber::create(['email' => 'no@n.test', 'confirmed_at' => now(), 'newsletter' => false]);
        Subscriber::create(['email' => 'pending@n.test', 'newsletter' => true]);
        $admin = $this->admin();

        $this->actingAs($admin)->post('/admin/newsletters', ['subject' => 'نصايح المقابلة', 'body' => "أهلًا\n\n**جرّب كده**", 'include_jobs' => 1])->assertRedirect();
        $n = Newsletter::first();
        $this->actingAs($admin)->get("/admin/newsletters/{$n->id}/edit")->assertOk()->assertSee('3');
        $this->actingAs($admin)->post("/admin/newsletters/{$n->id}/test");
        Mail::assertSent(NewsletterMail::class, fn ($m) => $m->hasTo('admin@x.test'));
        $this->actingAs($admin)->post("/admin/newsletters/{$n->id}/send");

        $this->artisan('wazafna:send-newsletter');
        $this->assertSame(2, $n->fresh()->sent_count);   // الحصة خلصت
        $this->assertSame('sending', $n->fresh()->status);

        $this->travel(1)->hours();
        $this->artisan('wazafna:send-newsletter');
        $this->artisan('wazafna:send-newsletter');
        $this->assertSame(3, $n->fresh()->sent_count);
        $this->assertSame('sent', $n->fresh()->status);
        Mail::assertNotSent(NewsletterMail::class, fn ($m) => $m->hasTo('no@n.test') || $m->hasTo('pending@n.test'));
        $this->assertStringContainsString('<strong>جرّب كده</strong>', $n->html());
    }

    public function test_ad_impressions_and_clicks_are_counted_for_live_slots_only(): void
    {
        $live = AdSlot::where('key', 'home_middle')->first();
        $live->update(['provider' => 'direct', 'code' => '<b>اعلان</b>', 'active' => true]);

        $this->post('/ad-event', ['k' => 'home_middle,job_sidebar,nope', 't' => 'i'])->assertNoContent();
        $this->post('/ad-event', ['k' => 'home_middle', 't' => 'i']);
        $this->post('/ad-event', ['k' => 'home_middle', 't' => 'c']);

        $row = DB::table('ad_stats')->where('ad_slot_id', $live->id)->first();
        $this->assertSame([2, 1], [(int) $row->impressions, (int) $row->clicks]);
        $this->assertSame(1, DB::table('ad_stats')->count()); // المقفول ماتعدّش

        $html = $this->get('/')->assertSee('data-slot="home_middle"', false)->assertSee('sendBeacon')->getContent();
        $this->assertLessThan(20 * 1024, strlen($html));

        $admin = $this->admin();
        $this->actingAs($admin)->get('/admin/ads/report?days=7')->assertOk()->assertSee('2');
        $this->actingAs($admin)->get('/admin/ads')->assertOk()->assertSee('2 مشاهدة');
        $this->actingAs($admin)->get('/admin/subscribers')->assertOk();
    }

    public function test_staging_copy_is_not_indexed(): void
    {
        config(['wazafna.staging' => true]);
        $this->get('/robots.txt')->assertSee("Disallow: /\n", false)->assertDontSee('Sitemap');
        $this->get('/')->assertSee('noindex, follow', false);
    }
}
