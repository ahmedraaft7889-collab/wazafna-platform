<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Company;
use App\Models\Country;
use App\Models\JobListing;
use App\Models\Location;
use App\Models\Post;
use App\Services\Keywords\Ideas;
use App\Support\Prose;
use App\Support\Slugger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** إصلاحات ديسمبر 2026 (15 بند) */
class DecemberFixesTest extends TestCase
{
    use RefreshDatabase;

    public function test_eos_salary_label_changes_with_country_and_months_roll_over(): void
    {
        $page = $this->get('/end-of-service')->assertOk();
        $page->assertSee('الراتب الأساسي من غير بدلات (درهم)')->assertSee('الأجر الشهري (جنيه)')->assertSee('الأجر الأخير (ريال)');
        $page->assertSee('normMonths', false)->assertSee('الشهور (0–11)');
    }

    public function test_cv_builder_has_preview_toggle_and_pdf_steps(): void
    {
        $page = $this->get('/cv-builder')->assertOk();
        $page->assertSee('id="cv-peek"', false)->assertSee('Save as PDF')->assertSee('Headers and footers');
        $this->assertStringContainsString('.form input:not([type])', file_get_contents(public_path('assets/site.css')));
    }

    public function test_alerts_newsletter_unchecked_and_cities_filtered_by_country(): void
    {
        $sa = Country::where('code', 'SA')->first();
        Location::firstOrCreate(['slug' => 'riyadh'], ['name' => 'الرياض', 'country_id' => $sa->id]);
        $page = $this->get('/alerts')->assertOk();
        $this->assertDoesNotMatchRegularExpression('/name="newsletter" value="1"\s+checked/', $page->getContent());
        $page->assertSee('data-country="'.$sa->name.'"', false)->assertSee('ليه تشترك في التنبيهات؟');
    }

    public function test_stats_show_median_only_with_enough_jobs(): void
    {
        $sa = Country::where('code', 'SA')->first();
        $riyadh = Location::firstOrCreate(['slug' => 'riyadh'], ['name' => 'الرياض', 'country_id' => $sa->id]);
        $cat = Category::firstOrCreate(['slug' => 'finance'], ['name' => 'المالية']);
        foreach (range(1, 20) as $i) {
            JobListing::create(['title' => 'محاسب '.$i, 'slug' => 'accountant', 'location_id' => $riyadh->id, 'country_id' => $sa->id,
                'category_id' => $cat->id, 'salary_min' => 9000, 'description' => '<p>x</p>', 'published_at' => now()->subHours($i)]);
        }
        $this->get('/jobs-stats')->assertOk()->assertSee('9,000')->assertDontSee('البيانات مش كافية')
            ->assertSee('href="'.url('/llms-full.txt').'"', false);
    }

    public function test_ras_laffan_spelling_is_unified(): void
    {
        $qa = Country::where('code', 'QA')->first() ?? Country::first();
        Location::create(['slug' => 'ras-laffan', 'name' => 'راس لفان', 'country_id' => $qa->id]);
        (require database_path('migrations/2026_12_11_000100_fix_ras_laffan_spelling.php'))->up();
        $this->assertSame('رأس لفان', Location::where('slug', 'ras-laffan')->value('name'));
    }

    public function test_faq_is_found_by_structure_not_first_heading_with_word_questions(): void
    {
        $html = '<h2>أسئلة مقابلة العمل الأكثر شيوعًا</h2><p>مقدمة من غير أسئلة فرعية.</p>'
            .'<h2>نصايح</h2><p>كلام</p>'
            .'<h2 id="faq"><strong>الأسئلة الشائعة</strong></h2>'
            .'<h3>كم مدة المقابلة؟</h3><p>من 30 لـ 60 دقيقة.</p>'
            .'<h3><span>هل ألبس رسمي؟</span></h3><p>أيوه في أغلب الشركات.</p>';
        $this->assertSame(['كم مدة المقابلة؟', 'هل ألبس رسمي؟'], array_column(Prose::faq($html), 'q'));

        // من غير عنوان صريح: قسم كله أسئلة H3 بتنتهي بـ ؟
        $html = '<h2>مقدمة</h2><p>x</p><h2>استفساراتك</h2><h3>سؤال أول؟</h3><p>أ</p><h3>سؤال تاني؟</h3><p>ب</p>';
        $this->assertCount(2, Prose::faq($html));
        $html = '<h2>مقدمة</h2><p>x</p><h2>خطوات</h2><h3>الخطوة الأولى</h3><p>أ</p><h3>الخطوة التانية</h3><p>ب</p>';
        $this->assertSame([], Prose::faq($html));
    }

    public function test_keyword_coverage_needs_phrase_or_two_distinct_words(): void
    {
        Post::create(['title' => 'أسئلة مقابلة العمل وإجاباتها', 'slug' => 'job-interview-questions', 'body' => '<p>x</p>', 'status' => 'published', 'published_at' => now()->subDay()]);
        Post::create(['title' => 'كيف تكتب سيرة ذاتية احترافية', 'slug' => 'cv-writing', 'body' => '<p>x</p>', 'status' => 'published', 'published_at' => now()->subDay()]);
        $idx = Ideas::index();

        $this->assertSame('أسئلة مقابلة العمل وإجاباتها', Ideas::coverage('اسئلة مقابلة عمل', $idx)[1]['title'] ?? null);
        $this->assertSame('كيف تكتب سيرة ذاتية احترافية', Ideas::coverage('سيره ذاتيه احترافيه', $idx)[1]['title'] ?? null);
        // كلمات عامة بس، أو كلمة مميزة واحدة مشتركة: مش مغطاة
        $this->assertNull(Ideas::coverage('مقابلة عمل في بنك', $idx)[1]);
        $this->assertNull(Ideas::coverage('وظائف', $idx)[1]);
        $this->assertNull(Ideas::coverage('كيف اكتب خطاب تغطية', $idx)[1]);
    }

    public function test_slug_gets_distinguished_when_title_and_company_repeat(): void
    {
        $co = Company::create(['name' => 'شركة الأفق', 'slug' => 'ofoq']);
        $first = JobListing::create(['title' => 'مطلوب محاسب', 'slug' => Slugger::forJob('مطلوب محاسب', $co->id), 'company_id' => $co->id, 'description' => '<p>x</p>']);
        $this->assertSame('accountant', $first->slug);

        $second = Slugger::forJob('مطلوب محاسب', $co->id, null, '2026-12-11');
        $this->assertSame('accountant-dec-2026', $second);
        JobListing::create(['title' => 'مطلوب محاسب', 'slug' => $second, 'company_id' => $co->id, 'description' => '<p>x</p>']);
        $this->assertSame('accountant-dec-2026-2', Slugger::forJob('مطلوب محاسب', $co->id, null, '2026-12-11'));

        // نفس الوظيفة وهي بتتعدل مابتغيرش رابطها، وشركة تانية بنفس المسمى عادي
        $this->assertSame('accountant', Slugger::forJob('مطلوب محاسب', $co->id, $first->id));
        $this->assertSame('accountant', Slugger::forJob('مطلوب محاسب', null));
    }
}
