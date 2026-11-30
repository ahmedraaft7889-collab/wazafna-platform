<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\Company;
use App\Models\Country;
use App\Models\JobListing;
use App\Models\Location;
use App\Models\Page;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Redirect;
use App\Support\Slugger;
use Illuminate\Console\Command;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * ينقل كل محتوى موقع الووردبريس الحالي للمنصة الجديدة عن طريق REST API العام.
 * آمن إنه يتشغل أكتر من مرة: كل عنصر بيتحدث بناءً على رقمه في الووردبريس (wp_id).
 *
 *   php artisan wazafna:import-wp
 *   php artisan wazafna:import-wp --only=jobs --download-media
 */
class ImportWordpress extends Command
{
    protected $signature = 'wazafna:import-wp
        {--url= : رابط موقع الووردبريس (الافتراضي من config/wazafna.php)}
        {--only= : terms,companies,jobs,posts,pages,links (مفصولين بفاصلة)}
        {--download-media : ينزّل الصور على السيرفر الجديد في نفس المسار wp-content/uploads}';

    protected $description = 'نقل الوظائف والشركات والمقالات والصفحات والتصنيفات من الووردبريس + عمل تحويلات 301';

    private string $wp;

    /** @var array<string,string> رابط قديم => رابط جديد، لتصحيح الروابط الداخلية */
    private array $linkMap = [];

    private const TYPE_MAP = [
        'دوام كامل' => 'FULL_TIME', 'full-time' => 'FULL_TIME', 'دوام جزئي' => 'PART_TIME', 'part-time' => 'PART_TIME',
        'عقد' => 'CONTRACTOR', 'freelance' => 'CONTRACTOR', 'عمل حر' => 'CONTRACTOR', 'مؤقت' => 'TEMPORARY',
        'temporary' => 'TEMPORARY', 'تدريب' => 'INTERN', 'internship' => 'INTERN',
    ];

    public function handle(): int
    {
        $this->wp = rtrim($this->option('url') ?: config('wazafna.wp_url'), '/');
        $only = array_filter(explode(',', (string) $this->option('only')));
        $run = fn (string $part) => empty($only) || in_array($part, $only, true);

        $this->info("النقل من {$this->wp}");

        if ($run('terms')) $this->importTerms();
        if ($run('companies')) $this->importCompanies();
        if ($run('jobs')) $this->importJobs();
        if ($run('posts')) $this->importPosts();
        if ($run('pages')) $this->importPages();
        if ($run('links')) $this->rewriteInternalLinks();

        $this->newLine();
        $this->table(['النوع', 'العدد'], [
            ['وظائف', JobListing::count()], ['شركات', Company::count()], ['مقالات', Post::count()],
            ['صفحات', Page::count()], ['مدن', Location::count()], ['تخصصات', Category::count()], ['تحويلات 301', Redirect::count()],
        ]);

        return self::SUCCESS;
    }

    // ---------------------------------------------------------------- التصنيفات

    private function importTerms(): void
    {
        $this->line('• المدن والدول');
        $countriesByName = Country::all()->keyBy('name');
        $terms = iterator_to_array($this->fetchAll('job_listing_location'), false);
        $byId = collect($terms)->keyBy('id');

        foreach ($terms as $t) {
            $name = html_entity_decode($t['name']);
            $slug = $this->asciiSlug($t['slug'], $name);
            if ($country = $this->matchCountry($name, $countriesByName)) {
                $this->redirect($t['link'] ?? null, route('jobs.place', $country->slug, false));
                continue;
            }
            $parent = $t['parent'] ? $byId->get($t['parent']) : null;
            $country = $parent ? $this->matchCountry(html_entity_decode($parent['name']), $countriesByName) : null;
            // مدينة متسجلة من الـ seeder بنفس الاسم (زي مدن مصر): ناخدها بدل ما نعمل نسخة تانية "cairo-2"
            $seeded = Location::whereNull('wp_term_id')->where('name', $name)->first();
            if ($seeded && ! Location::where('wp_term_id', $t['id'])->exists()) {
                $seeded->update(['wp_term_id' => $t['id'], 'country_id' => $country?->id ?? $seeded->country_id]);
                $loc = $seeded;
            } else {
                $loc = Location::updateOrCreate(['wp_term_id' => $t['id']], [
                    'name' => $name, 'slug' => $this->unique(Location::class, $slug, 'wp_term_id', $t['id']),
                    'country_id' => ($country ?? $countriesByName->get('السعودية'))->id,
                ]);
            }
            $this->redirect($t['link'] ?? null, route('jobs.place', $loc->slug, false));
        }

        $this->line('• تخصصات الوظائف');
        foreach ($this->fetchAll('job_listing_category') as $t) {
            $name = html_entity_decode($t['name']);
            $cat = Category::updateOrCreate(['wp_term_id' => $t['id']], [
                'name' => $name,
                'slug' => $this->unique(Category::class, $this->asciiSlug($t['slug'], $name), 'wp_term_id', $t['id']),
                'intro' => $t['description'] ?: null,
            ]);
            $this->redirect($t['link'] ?? null, route('jobs.field', $cat->slug, false));
        }

        $this->line('• تصنيفات المقالات');
        foreach ($this->fetchAll('categories') as $t) {
            $name = html_entity_decode($t['name']);
            PostCategory::updateOrCreate(['wp_term_id' => $t['id']], [
                'name' => $name,
                'slug' => $this->unique(PostCategory::class, $this->asciiSlug($t['slug'], $name), 'wp_term_id', $t['id']),
            ]);
            $this->redirect($t['link'] ?? null, route('blog.index', [], false));
        }
    }

    // ---------------------------------------------------------------- الشركات

    private function importCompanies(): void
    {
        $this->line('• الشركات');
        foreach ($this->fetchAll('employer', ['_embed' => 'wp:featuredmedia']) as $e) {
            $name = html_entity_decode($e['title']['rendered'] ?? '');
            if ($name === '') continue;
            $logo = $this->media(Arr::get($e, '_embedded.wp:featuredmedia.0.source_url'));
            $company = Company::updateOrCreate(['wp_id' => $e['id']], [
                'name' => $name,
                'slug' => $this->unique(Company::class, $this->asciiSlug($e['slug'], $name), 'wp_id', $e['id']),
                'logo' => $logo,
                'about' => $this->content($e['content']['rendered'] ?? ''),
                'website' => Arr::get($e, 'metas._employer_website') ?: null,
                'email' => Arr::get($e, 'metas._employer_email') ?: null,
                'verified' => true,
            ]);
            $this->redirect($e['link'], route('companies.show', $company->slug, false));
        }
    }

    // ---------------------------------------------------------------- الوظائف

    private function importJobs(): void
    {
        $this->line('• بيانات الريلز (الشركة والشروط والمهام لكل وظيفة)');
        $extra = collect($this->get('/wp-json/wazafna/v1/reel-jobs', ['days' => 3650]) ?? [])->keyBy('id');

        $this->line('• الوظائف');
        $locations = Location::whereNotNull('wp_term_id')->get()->keyBy('wp_term_id');
        $categories = Category::whereNotNull('wp_term_id')->get()->keyBy('wp_term_id');
        $countries = Country::all()->keyBy('name');
        $companiesByWpSlug = [];

        $bar = null;
        foreach ($this->fetchAll('job_listing', ['_embed' => 'wp:featuredmedia', 'status' => 'publish'], function ($total) use (&$bar) {
            $bar = $this->output->createProgressBar($total);
        }) as $j) {
            $bar?->advance();
            $metas = $j['metas'] ?? [];
            $title = html_entity_decode($j['title']['rendered'] ?? '');
            $x = $extra->get((string) $j['id'], []);

            // المدينة والدولة
            $location = collect($j['job_listing_location'] ?? [])->map(fn ($id) => $locations->get($id))->filter()->first();
            $countryName = $x['country'] ?? null;
            $country = $location?->country ?? ($countryName ? $countries->get($countryName) : null) ?? $countries->get('السعودية');
            if (! $location && ! empty($x['city'])) {
                $location = Location::where('name', $x['city'])->first();
            }

            // الشركة: من بيانات الريلز، أو من رابط صفحة الشركة جوه المحتوى
            $company = null;
            if (! empty($x['company'])) {
                $company = Company::where('name', $x['company'])->first();
            }
            if (! $company && preg_match('#/employer/([^/"\']+)/?#u', $j['content']['rendered'] ?? '', $m)) {
                $wpSlug = rawurldecode($m[1]);
                $company = $companiesByWpSlug[$wpSlug] ??= Company::where('slug', $this->asciiSlug($wpSlug, $wpSlug))->first();
            }
            if (! $company && ! empty($x['company'])) {
                $company = Company::create([
                    'name' => $x['company'],
                    'slug' => $this->unique(Company::class, Slugger::make($x['company'], 4)),
                    'logo' => $this->media($x['logo'] ?? null),
                ]);
            }

            $typeName = trim((string) (Arr::first($metas['_job_type'] ?? []) ?? Arr::first($x['types'] ?? []) ?? ''));
            [$salaryMin, $salaryMax, $salaryText] = $this->parseSalary((string) ($metas['_job_salary'] ?? $x['salary'] ?? ''));
            $applyUrl = $metas['_job_apply_url'] ?? null;
            // آخر موعد حقيقي من المصدر بس. _job_expiry_date الإضافة بتحطه لوحدها = النشر + 30 يوم
            $published = Carbon::parse($j['date_gmt'], 'UTC');
            $expiry = ($metas['_job_application_deadline_date'] ?? null) ?: ($metas['_job_expiry_date'] ?? null);
            if ($expiry && ! ($metas['_job_application_deadline_date'] ?? null) && self::isAutoExpiry($published, Carbon::parse($expiry))) {
                $expiry = null;
            }

            // الوظيفة ممكن تبقى في أكتر من تخصص؛ «حكومية» نوع جهة، فالأساسي يبقى التخصص الفعلي لو موجود
            $catModels = collect($j['job_listing_category'] ?? [])->map(fn ($id) => $categories->get($id))->filter()->values();
            $primary = $catModels->first(fn ($c) => $c->slug !== 'government') ?? $catModels->first();

            $job = JobListing::updateOrCreate(['wp_id' => $j['id']], [
                'title' => $title,
                'slug' => Slugger::make($title),
                'description' => $this->content($j['content']['rendered'] ?? ''),
                'company_id' => $company?->id,
                'category_id' => $primary?->id,
                'location_id' => $location?->id,
                'country_id' => $country?->id,
                'employment_type' => self::TYPE_MAP[mb_strtolower($typeName)] ?? 'FULL_TIME',
                'salary_min' => $salaryMin, 'salary_max' => $salaryMax, 'salary_text' => $salaryText,
                'salary_currency' => $salaryMin ? ($country?->currency ?? 'SAR') : null,
                'experience' => $metas['_job_experience'] ?: null,
                'tasks' => $x['tasks'] ?? null,
                'requirements' => $x['reqs'] ?? null,
                'perks' => $x['perks'] ?? null,
                'apply_url' => $applyUrl ?: null,
                'apply_email' => $metas['_job_apply_email'] ?: null,
                'featured' => ! empty($metas['_job_featured']),
                'urgent' => ! empty($metas['_job_urgent']),
                'status' => 'published',
                'published_at' => $published,
                'expires_at' => $expiry ? Carbon::parse($expiry)->endOfDay() : null,
                'image' => $this->media(Arr::get($j, '_embedded.wp:featuredmedia.0.source_url')),
            ]);
            $job->categories()->sync($catModels->pluck('id')->all());
            $job->setRelation('location', $location)->setRelation('country', $country);
            $this->redirect($j['link'], parse_url($job->url(), PHP_URL_PATH));
        }
        $bar?->finish();
        $this->newLine();
    }

    // ---------------------------------------------------------------- المقالات والصفحات

    private function importPosts(): void
    {
        $this->line('• المقالات');
        $cats = PostCategory::whereNotNull('wp_term_id')->get()->keyBy('wp_term_id');
        foreach ($this->fetchAll('posts', ['_embed' => 'wp:featuredmedia', 'status' => 'publish']) as $p) {
            $title = html_entity_decode($p['title']['rendered'] ?? '');
            $post = Post::updateOrCreate(['wp_id' => $p['id']], [
                'title' => $title,
                'slug' => $this->unique(Post::class, $this->asciiSlug($p['slug'], $title, 7), 'wp_id', $p['id']),
                'excerpt' => trim(strip_tags(html_entity_decode($p['excerpt']['rendered'] ?? ''))) ?: null,
                'body' => $this->content($p['content']['rendered'] ?? ''),
                'cover' => $this->media(Arr::get($p, '_embedded.wp:featuredmedia.0.source_url')),
                'post_category_id' => collect($p['categories'] ?? [])->map(fn ($id) => $cats->get($id)?->id)->filter()->first(),
                'status' => 'published',
                'published_at' => Carbon::parse($p['date_gmt'], 'UTC'),
            ]);
            $this->redirect($p['link'], route('blog.show', $post->slug, false));
        }
    }

    private function importPages(): void
    {
        $this->line('• الصفحات');
        foreach ($this->fetchAll('pages', ['status' => 'publish']) as $p) {
            $title = html_entity_decode($p['title']['rendered'] ?? '');
            $body = $this->content($p['content']['rendered'] ?? '');
            // صفحات القالب (الرئيسية، قوائم الوظائف، لوحات التحكم) مالهاش لازمة في الموقع الجديد
            if (trim(strip_tags($body)) === '' || str_contains($body, '[') && str_contains($body, ']') && mb_strlen(strip_tags($body)) < 80) {
                continue;
            }
            $page = Page::updateOrCreate(['wp_id' => $p['id']], [
                'title' => $title,
                'slug' => $this->unique(Page::class, $this->asciiSlug($p['slug'], $title), 'wp_id', $p['id']),
                'body' => $body,
                'status' => 'published',
            ]);
            $this->redirect($p['link'], '/'.$page->slug);
        }
    }

    /** يصحح الروابط الداخلية جوه المحتوى للروابط الجديدة مباشرة بدل ما تعدي على 301 */
    private function rewriteInternalLinks(): void
    {
        $this->line('• تصحيح الروابط الداخلية');
        if (empty($this->linkMap)) {
            foreach (Redirect::all() as $r) {
                $this->linkMap[$r->from_path] = $r->to_path;
            }
        }
        $fix = function (?string $html): ?string {
            if (! $html) return $html;
            return preg_replace_callback('#href=(["\'])(https?://(?:www\.)?'.preg_quote(parse_url($this->wp, PHP_URL_HOST), '#').')?(/[^"\']*)\1#u',
                function ($m) {
                    $key = Redirect::normalize($m[3]);
                    return isset($this->linkMap[$key]) ? 'href='.$m[1].$this->linkMap[$key].$m[1] : $m[0];
                }, $html);
        };
        foreach ([JobListing::class => 'description', Post::class => 'body', Page::class => 'body', Company::class => 'about'] as $model => $col) {
            $model::query()->select(['id', $col])->chunkById(200, function ($rows) use ($fix, $col) {
                foreach ($rows as $row) {
                    $new = $fix($row->$col);
                    if ($new !== $row->$col) $row->forceFill([$col => $new])->saveQuietly();
                }
            });
        }
    }

    // ---------------------------------------------------------------- أدوات

    private function http(): PendingRequest
    {
        return Http::baseUrl($this->wp)->acceptJson()->timeout(60)->retry(3, 2000)
            ->withHeaders(['User-Agent' => 'wazafna-migrator']);
    }

    private function get(string $path, array $query = []): ?array
    {
        $res = $this->http()->get($path, $query);
        return $res->successful() ? $res->json() : null;
    }

    /** يجيب كل صفحات نوع محتوى من /wp-json/wp/v2/{type} */
    private function fetchAll(string $type, array $query = [], ?callable $onTotal = null): \Generator
    {
        $page = 1;
        do {
            $res = $this->http()->get("/wp-json/wp/v2/{$type}", $query + ['per_page' => 100, 'page' => $page]);
            if ($res->status() === 400 && $page > 1) break; // بعد آخر صفحة
            $res->throw();
            $pages = (int) $res->header('X-WP-TotalPages') ?: 1;
            if ($page === 1 && $onTotal) $onTotal((int) $res->header('X-WP-Total'));
            foreach ($res->json() as $item) yield $item;
            $page++;
        } while ($page <= $pages);
    }

    /** تاريخ انتهاء متولّد تلقائي (النشر + 30 يوم ± يوم)، مش موعد من صاحب الوظيفة */
    public static function isAutoExpiry(Carbon $published, Carbon $expiry): bool
    {
        return abs($published->copy()->startOfDay()->addDays(JobListing::DEFAULT_DAYS)->diffInDays($expiry->copy()->startOfDay(), false)) <= 1;
    }

    private function redirect(?string $oldUrl, ?string $newPath): void
    {
        if (! $oldUrl || ! $newPath) return;
        $from = Redirect::normalize($oldUrl);
        if ($from === '' || $from === trim($newPath, '/')) return;
        Redirect::add($from, $newPath);
        $this->linkMap[$from] = $newPath;
    }

    /** slug الووردبريس لو إنجليزي نستخدمه، لو عربي نعمل واحد جديد قصير */
    private function asciiSlug(string $wpSlug, string $title, int $words = 5): string
    {
        $decoded = rawurldecode($wpSlug);
        if (preg_match('/^[a-z0-9-]+$/', $decoded)) {
            return Str::limit($decoded, 80, '');
        }
        return Slugger::make($title, $words);
    }

    private function unique(string $model, string $slug, ?string $keyCol = null, $keyVal = null): string
    {
        $base = $slug ?: 'item';
        $candidate = $base;
        $i = 2;
        while ($model::where('slug', $candidate)->when($keyCol, fn ($q) => $q->where($keyCol, '!=', $keyVal))->exists()) {
            $candidate = "{$base}-{$i}";
            $i++;
        }
        return $candidate;
    }

    private function matchCountry(string $name, $countriesByName): ?Country
    {
        $aliases = ['المملكة العربية السعودية' => 'السعودية', 'الامارات' => 'الإمارات', 'عمان' => 'عُمان', 'سلطنة عمان' => 'عُمان'];
        return $countriesByName->get($aliases[$name] ?? $name);
    }

    /** "5000 - 7000" → [5000, 7000, null] ، "حسب الخبرة" → [null, null, "حسب الخبرة"] */
    private function parseSalary(string $raw): array
    {
        $raw = trim(strtr($raw, ['٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9', ',' => '', '٬' => '']));
        if ($raw === '') return [null, null, null];
        preg_match_all('/\d{3,7}/', $raw, $m);
        $nums = array_map('intval', $m[0]);
        if (empty($nums)) return [null, null, Str::limit($raw, 120, '')];
        return [min($nums), max($nums), null];
    }

    /** ينضّف HTML الووردبريس ويحوّل روابط الصور لمسارات نسبية */
    private function content(string $html): string
    {
        $html = preg_replace('#<!--.*?-->#s', '', $html);
        $host = preg_quote(parse_url($this->wp, PHP_URL_HOST), '#');
        if ($this->option('download-media')) {
            preg_match_all('#https?://(?:www\.)?'.$host.'(/wp-content/uploads/[^"\'\s)]+)#u', $html, $m);
            foreach (array_unique($m[1]) as $path) $this->download($path);
        }
        // روابط الصور تبقى نسبية عشان تشتغل على الدومين الجديد
        $html = preg_replace('#https?://(?:www\.)?'.$host.'(/wp-content/uploads/)#u', '$1', $html);
        return trim($html);
    }

    private function media(?string $url): ?string
    {
        if (! $url) return null;
        $path = parse_url($url, PHP_URL_PATH);
        if (! str_starts_with((string) $path, '/wp-content/uploads/')) return $url;
        if ($this->option('download-media')) $this->download($path);
        return $path;
    }

    /** ينزّل الملف في public/wp-content/uploads بنفس المسار القديم */
    private function download(string $path): void
    {
        $path = rawurldecode(parse_url($path, PHP_URL_PATH) ?? $path);
        if (str_contains($path, '..')) return;
        $target = public_path(ltrim($path, '/'));
        if (File::exists($target)) return;
        File::ensureDirectoryExists(dirname($target));
        $res = Http::timeout(60)->retry(2, 1000)->get($this->wp.$path);
        if ($res->successful()) File::put($target, $res->body());
    }
}
