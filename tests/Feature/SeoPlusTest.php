<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use App\Support\LinkChecker;
use App\Support\Prose;
use App\Support\SeoAnalyzer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SeoPlusTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create(['name' => 'A', 'email' => 'a@x.test', 'password' => 'secret-pass-1', 'role' => 'admin']);
    }

    private function faqBody(): string
    {
        return '<p>مقدمة</p><h2>الشروط</h2><p>x</p><h2>الرواتب</h2><p>y</p><h2>الأسئلة الشائعة</h2>'
            .'<h3>كم راتب المعلم؟</h3><p>حوالي 8000 ريال.</p><p><strong>هل يشترط الخبرة؟</strong></p><p>لا.</p>';
    }

    public function test_arabic_word_forms_count_as_the_same_keyword(): void
    {
        $seo = new SeoAnalyzer;
        $this->assertTrue($seo->contains('<p>أحدث وظايف المهندسين في جدة</p>', 'وظائف مهندس في جدة'));
        $this->assertTrue($seo->contains('<p>وظيفة مهندس في جدة</p>', 'وظائف مهندسين في جدة'));
        $this->assertTrue($seo->contains('<p>سلم الرواتب</p>', 'راتب'));
        $this->assertFalse($seo->contains('<p>وظائف الرياض</p>', 'وظائف جدة'));
    }

    public function test_toc_and_faq_schema_on_article(): void
    {
        [$html, $toc] = Prose::toc($this->faqBody());
        $this->assertCount(3, $toc);
        $this->assertStringContainsString('<h2 id="s-1">', $html);
        $faq = Prose::faq($html);
        $this->assertSame(['كم راتب المعلم؟', 'هل يشترط الخبرة؟'], array_column($faq, 'q'));

        $post = Post::create(['title' => 'رواتب المعلمين', 'slug' => 'teachers', 'body' => $this->faqBody(), 'status' => 'published', 'published_at' => now()->subDay()]);
        $this->get($post->url())->assertOk()->assertSee('محتويات المقال')->assertSee('href="#s-2"', false)
            ->assertSee('"@type":"FAQPage"', false)->assertSee('حوالي 8000 ريال');
    }

    public function test_link_checker_marks_404s_and_analyzer_and_refresh_tab_show_them(): void
    {
        Http::fake(['dead.test/*' => Http::response('', 404), 'ok.test/*' => Http::response('', 200)]);
        $post = Post::create(['title' => 'مقال قديم', 'slug' => 'old', 'body' => '<p><a href="https://dead.test/x">مصدر</a> <a href="https://ok.test/y">تاني</a> <a href="mailto:a@b.c">ميل</a></p>',
            'status' => 'published', 'published_at' => now()->subYears(2)]);

        $this->assertSame(2, LinkChecker::run());
        $this->assertSame(1, DB::table('link_checks')->where('broken', true)->count());
        $this->assertSame(0, LinkChecker::run()); // اتفحصوا الأسبوع ده

        $admin = $this->admin();
        $r = $this->actingAs($admin)->postJson('/admin/seo/analyze', ['type' => 'post', 'id' => $post->id, 'title' => $post->title, 'content' => $post->body])->assertOk();
        $this->assertSame('bad', collect($r->json('checks'))->firstWhere('key', 'broken_links')['status']);

        $this->get('/admin/keywords?tab=refresh')->assertOk()->assertSee('dead.test/x')->assertSee('مقال قديم')->assertSee('محتاجة تحديث');
    }

    public function test_editor_insights_show_search_console_queries_related_terms_and_questions(): void
    {
        Http::fake([
            'suggestqueries.google.com/*' => fn ($r) => Http::response(json_encode(['x', str_contains(urldecode($r->url()), 'كيف')
                ? ['كيف اقدم على وظائف معلم في السعودية']
                : ['وظائف معلم رياض اطفال', 'وظائف معلم لغة عربية', 'وظائف معلم بدون خبرة']])),
        ]);
        $admin = $this->admin();
        $r = $this->actingAs($admin)->postJson('/admin/seo/analyze', [
            'type' => 'post', 'title' => 'وظائف معلم', 'focus_keyword' => 'وظائف معلم', 'content' => '<p>وظائف معلم لغة عربية في جدة</p>',
        ])->assertOk();
        $terms = collect($r->json('insights.terms'))->keyBy('t');
        $this->assertTrue($terms['عربية']['in']);
        $this->assertFalse($terms['اطفال']['in']);
        $this->assertContains('كيف اقدم على وظائف معلم في السعودية', $r->json('insights.questions'));
        $this->assertSame([], $r->json('insights.queries')); // مش منشورة ولا جوجل متربط
    }
}
