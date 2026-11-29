<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\JobListing;
use App\Models\Post;
use App\Models\Redirect;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ImportWordpressTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_imports_wordpress_content_and_builds_301_redirects(): void
    {
        $wp = 'https://wazafna.com';
        $jobLink = $wp.'/job/%d9%88%d8%b8%d9%8a%d9%81%d8%a9-%d9%85%d8%b9%d9%84%d9%85%d8%a9/';
        $page = fn (array $items) => Http::response($items, 200, ['X-WP-TotalPages' => 1, 'X-WP-Total' => count($items)]);

        Http::fake([
            '*/wp-json/wp/v2/job_listing_location*' => $page([
                ['id' => 139, 'name' => 'السعودية', 'slug' => 'saudi-arabia', 'parent' => 0, 'link' => $wp.'/job-location/saudi-arabia/'],
                ['id' => 140, 'name' => 'الرياض', 'slug' => 'riyadh', 'parent' => 139, 'link' => $wp.'/job-location/riyadh/'],
            ]),
            '*/wp-json/wp/v2/job_listing_category*' => $page([
                ['id' => 186, 'name' => 'التعليم', 'slug' => 'education', 'description' => '', 'link' => $wp.'/job-category/education/'],
            ]),
            '*/wp-json/wp/v2/categories*' => $page([['id' => 1, 'name' => 'نصايح', 'slug' => '%d9%86%d8%b5%d8%a7%d9%8a%d8%ad', 'link' => $wp.'/category/tips/']]),
            '*/wp-json/wp/v2/employer*' => $page([[
                'id' => 50, 'slug' => 'riyadh-international-schools', 'link' => $wp.'/employer/riyadh-international-schools/',
                'title' => ['rendered' => 'مدارس عالمية بالرياض'], 'content' => ['rendered' => '<p>مدارس</p>'],
            ]]),
            '*/wp-json/wazafna/v1/reel-jobs*' => Http::response([[
                'id' => '10405', 'company' => 'مدارس عالمية بالرياض', 'city' => 'الرياض', 'country' => 'السعودية',
                'reqs' => ['إقامة سارية'], 'tasks' => [], 'perks' => [], 'types' => ['دوام كامل'], 'salary' => '',
            ]]),
            '*/wp-json/wp/v2/job_listing*' => $page([[
                'id' => 10405, 'date_gmt' => '2026-11-29T11:57:24', 'link' => $jobLink,
                'title' => ['rendered' => 'وظيفة معلمة عربي ودين في الرياض للكيجي'],
                'content' => ['rendered' => '<p>تفاصيل</p><img src="https://wazafna.com/wp-content/uploads/2026/11/a.png"><a href="https://wazafna.com/employer/riyadh-international-schools/">الجهة</a>'],
                'job_listing_category' => [186], 'job_listing_location' => [140, 139],
                'metas' => ['_job_type' => ['67' => 'دوام كامل'], '_job_salary' => '5,000 - 7,000', '_job_apply_url' => 'https://wa.me/message/X',
                    '_job_apply_email' => '', '_job_expiry_date' => '', '_job_experience' => '', '_job_featured' => '', '_job_urgent' => 'on'],
            ]]),
            '*/wp-json/wp/v2/posts*' => $page([[
                'id' => 9, 'slug' => '%d8%b3%d9%8a%d8%b1%d8%a9-%d8%b0%d8%a7%d8%aa%d9%8a%d8%a9', 'link' => $wp.'/%d8%b3%d9%8a%d8%b1%d8%a9-%d8%b0%d8%a7%d8%aa%d9%8a%d8%a9/',
                'date_gmt' => '2026-11-01T10:00:00', 'title' => ['rendered' => 'إزاي تكتب سيرة ذاتية للسعودية'],
                'excerpt' => ['rendered' => '<p>نصايح</p>'], 'categories' => [1],
                'content' => ['rendered' => '<p>شوف <a href="'.$jobLink.'">الوظيفة</a></p>'],
            ]]),
            '*/wp-json/wp/v2/pages*' => $page([
                ['id' => 3, 'slug' => 'about-us', 'link' => $wp.'/about-us/', 'title' => ['rendered' => 'من نحن'], 'content' => ['rendered' => '<p>وظفنا موقع وظائف عربي بيجمع الوظائف الحقيقية في الخليج ومصر من شركات موثقة.</p>']],
                ['id' => 4, 'slug' => 'dashboard', 'link' => $wp.'/dashboard/', 'title' => ['rendered' => 'لوحة'], 'content' => ['rendered' => '[wp_job_board_pro_dashboard]']],
            ]),
        ]);

        $this->artisan('wazafna:import-wp', ['--url' => $wp])->assertSuccessful();

        $job = JobListing::with(['company', 'location', 'country', 'category'])->firstOrFail();
        $this->assertSame(10405, $job->wp_id);
        $this->assertSame('مدارس عالمية بالرياض', $job->company->name);
        $this->assertSame('riyadh', $job->location->slug);
        $this->assertSame('SA', $job->country->code);
        $this->assertSame('education', $job->category->slug);
        $this->assertSame([5000, 7000], [$job->salary_min, $job->salary_max]);
        $this->assertTrue($job->urgent);
        $this->assertSame(['إقامة سارية'], $job->requirements);
        $this->assertStringContainsString('src="/wp-content/uploads/2026/11/a.png"', $job->description);
        $this->assertSame('/jobs/riyadh/teacher-arabic-islamic-riyadh-kg-'.$job->id, parse_url($job->url(), PHP_URL_PATH));

        // الرابط القديم بالعربي بيتحول للجديد
        $this->get('/job/'.rawurlencode('وظيفة-معلمة').'/')->assertStatus(301)->assertRedirect($job->url());
        $this->get('/employer/riyadh-international-schools/')->assertRedirect(Company::first()->url());
        $this->get('/job-location/riyadh/')->assertRedirect(url('/jobs/riyadh'));

        // المقال: رابط جديد قصير، والرابط الداخلي اتصلح للرابط الجديد مباشرة
        $post = Post::firstOrFail();
        $this->assertMatchesRegularExpression('/^[a-z0-9-]+$/', $post->slug);
        $this->assertStringContainsString('href="/jobs/riyadh/', $post->body);

        // صفحات لوحات تحكم القالب مابتتنقلش
        $this->get('/about-us')->assertOk();
        $this->assertDatabaseMissing('pages', ['slug' => 'dashboard']);

        // تشغيل تاني مابيكررش حاجة
        $this->artisan('wazafna:import-wp', ['--url' => $wp])->assertSuccessful();
        $this->assertSame(1, JobListing::count());
        $this->assertGreaterThan(0, Redirect::count());
    }

    public function test_imported_city_reuses_the_seeded_one_instead_of_duplicating(): void
    {
        $page = fn (array $items) => \Illuminate\Support\Facades\Http::response($items, 200, ['X-WP-TotalPages' => 1, 'X-WP-Total' => count($items)]);
        \Illuminate\Support\Facades\Http::fake([
            '*/wp-json/wp/v2/job_listing_location*' => $page([
                ['id' => 141, 'name' => 'القاهرة', 'slug' => '%d8%a7%d9%84%d9%82%d8%a7%d9%87%d8%b1%d8%a9', 'parent' => 0, 'link' => 'https://wazafna.com/job-location/cairo-ar/'],
            ]),
            '*' => $page([]),
        ]);
        $this->artisan('wazafna:import-wp', ['--only' => 'terms'])->assertSuccessful();

        $cairo = \App\Models\Location::where('name', 'القاهرة')->get();
        $this->assertCount(1, $cairo);
        $this->assertSame('cairo', $cairo[0]->slug);
        $this->assertSame(141, (int) $cairo[0]->wp_term_id);
        $this->assertSame('EG', $cairo[0]->country->code);
    }
}
