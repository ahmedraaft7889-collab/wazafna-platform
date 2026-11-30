<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use App\Services\Google\Reports;
use App\Services\Keywords\Ideas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class KeywordIdeasTest extends TestCase
{
    use RefreshDatabase;

    private function fake(): void
    {
        $rss = fn ($title, $news) => '<?xml version="1.0" encoding="UTF-8"?><rss xmlns:ht="https://trends.google.com/trending/rss" version="2.0"><channel>'
            .'<item><title>'.$title.'</title><ht:approx_traffic>2000+</ht:approx_traffic><pubDate>Mon, 30 Nov 2026 11:40:00 -0800</pubDate>'
            .'<ht:news_item><ht:news_item_title>'.$news.'</ht:news_item_title><ht:news_item_url>https://news.test/a</ht:news_item_url><ht:news_item_source>سبق</ht:news_item_source></ht:news_item></item>'
            .'<item><title>الهلال والنصر</title><ht:approx_traffic>50000+</ht:approx_traffic><pubDate>Mon, 30 Nov 2026 11:40:00 -0800</pubDate></item>'
            .'</channel></rss>';
        Http::fake([
            'trends.google.com/*' => fn ($r) => Http::response(str_contains($r->url(), 'geo=SA') ? $rss('موعد صرف الرواتب', 'الموارد البشرية تعلن موعد الراتب') : $rss('عطلة رسمية', 'إجازة للقطاع الخاص')),
            'suggestqueries.google.com/*' => fn ($r) => Http::response(json_encode(['x', str_contains(urldecode($r->url()), 'سلم رواتب') ? ['سلم رواتب المعلمين', 'سلم رواتب الجيش'] : ['وظائف الرياض']])),
        ]);
    }

    public function test_sync_collects_trends_and_suggestions_and_page_shows_actions(): void
    {
        $this->fake();
        Post::create(['title' => 'رواتب المعلمين في السعودية', 'slug' => 'teachers-salary', 'body' => '<p>x</p>', 'status' => 'published', 'published_at' => now()->subDay()]);

        $this->assertSame([], Ideas::sync(['trends', 'suggest']));

        $trends = Reports::get('kw.trends');
        $this->assertTrue($trends[0]['job']);                       // اللي يخص الشغل فوق
        $this->assertFalse(collect($trends)->firstWhere('q', 'الهلال والنصر')['job']);
        $sug = collect(Reports::get('kw.suggest'))->keyBy('q');
        $this->assertCount(7, $sug['وظائف الرياض']['geos']);

        $admin = User::create(['name' => 'A', 'email' => 'a@x.test', 'password' => 'secret-pass-1', 'role' => 'admin']);
        $page = $this->actingAs($admin)->get('/admin/keywords')->assertOk();
        $page->assertSee('سلم رواتب المعلمين')->assertSee('فيه مقالة')->assertSee('سلم رواتب الجيش')->assertSee('اعمل مقالة');

        $this->get('/admin/keywords?tab=trends')->assertOk()->assertSee('موعد صرف الرواتب')->assertDontSee('الهلال والنصر');
        $this->get('/admin/keywords?tab=trends&all=1')->assertSee('الهلال والنصر');
        $this->get('/admin/keywords?tab=gsc')->assertOk()->assertSee('اربط جوجل');

        $this->get('/admin/posts/create?title='.urlencode('سلم رواتب الجيش'))->assertOk()->assertSee('value="سلم رواتب الجيش"', false);
    }

    public function test_only_admins_and_failures_are_explained(): void
    {
        Http::fake(['*' => Http::response('', 500)]);
        $errors = Ideas::sync(['trends']);
        $this->assertArrayHasKey('trends', $errors);

        $editor = User::create(['name' => 'E', 'email' => 'e@x.test', 'password' => 'secret-pass-1', 'role' => 'editor']);
        $this->actingAs($editor)->get('/admin/keywords')->assertForbidden();
        $admin = User::create(['name' => 'A', 'email' => 'a@x.test', 'password' => 'secret-pass-1', 'role' => 'admin']);
        $this->actingAs($admin)->get('/admin/keywords?tab=trends')->assertOk()->assertSee('جوجل تريندز مارجعش');
    }
}
