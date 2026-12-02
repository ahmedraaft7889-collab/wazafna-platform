<?php

namespace Tests\Feature;

use App\Models\AdSlot;
use App\Models\Category;
use App\Models\Company;
use App\Models\Country;
use App\Models\JobListing;
use App\Models\Location;
use App\Models\Page;
use App\Models\Post;
use App\Models\Redirect;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicSiteTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function makeJob(array $attrs = []): JobListing
    {
        $sa = Country::where('code', 'SA')->first();
        $riyadh = Location::firstOrCreate(['slug' => 'riyadh'], ['name' => 'الرياض', 'country_id' => $sa->id]);
        $edu = Category::firstOrCreate(['slug' => 'education'], ['name' => 'التعليم']);
        $company = Company::firstOrCreate(['slug' => 'riyadh-schools'], ['name' => 'مدارس الرياض العالمية', 'verified' => true]);

        return JobListing::create($attrs + [
            'title' => 'وظيفة معلمة عربي في الرياض',
            'slug' => 'arabic-teacher-riyadh',
            'description' => '<p>مدرسة عالمية تطلب معلمة عربي.</p>',
            'company_id' => $company->id, 'category_id' => $edu->id,
            'location_id' => $riyadh->id, 'country_id' => $sa->id,
            'salary_min' => 5000, 'salary_max' => 7000, 'salary_currency' => 'SAR',
            'apply_url' => 'https://wa.me/966500000000',
            'requirements' => ['إقامة سارية'],
            'published_at' => now()->subDay(),
        ]);
    }

    public function test_home_page_loads_with_latest_jobs(): void
    {
        $this->makeJob();
        $this->get('/')->assertOk()->assertSee('وظيفة معلمة عربي في الرياض')->assertSee('lang="ar" dir="rtl"', false);
    }

    public function test_home_schema_ties_brand_names_to_the_site(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);
        $graph = collect(json_decode($m[1], true)['@graph']);
        $org = $graph->firstWhere('@type', 'Organization');
        $site = $graph->firstWhere('@type', 'WebSite');
        $this->assertContains('موقع وظفنا', $org['alternateName']);
        $this->assertNotContains('وظفنا دوت كوم', $org['alternateName']);   // ده موقع تاني مش بتاعنا
        $this->assertContains('Wazafna.com', $site['alternateName']);
        $this->assertSame('ImageObject', $org['logo']['@type']);
        $this->assertNotEmpty($org['sameAs']);
    }

    public function test_search_by_country_and_city_stays_on_jobs_page(): void
    {
        $this->makeJob();
        $this->get('/jobs?country=saudi-arabia')->assertOk()->assertSee('وظائف السعودية')->assertSee('وظيفة معلمة عربي في الرياض')
            ->assertSee('<link rel="canonical" href="'.route('jobs.place', 'saudi-arabia').'"', false);
        $this->get('/jobs?country=saudi-arabia&city=riyadh&q=معلمة')->assertOk()->assertSee('وظيفة معلمة عربي في الرياض');
        $this->get('/jobs?q=معلمة&country=egypt')->assertOk()->assertDontSee('وظيفة معلمة عربي في الرياض');
        $this->get('/')->assertOk()->assertSee('اختار الدولة اللي تهمك')->assertSee('name="country"', false)->assertSee('name="city"', false)
            ->assertSee('data-c="saudi-arabia"', false);
    }

    public function test_job_page_has_short_url_and_full_job_posting_schema(): void
    {
        $job = $this->makeJob();
        $this->assertSame(url("/jobs/riyadh/arabic-teacher-riyadh-{$job->id}"), $job->url());

        $html = $this->get("/jobs/riyadh/arabic-teacher-riyadh-{$job->id}")->assertOk()->getContent();
        preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);
        $graph = collect(json_decode($m[1], true)['@graph'])->keyBy('@type');

        $posting = $graph['JobPosting'];
        $this->assertArrayNotHasKey('validThrough', $posting); // مفيش تاريخ إغلاق حقيقي
        $this->assertSame(5000, $posting['baseSalary']['value']['minValue']);
        $this->assertSame('SAR', $posting['baseSalary']['currency']);
        $this->assertSame('مدارس الرياض العالمية', $posting['hiringOrganization']['name']);
        $this->assertSame('SA', $posting['jobLocation']['address']['addressCountry']);
        $this->assertArrayHasKey('BreadcrumbList', $graph->all());
    }

    public function test_wrong_slug_redirects_301_to_canonical_job_url(): void
    {
        $job = $this->makeJob();
        $this->get("/jobs/jeddah/old-name-{$job->id}")->assertStatus(301)->assertRedirect($job->url());
    }

    public function test_expired_job_has_no_schema_and_is_noindex(): void
    {
        $job = $this->makeJob(['expires_at' => now()->subDay()]);
        $this->get($job->url())->assertOk()
            ->assertSee('noindex, follow', false)
            ->assertDontSee('"JobPosting"', false)
            ->assertSee('الوظيفة دي انتهت');
    }

    public function test_city_and_city_field_listing_pages(): void
    {
        $this->makeJob();
        $this->get('/jobs/riyadh')->assertOk()->assertSee('وظائف الرياض');
        $this->get('/jobs/riyadh/education')->assertOk()->assertSee('وظائف التعليم في الرياض');
        $this->get('/jobs/saudi-arabia')->assertOk()->assertSee('وظائف السعودية');
        $this->get('/field/education')->assertOk();
        $this->get('/jobs/nowhere')->assertNotFound();
    }

    public function test_empty_listing_is_noindex(): void
    {
        $this->get('/jobs/uae')->assertOk()->assertSee('noindex, follow', false);
    }

    public function test_company_and_blog_pages(): void
    {
        $this->makeJob();
        $this->get('/companies/riyadh-schools')->assertOk()->assertSee('وظائف مدارس الرياض العالمية');

        Post::create(['title' => 'إزاي تكتب سيرة ذاتية', 'slug' => 'cv-tips', 'body' => '<p>نصايح</p>', 'published_at' => now()->subHour()]);
        $this->get('/blog/cv-tips')->assertOk()->assertSee('"Article"', false);
        Post::create(['title' => 'أسئلة المقابلة', 'slug' => 'interview', 'body' => '<p>x</p>', 'published_at' => now()->subHour()]);
        $this->get('/blog?q=سيرة')->assertOk()->assertSee('إزاي تكتب سيرة ذاتية')->assertDontSee('أسئلة المقابلة');
        $this->get('/')->assertSee('وظيفة جديدة');
    }

    public function test_old_wordpress_urls_redirect_301_and_pages_resolve(): void
    {
        $job = $this->makeJob();
        Redirect::add('https://wazafna.com/job/%d9%88%d8%b8%d9%8a%d9%81%d8%a9/', parse_url($job->url(), PHP_URL_PATH));
        $this->get('/job/'.rawurlencode('وظيفة').'/')->assertStatus(301)->assertRedirect($job->url());
        $this->assertSame(1, Redirect::first()->hits);

        Page::create(['title' => 'من نحن', 'slug' => 'about', 'body' => '<p>وظفنا</p>']);
        $this->get('/about')->assertOk()->assertSee('من نحن');
        $this->get('/does-not-exist')->assertNotFound();
    }

    public function test_designed_wordpress_pages_render_on_our_site_with_our_form(): void
    {
        Page::create(['title' => 'تواصل معنا', 'slug' => 'contact', 'status' => 'published', 'body' => '<div class="wz-static"><a href="https://wazafna.com/about/">من نحن</a><img src="https://wazafna.com/wp-content/uploads/x.jpg"><main class="card"><div class="wpcf7 no-js" id="f1"><form action="/wp-json/x" method="post"><input name="_wpcf7"></form></div></main></div>']);
        $this->get('/contact')->assertOk()
            ->assertSee('href="/about"', false)->assertSee('https://wazafna.com/wp-content/uploads/x.jpg', false)
            ->assertDontSee('_wpcf7', false)->assertSee('إرسال الرسالة')->assertSee('static.css', false);

        \Illuminate\Support\Facades\Mail::fake();
        $this->post('/contact', ['topic' => 'صاحب عمل', 'name' => 'منى', 'email' => 'm@test.test', 'message' => 'عايزة أنشر وظايف كتير'])
            ->assertSessionHas('contact_ok');
        $this->get('/login-register')->assertRedirect('/login')->assertStatus(301);
        $this->get('/jobs-teachers-saudi-arabia')->assertRedirect('/jobs/saudi-arabia/education');
    }

    public function test_robots_and_llms_are_open_to_ai_crawlers(): void
    {
        $this->makeJob(["company_id" => null]); // من غير شركة: السطر كان بيبدأ بـ "، " والـ trim كان بيكسر الحرف اللي بعده
        $robots = $this->get('/robots.txt')->assertOk()->getContent();
        $this->assertStringContainsString("User-agent: GPTBot\nAllow: /", $robots);
        $this->assertStringContainsString("User-agent: ClaudeBot\nAllow: /", $robots);
        $this->assertStringNotContainsString("Disallow: /\n", $robots);

        $llms = $this->get('/llms.txt')->assertOk()->assertSee('وظيفة معلمة عربي في الرياض')->getContent();
        $this->assertTrue(mb_check_encoding($llms, 'UTF-8'), 'llms.txt فيه حروف مكسورة'); // MySQL بيرفض يخزنه في الكاش
    }

    public function test_wordpress_leftovers_redirect_or_work(): void
    {
        $this->get('/sitemap_index.xml')->assertRedirect('/sitemap.xml')->assertStatus(301);
        $this->get('/job_listing-sitemap.xml')->assertRedirect('/sitemap.xml');
        $this->get('/post-sitemap2.xml')->assertRedirect('/sitemap.xml');
        $this->get('/my-account/')->assertRedirect('/account');
        $this->get('/?s=محاسب')->assertStatus(301)->assertRedirect(route('jobs.index', ['q' => 'محاسب']));

        $this->get('/ads.txt')->assertNotFound();
        config(['wazafna.adsense_client' => 'ca-pub-123456']);
        $this->get('/ads.txt')->assertOk()->assertSee('google.com, pub-123456, DIRECT, f08c47fec0942fa0', false);

        \App\Models\Post::create(['title' => 'كيف تكتب سيرة ذاتية & تتقبل', 'slug' => 'cv-tips', 'body' => '<p>نص</p>', 'status' => 'published', 'published_at' => now()]);
        $rss = $this->get('/feed')->assertOk()->assertHeader('Content-Type', 'application/rss+xml; charset=UTF-8')->getContent();
        $this->assertNotFalse(simplexml_load_string($rss));
        $this->assertStringContainsString('/blog/cv-tips', $rss);
    }

    public function test_search_console_404s_from_wordpress_redirect(): void
    {
        \App\Models\Redirect::add('job-location/kuwait-city', '/jobs/kuwait-city');
        \App\Models\Redirect::add('job-location/abu-dhabi', '/jobs/abu-dhabi');

        $this->get('/job-location/kuwait/kuwait-city/')->assertStatus(301)->assertRedirect('/jobs/kuwait-city');
        $this->get('/job-location/abu-dhabi/feed/')->assertStatus(301)->assertRedirect('/jobs/abu-dhabi');
        $this->get('/'.rawurlencode('منصة-وظائف-أبوظبي').'/')->assertStatus(301)->assertRedirect('/jobs/abu-dhabi');

        $this->get('/job-location/uae/nowhere/')->assertNotFound();
        $this->get('/nothing-here/feed/')->assertNotFound();
    }

    public function test_audit_round_fixes(): void
    {
        // validThrough بس لو فيه تاريخ إغلاق حقيقي
        $job = $this->makeJob(['description' => '<h1>عنوان مكرر</h1><p>نطلب محاسب قانوني.</p><img src="/a.webp">']);
        $html = $this->get($job->url())->assertOk()->getContent();
        $this->assertStringNotContainsString('validThrough', $html);
        $this->assertSame(1, substr_count($html, '<h1'), 'H1 مكرر في الوظيفة');
        $this->assertStringContainsString('<img alt="وظيفة معلمة عربي في الرياض" src="/a.webp">', $html);
        $job->update(['expires_at' => now()->addDays(10)]);
        $this->assertStringContainsString('validThrough', $this->get($job->url())->getContent());

        // البحث بيلاقي الكلمة في الوصف والتخصص مش العنوان بس
        $this->get('/jobs?q='.urlencode('محاسب'))->assertSee('وظيفة معلمة عربي في الرياض');
        $this->get('/jobs?q='.urlencode('التعليم'))->assertSee('وظيفة معلمة عربي في الرياض');

        // وظيفة عدّى عليها 30 يوم من غير تاريخ = مش في القوايم ولا السايت ماب
        $old = $this->makeJob(['title' => 'وظيفة قديمة جدا', 'slug' => 'old-job', 'published_at' => now()->subDays(40), 'urgent' => true]);
        $this->get('/jobs')->assertDontSee('وظيفة قديمة جدا');
        $this->get('/sitemap-jobs.xml')->assertDontSee($old->url());
        $this->assertFalse($old->isUrgent());

        // روابط الووردبريس: ?p= والوسوم وتسجيل الشركات
        $job->update(['wp_id' => 10273]);
        $this->get('/?p=10273')->assertStatus(301)->assertRedirect($job->url());
        $this->get('/tag/jobs-in-dubai/')->assertStatus(301)->assertRedirect('/blog');
        $this->get('/register-company/')->assertStatus(301)->assertRedirect('/register?type=company');

        // صفحة الشركة تتفهرس لو عندها وظايف مفتوحة أو نبذة 300 كلمة. غير كده noindex وبره السايت ماب
        $long = Company::create(['slug' => 'air-arabia', 'name' => 'العربية للطيران', 'about' => "<h2>نبذة عن العربية للطيران</h2>\n<p>".str_repeat('شركة طيران اقتصادي ', 100).'</p>']);
        $thin = Company::create(['slug' => 'thin-co', 'name' => 'شركة رفيعة', 'about' => '<p>نبذة قصيرة.</p>']);
        $hiring = Company::where('slug', 'riyadh-schools')->first(); // عندها وظيفة مفتوحة
        $this->get('/sitemap-companies.xml')->assertSee($long->url())->assertSee($hiring->url())->assertDontSee($thin->url());
        $this->get($thin->url())->assertSee('noindex', false);
        $this->get($long->url())->assertDontSee('noindex', false);
        $this->get($hiring->url())->assertDontSee('noindex', false);
        $this->assertSame(1, substr_count($this->get($long->url())->getContent(), 'عن العربية للطيران</h2>'), 'عنوان النبذة مكرر');

        // اللوجوهات ليها alt، وعنوان الوظيفة الطويل بيتقصر في <title>
        $hiring->update(['logo' => '/uploads/logo.webp']);
        $this->get('/jobs')->assertSee('alt="شعار مدارس الرياض العالمية"', false);
        $longJob = $this->makeJob(['title' => 'وظيفة مدير علاقات العملاء في الكويت 2026: تقديم رسمي مميز لدى بنك الكويت الوطني NBK', 'slug' => 'rm-kuwait']);
        $this->get($longJob->url())->assertSee('<title>وظيفة مدير علاقات العملاء في الكويت 2026 | وظفنا</title>', false);

        // تاريخ الانتهاء المتولّد (النشر + 30 يوم) مش موعد حقيقي
        $this->assertTrue(\App\Console\Commands\ImportWordpress::isAutoExpiry(now()->subDays(5), now()->addDays(25)));
        $this->assertFalse(\App\Console\Commands\ImportWordpress::isAutoExpiry(now()->subDays(5), now()->addDays(3)));

        // وصف الشركة: عدد الوظايف + أول النبذة، ومن غير "نبذة عن" مكررة في الـ schema
        $html = $this->get($long->url())->getContent();
        preg_match('#<meta name="description" content="([^"]+)"#u', $html, $m);
        $this->assertGreaterThanOrEqual(120, mb_strlen(html_entity_decode($m[1])));
        $this->assertStringNotContainsString('"description":"نبذة عن', $html);

        // وصف صفحة المدينة 120 حرف أو أكتر، وعنوان المقال الطويل بيتقصر
        preg_match('#<meta name="description" content="([^"]+)"#u', $this->get('/jobs/riyadh')->getContent(), $m);
        $this->assertGreaterThanOrEqual(120, mb_strlen(html_entity_decode($m[1])));
        $post = \App\Models\Post::create(['title' => 'مكافأة نهاية الخدمة في قطر: الشروط والحساب بالمواد والأمثلة العملية لكل حالة', 'slug' => 'eos-qatar', 'body' => '<p>x</p>', 'status' => 'published', 'published_at' => now()->subHour()]);
        $this->get($post->url())->assertSee('<title>مكافأة نهاية الخدمة في قطر | وظفنا</title>', false);

        // عداد الشركات في الرئيسية = الشركات اللي بتتفهرس
        $this->assertSame(\App\Models\Company::get()->filter(fn ($c) => $c->isIndexable())->count(), $this->get('/')->viewData('companyCount'));
    }

    public function test_sitemaps(): void
    {
        $job = $this->makeJob();
        $this->get('/sitemap.xml')->assertOk()->assertSee('sitemap-jobs.xml');
        $this->get('/sitemap-jobs.xml')->assertOk()->assertSee($job->url());
        $this->get('/sitemap-places.xml')->assertOk()->assertSee(url('/jobs/riyadh'));
    }

    public function test_reel_endpoint_keeps_old_shape_for_wazafna_reels(): void
    {
        $this->makeJob(['wp_id' => 10405]);
        $json = $this->getJson('/wp-json/wazafna/v1/reel-jobs?days=4')->assertOk()->json();

        $this->assertSame('10405', $json[0]['id']);
        foreach (['full_title', 'company', 'logo', 'city', 'country', 'types', 'cats', 'salary', 'reqs', 'tasks', 'perks', 'deadline', 'link', 'date'] as $key) {
            $this->assertArrayHasKey($key, $json[0]);
        }
        $this->assertSame('الرياض', $json[0]['city']);
        $this->assertSame(['دوام كامل'], $json[0]['types']);
        $this->assertSame(['إقامة سارية'], $json[0]['reqs']);
    }

    public function test_ad_slot_shows_only_when_active_and_reserves_space(): void
    {
        config(['cache.default' => 'file']); // زي السيرفر الحقيقي: الكاش بيتخزن ويتفك من ملف
        \Illuminate\Support\Facades\Cache::flush();
        $job = $this->makeJob();
        $this->get($job->url())->assertDontSee('data-slot="job_after_facts"', false);

        AdSlot::where('key', 'job_after_facts')->update(['active' => true, 'provider' => 'direct', 'code' => '<b>إعلان</b>']);
        \Illuminate\Support\Facades\Cache::forget('ad_slots');
        $this->get($job->url())->assertSee('data-slot="job_after_facts"', false)->assertSee('min-height:280px', false);
    }

    public function test_adsense_account_meta_is_in_head_when_configured(): void
    {
        $this->get('/')->assertDontSee('google-adsense-account', false);
        config(['wazafna.adsense_client' => 'ca-pub-4802229915398944']);
        $this->get('/')->assertSee('<meta name="google-adsense-account" content="ca-pub-4802229915398944">', false);
    }

    public function test_arabic_search_matches_spelling_variants_and_synonyms(): void
    {
        $this->makeJob(['title' => 'مطور برمجيات Laravel', 'slug' => 'laravel-dev']);
        $this->makeJob(['title' => 'وظيفة معلمة لغة عربية', 'slug' => 'arabic-teacher-2']);

        // بحث بتاء مربوطة أو هاء
        $this->get('/jobs?q=معلمه')->assertOk()->assertSee('وظيفة معلمة لغة عربية');
        // بحث بمرادف (مبرمج -> مطور)
        $this->get('/jobs?q=مبرمج')->assertOk()->assertSee('مطور برمجيات Laravel');
    }

    public function test_expiring_soon_badge_shows_on_job_card(): void
    {
        $this->makeJob(['title' => 'وظيفة قربت تنتهي', 'slug' => 'expiring-job', 'expires_at' => now()->addDays(2)]);
        $this->get('/jobs')->assertOk()->assertSee('قربت تنتهي');
    }

    public function test_seo_and_geo_enhancements(): void
    {
        $job = $this->makeJob();

        // ItemList schema & CTR title on place page
        $html = $this->get('/jobs/riyadh')->assertOk()->assertSee('1 وظيفة متاحة')->getContent();
        preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);
        $graph = collect(json_decode($m[1], true)['@graph'])->keyBy('@type');
        $this->assertArrayHasKey('ItemList', $graph->all());
        $this->assertSame(1, $graph['ItemList']['numberOfItems']);
        $this->assertSame($job->url(), $graph['ItemList']['itemListElement'][0]['url']);

        // JobPosting occupationalCategory & directApply
        $jobHtml = $this->get($job->url())->assertOk()->getContent();
        preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $jobHtml, $jm);
        $posting = collect(json_decode($jm[1], true)['@graph'])->firstWhere('@type', 'JobPosting');
        $this->assertSame('التعليم', $posting['occupationalCategory']);
        $this->assertTrue($posting['directApply']);

        // /jobs-stats.md & alternate link
        $this->get('/jobs-stats')->assertOk()->assertSee(route('stats.md'), false);
        $this->get('/jobs-stats.md')->assertOk()->assertHeader('Content-Type', 'text/markdown; charset=UTF-8');

        // ETag & Cache-Control on llms.txt & llms-full.txt
        $this->get('/llms.txt')->assertOk()->assertHeader('ETag');
        $this->get('/llms-full.txt')->assertOk()->assertHeader('ETag');
    }

    public function test_free_seeker_tools_render_with_schemas_and_sitemap(): void
    {
        $this->get('/cv-builder')->assertOk()
            ->assertSee('منشئ السيرة الذاتية مجانًا')
            ->assertSee('WebApplication', false)
            ->assertSee('FAQPage', false);

        $this->get('/end-of-service')->assertOk()
            ->assertSee('حاسبة مكافأة نهاية الخدمة')
            ->assertSee('WebApplication', false)
            ->assertSee('FAQPage', false);

        $this->get('/sitemap-pages.xml')->assertOk()
            ->assertSee('/cv-builder')
            ->assertSee('/end-of-service');
    }
}
