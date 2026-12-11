<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Country;
use App\Models\JobListing;
use App\Models\Location;
use App\Models\Post;
use App\Support\IndexNow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GeoTest extends TestCase
{
    use RefreshDatabase;

    private function jobs(): JobListing
    {
        $sa = Country::where('code', 'SA')->first();
        $riyadh = Location::firstOrCreate(['slug' => 'riyadh'], ['name' => 'الرياض', 'country_id' => $sa->id]);
        $cat = Category::firstOrCreate(['slug' => 'finance'], ['name' => 'المالية']);
        foreach ([6000, 8000, 10000] as $i => $sal) {
            $j = JobListing::create(['title' => 'محاسب '.$i, 'slug' => 'accountant', 'location_id' => $riyadh->id, 'country_id' => $sa->id,
                'category_id' => $cat->id, 'salary_min' => $sal, 'description' => '<p>مطلوب <strong>محاسب</strong> خبرة سنتين.</p>',
                'tasks' => ['إعداد التقارير'], 'published_at' => now()->subHours($i + 1)]);
        }

        return $j;
    }

    public function test_markdown_versions_and_llms_full(): void
    {
        $job = $this->jobs();
        $post = Post::create(['title' => 'رواتب المحاسبين', 'slug' => 'accountant-salary', 'excerpt' => 'متوسط راتب المحاسب في الرياض 8000 ريال.',
            'body' => '<h2>الرواتب</h2><p>شوف <a href="/jobs/riyadh">وظائف الرياض</a></p><ul><li>أول</li></ul>', 'status' => 'published', 'published_at' => now()->subDay()]);

        $this->get($post->url())->assertSee('rel="alternate" type="text/markdown"', false)->assertSee('الخلاصة');
        $md = $this->get('/blog/accountant-salary.md')->assertOk()->assertHeader('Content-Type', 'text/markdown; charset=UTF-8')->getContent();
        $this->assertStringContainsString('# رواتب المحاسبين', $md);
        $this->assertStringContainsString('## الرواتب', $md);
        $this->assertStringContainsString('[وظائف الرياض]('.url('/jobs/riyadh').')', $md);
        $this->assertStringContainsString('- أول', $md);

        $jm = $this->get(parse_url($job->url(), PHP_URL_PATH).'.md')->assertOk()->getContent();
        $this->assertStringContainsString('**الشركة', $jm.'**الشركة'); // الشركة اختيارية
        $this->assertStringContainsString('**المكان:** الرياض', $jm);
        $this->assertStringContainsString('- إعداد التقارير', $jm);
        $this->assertStringContainsString('مفتوحة للتقديم', $jm);

        $full = $this->get('/llms-full.txt')->assertOk()->getContent();
        $this->assertStringContainsString('أرقام سوق العمل', $full);
        $this->assertStringContainsString('## رواتب المحاسبين', $full);
        $this->get('/llms.txt')->assertSee('llms-full.txt')->assertSee(route('stats'));
        $this->get('/robots.txt')->assertSee('User-agent: Perplexity-User')->assertSee('llms-full.txt');
    }

    public function test_market_stats_page_with_dataset_schema(): void
    {
        $this->jobs();
        $page = $this->get('/jobs-stats')->assertOk();
        $page->assertSee('أرقام سوق العمل')->assertSee('"@type":"Dataset"', false)->assertSee('الرياض')->assertSee('المالية');
        // العينة صغيرة: مفيش وسيط يتنشر
        $page->assertSee('البيانات مش كافية لحد الآن')->assertDontSee('8,000');
        $this->get('/sitemap-pages.xml')->assertSee(route('stats'));
    }

    public function test_indexnow_key_and_queue_flush(): void
    {
        config(['wazafna.indexnow_in_tests' => true]);
        $key = IndexNow::key();
        $this->assertMatchesRegularExpression('/^[a-f0-9]{32}$/', $key);
        $this->get("/{$key}.txt")->assertOk()->assertSeeText($key);
        $this->get('/'.str_repeat('a', 32).'.txt')->assertNotFound();

        Http::fake(['api.indexnow.org/*' => Http::response('', 202)]);
        $job = $this->jobs();
        $this->artisan('wazafna:indexnow')->assertSuccessful();
        Http::assertSent(fn ($r) => $r['key'] === $key && in_array($job->url(), $r['urlList'], true) && str_ends_with($r['keyLocation'], "/{$key}.txt"));
        $this->assertSame(0, IndexNow::flush()); // الطابور فضي
    }
}
