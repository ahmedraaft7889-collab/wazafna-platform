<?php

namespace Tests\Feature;

use App\Models\AdSlot;
use App\Models\Category;
use App\Models\Company;
use App\Models\Country;
use App\Models\JobListing;
use App\Models\Location;
use App\Models\Page;
use App\Models\Plan;
use App\Models\Post;
use App\Models\Redirect;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function staff(string $role = 'admin'): User
    {
        return User::factory()->create(['role' => $role]);
    }

    private function riyadh(): Location
    {
        return Location::firstOrCreate(['slug' => 'riyadh'], ['name' => 'الرياض', 'country_id' => Country::where('code', 'SA')->value('id')]);
    }

    public function test_guests_are_sent_to_login_and_seekers_are_refused(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/login')->assertOk()->assertSee('noindex', false);

        $seeker = User::factory()->create(['role' => 'seeker', 'password' => 'secret-pass-123']);
        $this->post('/admin/login', ['email' => $seeker->email, 'password' => 'secret-pass-123'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($seeker)->get('/admin')->assertRedirect("/admin/login");
    }

    public function test_staff_can_log_in_and_see_dashboard(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'password' => 'secret-pass-123']);
        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'secret-pass-123'])->assertRedirect('/admin');
        $this->get('/admin')->assertOk()->assertSee('شغل السيو المستني');
    }

    public function test_dashboard_shows_google_summary_cards(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        \App\Services\Google\Reports::store('gsc.totals', ['now' => ['clicks' => 120, 'impr' => 5000], 'prev' => ['clicks' => 100, 'impr' => 4000]]);
        \App\Services\Google\Reports::store('kw.gsc', [['q' => 'وظائف الرياض', 'page' => 'https://wazafna.com/jobs/riyadh', 'clicks' => 3, 'impr' => 400, 'pos' => 7.4, 'gain' => 37]]);
        $this->actingAs($admin)->get('/admin')->assertOk()
            ->assertSee('جوجل آخر 28 يوم')->assertSee('+20%')
            ->assertSee('كلمات قريبة من الصفحة الأولى')->assertSee('وظائف الرياض');
    }

    public function test_dashboard_counts_posts_published_today(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        \App\Models\Post::create(['title' => 'مقال النهارده', 'slug' => 'today-post', 'body' => '<p>x</p>', 'status' => 'published', 'published_at' => now()->subMinute()]);
        $this->actingAs($admin)->get('/admin')->assertOk()->assertSee('مقالات النهارده');
    }

    public function test_analytics_period_filter_uses_stored_today_numbers(): void
    {
        config(['services.google.ga4_property' => '1']);
        config(['services.google.key' => json_encode(['client_email' => 'x@y.iam.gserviceaccount.com', 'private_key' => 'k'])]);
        $t = fn ($u) => ['activeUsers' => $u, 'newUsers' => 0, 'sessions' => 0, 'screenPageViews' => 0, 'averageSessionDuration' => 0, 'engagementRate' => 0];
        \App\Services\Google\Reports::store('ga.totals', ['now' => $t(900), 'prev' => $t(800)]);
        \App\Services\Google\Reports::store('ga.periods', ['today' => ['now' => $t(37), 'prev' => $t(30)]]);
        cache()->put('google.realtime', ['failed' => true], 60);
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get('/admin/analytics?period=today')->assertOk()->assertSee('النهارده')->assertSee('37')->assertSee('عن إمبارح');
    }

    public function test_removed_team_member_email_can_be_used_again(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $ed = User::factory()->create(['role' => 'editor', 'email' => 'sara@example.com']);
        $this->actingAs($admin)->delete("/admin/users/{$ed->id}")->assertRedirect();
        $this->assertDatabaseMissing('users', ['email' => 'sara@example.com']);
        $this->actingAs($admin)->post('/admin/users', ['name' => 'سارة', 'email' => 'Sara@example.com', 'password' => 'long-password-1', 'role' => 'editor'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['email' => 'sara@example.com', 'role' => 'editor']);
    }

    public function test_adding_team_member_promotes_existing_site_account(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        User::factory()->create(['role' => 'seeker', 'email' => 'omar@example.com']);
        $this->actingAs($admin)->post('/admin/users', ['name' => 'عمر', 'email' => 'omar@example.com', 'password' => 'long-password-1', 'role' => 'editor'])->assertSessionHasNoErrors();
        $this->assertSame(1, User::where('email', 'omar@example.com')->count());
        $this->assertSame('editor', User::where('email', 'omar@example.com')->value('role'));
    }

    public function test_login_is_rate_limited(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        foreach (range(1, 5) as $i) {
            $this->post('/admin/login', ['email' => $admin->email, 'password' => 'wrong']);
        }
        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->assertStringContainsString('محاولات كتير', session('errors')->first('email'));
    }

    public function test_activity_log_records_visits_actions_and_cannot_be_deleted(): void
    {
        $editor = User::factory()->create(['role' => 'editor', 'name' => 'سارة', 'password' => 'secret-pass-123']);
        $this->post('/admin/login', ['email' => $editor->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->post('/admin/login', ['email' => $editor->email, 'password' => 'secret-pass-123'])->assertRedirect('/admin');

        $this->get('/admin')->assertOk();
        $this->post('/admin/posts', ['title' => 'مقال من سارة', 'slug' => 'sara-post', 'body' => '<p>نص</p>', 'status' => 'draft']);
        $post = Post::where('slug', 'sara-post')->first();
        $this->get('/admin/posts/'.$post->id.'/edit')->assertOk();
        $this->post('/admin/activity/ping')->assertNoContent();
        $this->postJson('/admin/seo/analyze', ['type' => 'post', 'title' => 'x'])->assertOk();

        $visit = \App\Models\AdminVisit::sole();
        $this->assertSame('سارة', $visit->user_name);
        $labels = \App\Models\AdminActivity::where('visit_id', $visit->id)->orderBy('id')->pluck('label')->all();
        $this->assertSame(['سجّل دخول', 'فتح الرئيسية', 'أضاف مقال', 'فتح مقال للتعديل'], $labels); // النبضة والتحليل اللايف مش حركات
        $this->assertSame('مقال من سارة #'.$post->id, \App\Models\AdminActivity::where('label', 'فتح مقال للتعديل')->value('subject'));
        $this->assertSame(1, \App\Models\AdminActivity::where('event', 'login_failed')->count());

        $this->post('/admin/logout');
        $visit->refresh();
        $this->assertSame('logout', $visit->end_reason);
        $this->assertSame(5, $visit->actions_count);

        // السجل مابيتمسحش ولا بيتعدل
        $row = \App\Models\AdminActivity::where('label', 'سجّل دخول')->first();
        $row->delete();
        $row->label = 'متغير';
        $row->save();
        $visit->delete();
        $this->assertSame(6, \App\Models\AdminActivity::count());
        $this->assertSame('سجّل دخول', \App\Models\AdminActivity::find($row->id)->label);
        $this->assertSame(1, \App\Models\AdminVisit::count());

        // المدير بس يشوف السجل، والمحرر لأ
        $this->actingAs($editor)->get('/admin/activity')->assertForbidden();
        $admin = $this->staff();
        $this->actingAs($admin)->get('/admin/activity')->assertOk()->assertSee('سارة')->assertSee('محاولة دخول فاشلة');
        $this->actingAs($admin)->get('/admin/activity/'.$visit->id)->assertOk()->assertSee('أضاف مقال')->assertSee('مقال من سارة');
    }

    public function test_owner_account_cannot_be_demoted_or_removed_by_other_admins(): void
    {
        config(['wazafna.owner_email' => 'owner@example.com']);
        $owner = User::factory()->create(['role' => 'admin', 'email' => 'owner@example.com']);
        $other = $this->staff();

        $this->actingAs($other)->put('/admin/users/'.$owner->id, ['role' => 'editor'])->assertForbidden();
        $this->actingAs($other)->delete('/admin/users/'.$owner->id)->assertForbidden();
        $this->assertSame('admin', $owner->fresh()->role);
        $this->actingAs($other)->get('/admin/users')->assertSee('صاحب الموقع');

        // حتى من الكود: الصلاحية والإيميل مابيتغيروش والحساب مابيتمسحش
        $owner->update(['role' => 'seeker', 'email' => 'x@example.com']);
        $owner->delete();
        $fresh = User::find($owner->id);
        $this->assertSame('admin', $fresh->role);
        $this->assertSame('owner@example.com', $fresh->email);

        // المالك يقدر يشيل أي مدير تاني، وأي حد جديد مش بيبقى مدير لوحده
        $this->actingAs($owner)->delete('/admin/users/'.$other->id)->assertRedirect();
        $this->assertNull($other->fresh());
        $this->assertSame('seeker', User::factory()->create(['role' => 'seeker'])->role);
    }

    public function test_editor_cannot_reach_admin_only_sections(): void
    {
        $editor = $this->staff('editor');
        $this->actingAs($editor)->get('/admin/jobs')->assertOk();
        $this->actingAs($editor)->get('/admin/redirects')->assertForbidden();
        $this->actingAs($editor)->get('/admin/plans')->assertForbidden();
    }

    public function test_create_job_makes_short_slug_and_fills_country_from_city(): void
    {
        $riyadh = $this->riyadh();
        $cat = Category::firstOrCreate(['slug' => 'education'], ['name' => 'التعليم']);

        $this->actingAs($this->staff('editor'))->post('/admin/jobs', [
            'title' => 'مطلوب معلمة عربي في الرياض', 'description' => '<p>تفاصيل</p>',
            'tasks' => "شرح المنهج\n\nتصحيح الواجبات", 'requirements' => 'خبرة سنتين',
            'location_id' => $riyadh->id, 'category_id' => $cat->id,
            'employment_type' => 'FULL_TIME', 'salary_period' => 'MONTH', 'salary_min' => 5000,
            'apply_whatsapp' => '+966 ٥٠٠ 000 000', 'status' => 'published',
        ])->assertRedirect();

        $job = JobListing::latest('id')->first();
        $this->assertSame(['شرح المنهج', 'تصحيح الواجبات'], $job->tasks);
        $this->assertSame($riyadh->country_id, $job->country_id);
        $this->assertSame('966500000000', $job->apply_whatsapp);
        $this->assertMatchesRegularExpression('/^[a-z0-9-]+$/', $job->slug);
        $this->assertNotNull($job->published_at);
        $this->get($job->url())->assertOk()->assertSee('شرح المنهج');
        $this->assertStringStartsWith(url('/jobs/riyadh/'), $job->url());
    }

    public function test_job_form_pages_render(): void
    {
        $this->riyadh();
        $admin = $this->staff();
        $this->actingAs($admin)->get('/admin/jobs/create')->assertOk()->assertSee('data-seo-panel', false)->assertSee('contenteditable', false);
        $job = JobListing::create(['title' => 'محاسب', 'slug' => 'accountant', 'published_at' => now(), 'tasks' => ['مهمة']]);
        $this->actingAs($admin)->get("/admin/jobs/{$job->id}/edit")->assertOk()->assertSee('مهمة');
        $this->actingAs($admin)->get('/admin/jobs?seo=nokw')->assertOk()->assertSee('محاسب');
    }

    public function test_deleted_job_redirects_to_its_city(): void
    {
        $riyadh = $this->riyadh();
        $job = JobListing::create(['title' => 'محاسب', 'slug' => 'accountant', 'location_id' => $riyadh->id, 'country_id' => $riyadh->country_id, 'published_at' => now()->subHour()]);
        $url = $job->url();

        $this->actingAs($this->staff())->delete("/admin/jobs/{$job->id}")->assertRedirect('/admin/jobs');
        $this->get($url)->assertRedirect(url('/jobs/riyadh'))->assertStatus(301);
    }

    public function test_changing_post_slug_adds_301_without_chains_or_loops(): void
    {
        $admin = $this->staff();
        $post = Post::create(['title' => 'كيف تكتب سيرة ذاتية', 'slug' => 'cv-guide', 'body' => '<p>x</p>', 'status' => 'published', 'published_at' => now()->subDay()]);
        $data = ['title' => $post->title, 'body' => '<p>x</p>', 'status' => 'published'];

        $this->actingAs($admin)->put("/admin/posts/{$post->id}", $data + ['slug' => 'cv-writing']);
        $this->get('/blog/cv-guide')->assertStatus(301)->assertRedirect(url('/blog/cv-writing'));

        // تغيير تاني: الرابط الأول يروح للأخير على طول
        $this->actingAs($admin)->put("/admin/posts/{$post->id}", $data + ['slug' => 'cv-tips']);
        $this->get('/blog/cv-guide')->assertRedirect(url('/blog/cv-tips'));
        $this->get('/blog/cv-writing')->assertRedirect(url('/blog/cv-tips'));

        // رجوع للرابط الأصلي: مايبقاش فيه تحويل من الرابط الحالي لنفسه
        $this->actingAs($admin)->put("/admin/posts/{$post->id}", $data + ['slug' => 'cv-guide']);
        $this->get('/blog/cv-guide')->assertOk();
        $this->get('/blog/cv-tips')->assertRedirect(url('/blog/cv-guide'));
        $this->assertFalse(Redirect::where('from_path', 'blog/cv-guide')->exists());
    }

    public function test_page_slug_cannot_take_reserved_sections(): void
    {
        $this->actingAs($this->staff())->post('/admin/pages', ['title' => 'x', 'slug' => 'jobs', 'status' => 'published'])
            ->assertSessionHasErrors('slug');
        $this->actingAs($this->staff())->post('/admin/pages', ['title' => 'من نحن', 'slug' => 'about', 'body' => '<p>وظفنا</p>', 'status' => 'published']);
        $this->get('/about')->assertOk()->assertSee('وظفنا');
    }

    public function test_company_and_term_slug_changes_redirect(): void
    {
        $admin = $this->staff();
        $company = Company::create(['name' => 'المراعي', 'slug' => 'almarai']);
        $this->actingAs($admin)->put("/admin/companies/{$company->id}", ['name' => 'المراعي', 'slug' => 'almarai-co']);
        $this->get('/companies/almarai')->assertRedirect(url('/companies/almarai-co'));

        $riyadh = $this->riyadh();
        $this->actingAs($admin)->put("/admin/terms/locations/{$riyadh->id}", ['name' => 'الرياض', 'slug' => 'riyadh-city', 'country_id' => $riyadh->country_id]);
        $this->assertSame('/jobs/riyadh-city', Redirect::where('from_path', 'jobs/riyadh')->value('to_path'));
    }

    public function test_seo_analyze_endpoint_scores_and_suggests_links(): void
    {
        $riyadh = $this->riyadh();
        JobListing::create(['title' => 'مطلوب محاسب في الرياض', 'slug' => 'accountant-riyadh', 'location_id' => $riyadh->id, 'published_at' => now()->subHour()]);

        $weak = $this->actingAs($this->staff('editor'))->postJson('/admin/seo/analyze', ['type' => 'post', 'title' => 'محاسب'])
            ->assertOk()->assertJsonStructure(['score', 'checks' => [['key', 'status', 'message', 'weight']], 'preview', 'stats', 'links'])->json();

        $body = '<p>وظائف محاسب في الرياض متاحة اليوم براتب من 6000 لـ 9000 ريال في 2026.</p>'.str_repeat('<h2>وظائف محاسب في الرياض</h2><p>'.str_repeat('كلمة ', 140).'وظائف محاسب في الرياض.</p>', 6)
            .'<p><a href="/jobs/riyadh">وظائف الرياض</a> <a href="/field/finance">المالية</a> <a href="/blog/x">مقال</a> <a href="https://hrsd.gov.sa">الوزارة</a></p>';
        $strong = $this->actingAs($this->staff('editor'))->postJson('/admin/seo/analyze', [
            'type' => 'post', 'title' => 'وظائف محاسب في الرياض: الرواتب والشروط وطريقة التقديم',
            'seo_description' => 'كل وظائف محاسب في الرياض المتاحة اليوم: الرواتب المتوقعة، الشروط المطلوبة، وأفضل الشركات اللي بتوظف محاسبين، وطريقة التقديم خطوة بخطوة.',
            'slug' => 'accountant-jobs-riyadh', 'focus_keyword' => 'وظائف محاسب في الرياض', 'content' => $body, 'cover' => '/x.jpg',
            'excerpt' => 'وظائف محاسب في الرياض متاحة اليوم براتب من 6000 لـ 9000 ريال، والتقديم أونلاين من صفحة كل وظيفة.',
        ])->assertOk()->json();

        $this->assertLessThan(40, $weak['score']);
        $this->assertGreaterThanOrEqual(90, $strong['score']);
        $this->assertContains(route('jobs.place', 'riyadh'), array_column($strong['links'], 'url'));
        $this->assertTrue(collect($strong['links'])->firstWhere('url', route('jobs.place', 'riyadh'))['linked']);
    }

    public function test_seo_endpoint_needs_staff(): void
    {
        $this->postJson('/admin/seo/analyze', ['type' => 'post'])->assertUnauthorized();
    }

    public function test_admin_edits_plan_price_and_ad_slot(): void
    {
        $admin = $this->staff();
        $plan = Plan::where('slug', 'basic')->first();
        $this->actingAs($admin)->get('/admin/plans')->assertOk()->assertSee($plan->name);
        $this->actingAs($admin)->put("/admin/plans/{$plan->id}", [
            'name' => 'أساسية', 'price' => 249, 'price_egp' => 599, 'currency' => 'SAR', 'period' => 'month', 'job_limit' => 20,
            'job_duration_days' => 45, 'featured_limit' => 2, 'features' => "ميزة 1\nميزة 2", 'sort' => 1, 'active' => 1,
        ])->assertRedirect('/admin/plans');
        $this->assertSame(249, $plan->fresh()->price);
        $this->assertSame(['ميزة 1', 'ميزة 2'], $plan->fresh()->features);

        $slot = AdSlot::where('key', 'job_sidebar')->first();
        $this->actingAs($admin)->get("/admin/ads/{$slot->id}/edit")->assertOk();
        $this->actingAs($admin)->put("/admin/ads/{$slot->id}", ['name' => 'جنب الوظيفة', 'provider' => 'direct', 'image' => '/ad.png', 'url' => 'https://example.com', 'min_height' => 250, 'active' => 1])
            ->assertRedirect('/admin/ads');
        $this->assertNotNull(AdSlot::live('job_sidebar'));
    }

    public function test_every_admin_list_page_renders(): void
    {
        $this->actingAs($this->staff());
        foreach (['/admin/posts', '/admin/posts/create', '/admin/pages', '/admin/pages/create', '/admin/companies', '/admin/companies/create',
            '/admin/terms/locations', '/admin/terms/categories', '/admin/terms/post-categories', '/admin/redirects', '/admin/ads', '/admin/users'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_admin_cannot_demote_themselves(): void
    {
        $admin = $this->staff();
        $this->actingAs($admin)->put("/admin/users/{$admin->id}", ['role' => 'seeker'])->assertStatus(422);
    }

    public function test_admin_studio_duplicate_warning_and_mail_budget(): void
    {
        $admin = $this->staff();
        $sa = Country::where('code', 'SA')->first();
        $j1 = JobListing::create(['title' => 'محاسب مالي بالرياض', 'slug' => 'acc-1', 'country_id' => $sa->id, 'published_at' => now()]);
        $j2 = JobListing::create(['title' => 'محاسب مالي بالرياض', 'slug' => 'acc-2', 'country_id' => $sa->id, 'published_at' => now()]);

        $this->actingAs($admin)->get("/admin/jobs/{$j2->id}/edit")->assertOk()->assertSee('تنبيه تكرار')->assertSee("#{$j1->id}");
        $this->actingAs($admin)->get('/admin/social/studio')->assertOk()->assertSee('st-cpboth', false);
        \App\Support\MailBudget::spend(7);
        $this->actingAs($admin)->get('/admin/newsletters')->assertOk()->assertSee('حصة الإرسال الساعة دي:')->assertSee('7 /');
    }
}
