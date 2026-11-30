<?php

namespace App\Support;

use App\Models\Category;
use App\Models\Company;
use App\Models\JobListing;
use App\Models\Location;
use App\Models\Page;
use App\Models\Post;
use Illuminate\Support\Str;

/**
 * محلل السيو: بيفحص الوظيفة أو المقال وهو بيتكتب ويدي درجة من 100.
 * مبني للعربي: بيوحّد الهمزات والتاء المربوطة والياء، وبيتجاهل "ال" والتشكيل وهو بيدور على الكلمة المفتاحية.
 *
 * الدرجة = مجموع أوزان الفحوص الناجحة ÷ مجموع أوزان الفحوص اللي تنطبق × 100
 * (ناجح = الوزن كامل، تحذير = نص الوزن، فاشل = صفر).
 */
class SeoAnalyzer
{
    public const GOOD = 'good';
    public const WARN = 'warn';
    public const BAD = 'bad';

    /** @var array<int,array{key:string,status:string,message:string,weight:int}> */
    private array $checks = [];

    /**
     * @param  array{type?:string,id?:int|null,title?:string,seo_title?:string,seo_description?:string,slug?:string,
     *               focus_keyword?:string,content?:string,excerpt?:string,cover?:string,salary_min?:mixed,salary_max?:mixed,
     *               salary_text?:string,location_id?:mixed,country_id?:mixed,category_id?:mixed,company_id?:mixed,
     *               expires_at?:string,apply_url?:string,apply_email?:string,apply_whatsapp?:string}  $in
     */
    public function analyze(array $in): array
    {
        $this->checks = [];
        $type = $in['type'] ?? 'post';
        $title = trim((string) ($in['title'] ?? ''));
        $seoTitle = trim((string) ($in['seo_title'] ?? '')) ?: $title;
        $desc = trim((string) ($in['seo_description'] ?? ''));
        $slug = trim((string) ($in['slug'] ?? ''));
        $kw = trim((string) ($in['focus_keyword'] ?? ''));
        $html = (string) ($in['content'] ?? '');
        $text = $this->plainText($html);
        $words = $this->words($text);
        $wordCount = count($words);
        $effectiveDesc = $desc !== '' ? $desc : Str::limit($text, 155, '');

        // ---------------- الكلمة المفتاحية
        if ($kw === '') {
            $this->add('keyword', self::BAD, 'حدد الكلمة المفتاحية الرئيسية، مثلًا "وظائف محاسب في الرياض".', 6);
        } else {
            $this->add('keyword', self::GOOD, "الكلمة المفتاحية: {$kw}", 6);
            $this->add('kw_title', $this->has($seoTitle, $kw) ? self::GOOD : self::BAD,
                $this->has($seoTitle, $kw) ? 'الكلمة المفتاحية موجودة في العنوان.' : 'حط الكلمة المفتاحية في عنوان السيو، ويفضل في أوله.', 10);
            if ($this->has($seoTitle, $kw) && $this->position($seoTitle, $kw) > 0.5) {
                $this->checks[count($this->checks) - 1]['status'] = self::WARN;
                $this->checks[count($this->checks) - 1]['message'] = 'الكلمة المفتاحية في آخر العنوان. قدّمها لأوله.';
            }
            $this->add('kw_desc', $this->has($effectiveDesc, $kw) ? self::GOOD : self::BAD,
                $this->has($effectiveDesc, $kw) ? 'الكلمة المفتاحية موجودة في الوصف.' : 'اكتب الكلمة المفتاحية في وصف السيو.', 6);
            $intro = implode(' ', array_slice($words, 0, 80));
            $this->add('kw_intro', $this->has($intro, $kw) ? self::GOOD : self::BAD,
                $this->has($intro, $kw) ? 'الكلمة المفتاحية في أول فقرة.' : 'اذكر الكلمة المفتاحية في أول فقرة (أول 80 كلمة).', 6);

            $count = $this->countOccurrences($text, $kw);
            $kwWords = max(1, count($this->words($kw)));
            $density = $wordCount ? round($count * $kwWords / $wordCount * 100, 2) : 0;
            if ($wordCount < 50) {
                $this->add('kw_density', self::WARN, 'المحتوى قصير عشان نحسب كثافة الكلمة المفتاحية.', 5);
            } elseif ($density < 0.5) {
                $this->add('kw_density', self::WARN, "الكلمة المفتاحية اتذكرت {$count} مرة بس ({$density}%). كررها بشكل طبيعي لحد 1%.", 5);
            } elseif ($density > 3) {
                $this->add('kw_density', self::BAD, "الكلمة المفتاحية متكررة زيادة ({$density}%). جوجل ممكن يعتبرها حشو، قلّلها تحت 2.5%.", 5);
            } else {
                $this->add('kw_density', self::GOOD, "كثافة الكلمة المفتاحية مظبوطة ({$density}%، {$count} مرة).", 5);
            }

            $h2s = $this->headings($html);
            $inHeading = collect($h2s)->contains(fn ($h) => $this->has($h, $kw) || $this->hasAnyWord($h, $kw));
            $this->add('kw_heading', $inHeading ? self::GOOD : self::WARN,
                $inHeading ? 'الكلمة المفتاحية (أو جزء منها) في عنوان فرعي.' : 'استخدم الكلمة المفتاحية في عنوان فرعي (H2) واحد على الأقل.', 4);

            $dup = $this->duplicateKeyword($kw, $type, $in['id'] ?? null);
            $this->add('kw_unique', $dup ? self::BAD : self::GOOD,
                $dup ? "الكلمة المفتاحية دي مستخدمة قبل كده في \"{$dup}\". صفحتين على نفس الكلمة بيضعفوا بعض، اختار كلمة أدق." : 'الكلمة المفتاحية مش مستخدمة في صفحة تانية.', 6);
        }

        // ---------------- العنوان والوصف والرابط
        $tLen = mb_strlen($seoTitle);
        $this->add('title_len', $tLen >= 30 && $tLen <= 65 ? self::GOOD : ($tLen === 0 ? self::BAD : self::WARN),
            $tLen === 0 ? 'اكتب عنوان.' : ($tLen < 30 ? "العنوان قصير ({$tLen} حرف). خليه بين 30 و 65 حرف." :
            ($tLen > 65 ? "العنوان طويل ({$tLen} حرف) وهيتقص في جوجل. خليه أقل من 65." : "طول العنوان مظبوط ({$tLen} حرف).")), 8);

        $dLen = mb_strlen($desc);
        $this->add('desc_len', $dLen >= 110 && $dLen <= 160 ? self::GOOD : ($dLen === 0 ? self::BAD : self::WARN),
            $dLen === 0 ? 'اكتب وصف سيو (110 لـ 160 حرف). من غيره جوجل هياخد أول كلام في الصفحة.' :
            ($dLen < 110 ? "الوصف قصير ({$dLen} حرف). وصّله لـ 110 حرف على الأقل." :
            ($dLen > 160 ? "الوصف طويل ({$dLen} حرف) وهيتقص. خليه أقل من 160." : "طول الوصف مظبوط ({$dLen} حرف).")), 7);

        if ($slug !== '') {
            $okChars = (bool) preg_match('/^[a-z0-9-]+$/', $slug);
            $slugWords = count(array_filter(explode('-', $slug)));
            $this->add('slug', $okChars && $slugWords <= 7 && strlen($slug) <= 70 ? self::GOOD : self::WARN,
                ! $okChars ? 'الرابط لازم يكون حروف إنجليزي صغيرة وأرقام وشرطة بس.' :
                ($slugWords > 7 ? 'الرابط طويل. خليه 3 لـ 6 كلمات.' : 'الرابط قصير ونضيف.'), 4);
        }

        // ---------------- المحتوى
        $minWords = match ($type) { 'job' => 250, 'post' => 800, default => 300 };
        $this->add('length', $wordCount >= $minWords ? self::GOOD : ($wordCount >= $minWords / 2 ? self::WARN : self::BAD),
            $wordCount >= $minWords ? "طول المحتوى كويس ({$wordCount} كلمة)." :
            "المحتوى {$wordCount} كلمة. الأفضل {$minWords} كلمة على الأقل ل".($type === 'job' ? 'لوظيفة' : 'لمقال').'.', 10);

        $h2Count = count($this->headings($html));
        $needH = $type === 'post' ? 3 : 2;
        $this->add('headings', $h2Count >= $needH ? self::GOOD : ($h2Count > 0 ? self::WARN : self::BAD),
            $h2Count >= $needH ? "فيه {$h2Count} عناوين فرعية." : "قسّم المحتوى بعناوين فرعية (H2)، محتاج {$needH} على الأقل.", 5);

        [$internal, $external] = $this->links($html);
        $needInternal = $type === 'post' ? 3 : 2;
        $this->add('internal_links', $internal >= $needInternal ? self::GOOD : ($internal > 0 ? self::WARN : self::BAD),
            $internal >= $needInternal ? "فيه {$internal} روابط داخلية." : "حط {$needInternal} روابط داخلية على الأقل لصفحات تانية في وظفنا (استخدم الاقتراحات تحت).", 8);
        if ($type === 'post') {
            $this->add('external_links', $external > 0 ? self::GOOD : self::WARN,
                $external > 0 ? 'فيه رابط لمصدر خارجي.' : 'حط رابط لمصدر رسمي (زي وزارة الموارد البشرية) عشان المصداقية.', 3);
        }

        [$images, $noAlt] = $this->images($html);
        if ($images > 0) {
            $this->add('alt', $noAlt === 0 ? self::GOOD : self::WARN,
                $noAlt === 0 ? 'كل الصور ليها نص بديل (alt).' : "{$noAlt} صورة من غير نص بديل (alt).", 3);
        }

        [$longSentences, $longParas] = $this->readability($html);
        $this->add('readability', $longSentences === 0 && $longParas === 0 ? self::GOOD : self::WARN,
            $longSentences === 0 && $longParas === 0 ? 'الجمل والفقرات سهلة القراءة.' :
            trim(($longSentences ? "{$longSentences} جملة أطول من 30 كلمة. " : '').($longParas ? "{$longParas} فقرة أطول من 120 كلمة. " : '').'قسّمهم.'), 4);

        // ---------------- خاص بالوظيفة (Google for Jobs)
        if ($type === 'job') {
            $hasSalary = ! empty($in['salary_min']) || ! empty($in['salary_max']);
            $this->add('job_salary', $hasSalary ? self::GOOD : (! empty($in['salary_text']) ? self::WARN : self::BAD),
                $hasSalary ? 'الراتب مكتوب بالأرقام (Google for Jobs بيفضّله).' : 'اكتب الراتب بالأرقام لو معروف. الوظائف اللي فيها راتب بتظهر أعلى في Google for Jobs.', 8);
            $this->add('job_location', ! empty($in['location_id']) ? self::GOOD : (! empty($in['country_id']) ? self::WARN : self::BAD),
                ! empty($in['location_id']) ? 'المدينة محددة.' : 'حدد المدينة، مش الدولة بس.', 6);
            $cityName = ! empty($in['location_id']) ? Location::find($in['location_id'])?->name : null;
            if ($cityName) {
                $this->add('job_city_title', $this->has($title, $cityName) ? self::GOOD : self::WARN,
                    $this->has($title, $cityName) ? 'اسم المدينة في العنوان.' : "حط \"{$cityName}\" في عنوان الوظيفة، الناس بتدور بالمدينة.", 4);
            }
            $this->add('job_company', ! empty($in['company_id']) ? self::GOOD : self::WARN,
                ! empty($in['company_id']) ? 'الشركة محددة.' : 'اختار الشركة. من غيرها الوظيفة هتظهر باسم وظفنا.', 5);
            $this->add('job_category', ! empty($in['category_id']) ? self::GOOD : self::BAD,
                ! empty($in['category_id']) ? 'التخصص محدد.' : 'اختار التخصص عشان الوظيفة تظهر في صفحات التخصصات.', 4);
            $hasApply = ! empty($in['apply_url']) || ! empty($in['apply_email']) || ! empty($in['apply_whatsapp']);
            $this->add('job_apply', $hasApply ? self::GOOD : self::BAD,
                $hasApply ? 'طريقة التقديم موجودة.' : 'حط طريقة تقديم (واتساب أو إيميل أو رابط).', 8);
            $this->add('job_expiry', ! empty($in['expires_at']) ? self::GOOD : self::WARN,
                ! empty($in['expires_at']) ? 'تاريخ الانتهاء محدد.' : 'مفيش تاريخ انتهاء، هنعتبرها 30 يوم من النشر.', 3);
        }

        if ($type === 'post' && $wordCount >= 600) {
            $faq = \App\Support\Prose::faq($html);
            $this->add('faq', count($faq) >= 2 ? self::GOOD : self::WARN,
                count($faq) >= 2 ? 'فيه قسم أسئلة شائعة ('.count($faq).' سؤال)، هيظهر في جوجل كـ FAQ.' :
                'ضيف قسم «الأسئلة الشائعة» في آخر المقال: عنوان H2 وتحته كل سؤال H3 وبعده الإجابة. بياخد مساحة أكبر في جوجل (شوف الأسئلة المقترحة تحت).', 4);
        }

        // ---------------- GEO: علشان الذكاء الاصطناعي يقتبس من الصفحة
        if ($type === 'post') {
            $ex = trim(strip_tags((string) ($in['excerpt'] ?? '')));
            $exLen = mb_strlen($ex);
            $this->add('geo_summary', $exLen >= 80 && $exLen <= 350 ? self::GOOD : self::WARN,
                $exLen === 0 ? 'اكتب «الخلاصة» (المقتطف): جملتين فيهم الإجابة المباشرة. بتظهر أول المقالة، والذكاء الاصطناعي بيقتبسها حرفيًا.' :
                ($exLen < 80 ? 'الخلاصة قصيرة. خليها جملتين فيهم الإجابة المباشرة (80 لـ 350 حرف).' :
                ($exLen > 350 ? 'الخلاصة طويلة. اختصرها لجملتين (أقل من 350 حرف).' : 'فيه خلاصة في أول المقالة، والذكاء الاصطناعي هيقدر يقتبسها.')), 4);
            preg_match_all('/\d[\d,.]*/u', $this->normalize($text), $nums);
            $facts = count($nums[0]);
            $this->add('geo_facts', $facts >= 3 ? self::GOOD : self::WARN,
                $facts >= 3 ? "فيه أرقام وحقايق ({$facts}). الذكاء الاصطناعي بيفضّل المحتوى اللي فيه أرقام." :
                'ضيف أرقام محددة (رواتب، مواعيد، نسب، أعداد) مع مصدرها. ChatGPT وجوجل بيقتبسوا المحتوى اللي فيه أرقام أكتر.', 3);
        }

        $broken = $this->brokenLinks($html);
        if ($broken) {
            $this->add('broken_links', self::BAD, count($broken).' رابط مكسور في المحتوى: '.implode('، ', array_slice($broken, 0, 3)).'. صلّحه أو امسحه.', 5);
        }

        if ($type === 'post') {
            $this->add('cover', ! empty($in['cover']) ? self::GOOD : self::WARN,
                ! empty($in['cover']) ? 'فيه صورة بارزة.' : 'حط صورة بارزة للمقال (بتظهر في جوجل والسوشيال).', 3);
        }

        return [
            'score' => $this->score(),
            'checks' => $this->sorted(),
            'preview' => [
                'title' => Str::limit($seoTitle.' | '.config('wazafna.name'), 65),
                'url' => $this->previewUrl($type, $slug),
                'description' => Str::limit($effectiveDesc, 158),
            ],
            'stats' => [
                'words' => $wordCount, 'internal_links' => $internal, 'external_links' => $external,
                'images' => $images, 'headings' => $h2Count,
            ],
        ];
    }

    /** الروابط اللي فحص اللينكات لقاها مكسورة (جدول link_checks) */
    private function brokenLinks(string $html): array
    {
        $urls = array_values(array_unique(array_filter(array_map([\App\Support\LinkChecker::class, 'absolute'], $this->hrefs($html)))));
        if (! $urls) return [];

        return \Illuminate\Support\Facades\DB::table('link_checks')->whereIn('hash', array_map('md5', $urls))->where('broken', true)->pluck('url')
            ->map(fn ($u) => urldecode(preg_replace('#^https?://(www\.)?#', '', $u)))->all();
    }

    /** اقتراحات روابط داخلية من الكلمة المفتاحية والعنوان */
    public function linkSuggestions(string $kw, string $title, string $html = '', ?int $excludeId = null, string $type = 'post'): array
    {
        $terms = collect($this->words($this->normalize($kw.' '.$title)))
            ->map(fn ($w) => $this->stripAl($w))
            ->filter(fn ($w) => mb_strlen($w) >= 3 && ! in_array($w, ['وظيفه', 'وظايف', 'وظائف', 'مطلوب', 'السعوديه', 'سعوديه', 'لشركه', 'شركه'], true))
            ->unique()->take(6)->values();
        if ($terms->isEmpty()) {
            return [];
        }
        [$existing] = [collect($this->hrefs($html))->map(fn ($h) => rtrim(parse_url($h, PHP_URL_PATH) ?? $h, '/'))];
        $out = collect();

        foreach (Location::all() as $l) {
            if ($terms->contains(fn ($t) => str_contains($this->normalize($l->name), $t))) {
                $out->push(['type' => 'مدينة', 'title' => "وظائف {$l->name}", 'url' => route('jobs.place', $l->slug)]);
            }
        }
        foreach (Category::all() as $c) {
            if ($terms->contains(fn ($t) => str_contains($this->normalize($c->name), $t))) {
                $out->push(['type' => 'تخصص', 'title' => "وظائف {$c->name}", 'url' => route('jobs.field', $c->slug)]);
            }
        }
        $like = fn ($q, $col) => $q->where(function ($w) use ($terms, $col) {
            foreach ($terms as $t) {
                $w->orWhere($col, 'like', '%'.$t.'%');
            }
        });
        $like(JobListing::open()->with(['location', 'country']), 'title')
            ->when($type === 'job' && $excludeId, fn ($q) => $q->whereKeyNot($excludeId))
            ->latest('published_at')->take(6)->get()
            ->each(fn ($j) => $out->push(['type' => 'وظيفة', 'title' => $j->title, 'url' => $j->url()]));
        $like(Post::published(), 'title')
            ->when($type === 'post' && $excludeId, fn ($q) => $q->whereKeyNot($excludeId))
            ->take(5)->get()
            ->each(fn ($p) => $out->push(['type' => 'مقال', 'title' => $p->title, 'url' => $p->url()]));
        $like(Company::query(), 'name')->take(3)->get()
            ->each(fn ($c) => $out->push(['type' => 'شركة', 'title' => "وظائف {$c->name}", 'url' => $c->url()]));

        return $out->unique('url')->take(12)->map(fn ($s) => $s + [
            'linked' => $existing->contains(rtrim(parse_url($s['url'], PHP_URL_PATH), '/')),
        ])->values()->all();
    }

    // ------------------------------------------------------------ أدوات العربي

    /** يوحّد النص العربي عشان المقارنة: تشكيل، همزات، تاء مربوطة، ياء، أرقام */
    public function normalize(string $s): string
    {
        $s = mb_strtolower($s);
        $s = preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{0640}]/u', '', $s);
        $s = strtr($s, ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ٱ' => 'ا', 'ة' => 'ه', 'ى' => 'ي', 'ؤ' => 'و', 'ئ' => 'ي',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9']);
        $s = preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $s);

        return trim(preg_replace('/\s+/u', ' ', $s));
    }

    private function stripAl(string $w): string
    {
        foreach (['وال', 'بال', 'لل', 'ال', 'فال', 'كال'] as $p) {
            if (str_starts_with($w, $p) && mb_strlen($w) - mb_strlen($p) >= 2) {
                return mb_substr($w, mb_strlen($p));
            }
        }

        return $w;
    }

    /** جموع التكسير الشائعة في الوظايف ← المفرد (بعد التوحيد) */
    private const LEMMAS = [
        'وظايف' => 'وظيفه', 'وظيفه' => 'وظيفه', 'رواتب' => 'راتب', 'شركات' => 'شركه', 'اعمال' => 'عمل',
        'مدن' => 'مدينه', 'دول' => 'دوله', 'مهن' => 'مهنه', 'فرص' => 'فرصه', 'شروط' => 'شرط', 'طرق' => 'طريقه',
        'مستندات' => 'مستند', 'اوراق' => 'ورقه', 'عقود' => 'عقد', 'اجازات' => 'اجازه', 'مكافات' => 'مكافاه',
        'موظفين' => 'موظف', 'موظفون' => 'موظف', 'موظفات' => 'موظف', 'عمال' => 'عامل', 'مدرسين' => 'مدرس',
    ];

    /** صيغ الكلمة الواحدة تتحسب كلمة واحدة: وظائف = وظايف = وظيفة، مهندسين = مهندس */
    private function lemma(string $w): string
    {
        $w = $this->stripAl($w);
        if (isset(self::LEMMAS[$w])) return self::LEMMAS[$w];
        if (mb_strlen($w) >= 6) {
            foreach (['ين', 'ون', 'ات'] as $suf) {
                if (str_ends_with($w, $suf)) return mb_substr($w, 0, -2);
            }
        }
        if (mb_strlen($w) >= 5 && str_ends_with($w, 'ه')) return mb_substr($w, 0, -1);

        return $w;
    }

    /** نسخة مقارنة: موحّدة ومن غير "ال" وكل كلمة على صيغتها الأساسية */
    private function canon(string $s): string
    {
        return ' '.implode(' ', array_map(fn ($w) => $this->lemma($w), $this->words($this->normalize($s)))).' ';
    }

    /** للاستخدام برا المحلل: الجملة موجودة في نص/HTML بعد توحيد الصيغ؟ */
    public function contains(string $html, string $needle): bool
    {
        return $this->has($this->plainText($html), $needle);
    }

    private function has(string $haystack, string $needle): bool
    {
        $n = trim($this->canon($needle));

        return $n !== '' && str_contains($this->canon($haystack), ' '.$n.' ');
    }

    private function hasAnyWord(string $haystack, string $needle): bool
    {
        $h = $this->canon($haystack);
        foreach ($this->words(trim($this->canon($needle))) as $w) {
            if (mb_strlen($w) >= 3 && str_contains($h, ' '.$w.' ')) {
                return true;
            }
        }

        return false;
    }

    /** مكان الكلمة في النص من 0 لـ 1 */
    private function position(string $haystack, string $needle): float
    {
        $h = $this->canon($haystack);
        $pos = mb_strpos($h, ' '.trim($this->canon($needle)).' ');

        return $pos === false ? 1.0 : $pos / max(1, mb_strlen($h));
    }

    private function countOccurrences(string $haystack, string $needle): int
    {
        $n = trim($this->canon($needle));

        return $n === '' ? 0 : substr_count($this->canon($haystack), ' '.$n.' ');
    }

    /** @return string[] */
    private function words(string $s): array
    {
        return array_values(array_filter(preg_split('/\s+/u', trim($s)) ?: [], fn ($w) => $w !== ''));
    }

    private function plainText(string $html): string
    {
        $html = preg_replace('#<(script|style)[^>]*>.*?</\1>#si', ' ', $html);
        $html = preg_replace('#</(p|h[1-6]|li|div|br)>#i', "$0\n", $html);

        return trim(html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    /** @return string[] */
    private function headings(string $html): array
    {
        preg_match_all('#<h[23][^>]*>(.*?)</h[23]>#si', $html, $m);

        return array_map(fn ($h) => trim(strip_tags($h)), $m[1]);
    }

    /** @return string[] */
    private function hrefs(string $html): array
    {
        preg_match_all('#<a\s[^>]*href=["\']([^"\']+)["\']#i', $html, $m);

        return $m[1];
    }

    /** @return array{0:int,1:int} داخلي، خارجي */
    private function links(string $html): array
    {
        $host = parse_url(config('app.url'), PHP_URL_HOST);
        $internal = $external = 0;
        foreach ($this->hrefs($html) as $href) {
            if (str_starts_with($href, '#') || str_starts_with($href, 'mailto:') || str_starts_with($href, 'tel:')) {
                continue;
            }
            $h = parse_url($href, PHP_URL_HOST);
            if (! $h || $h === $host || $h === 'wazafna.com' || $h === 'www.wazafna.com') {
                $internal++;
            } elseif (! str_contains($h, 'wa.me') && ! str_contains($h, 'whatsapp')) {
                $external++;
            }
        }

        return [$internal, $external];
    }

    /** @return array{0:int,1:int} كل الصور، صور من غير alt */
    private function images(string $html): array
    {
        preg_match_all('#<img\b[^>]*>#i', $html, $m);
        $noAlt = collect($m[0])->filter(fn ($img) => ! preg_match('#\balt=["\'][^"\']+["\']#i', $img))->count();

        return [count($m[0]), $noAlt];
    }

    /** @return array{0:int,1:int} جمل طويلة، فقرات طويلة */
    private function readability(string $html): array
    {
        preg_match_all('#<p[^>]*>(.*?)</p>#si', $html, $m);
        $paras = $m[1] ?: [$this->plainText($html)];
        $longParas = 0;
        $longSentences = 0;
        foreach ($paras as $p) {
            $t = $this->plainText($p);
            if (count($this->words($t)) > 120) {
                $longParas++;
            }
            foreach (preg_split('/[.!؟?؛\n]+/u', $t) as $sentence) {
                if (count($this->words($sentence)) > 30) {
                    $longSentences++;
                }
            }
        }

        return [$longSentences, $longParas];
    }

    private function duplicateKeyword(string $kw, string $type, $id): ?string
    {
        $n = $this->normalize($kw);
        $sources = [JobListing::class => 'job', Post::class => 'post', Page::class => 'page', Company::class => 'company'];
        foreach ($sources as $model => $t) {
            if (! in_array('focus_keyword', (new $model)->getConnection()->getSchemaBuilder()->getColumnListing((new $model)->getTable()), true)) {
                continue;
            }
            $hit = $model::query()->whereNotNull('focus_keyword')
                ->when($t === $type && $id, fn ($q) => $q->whereKeyNot($id))
                ->get(['id', 'focus_keyword', $model === Company::class ? 'name' : 'title'])
                ->first(fn ($r) => $this->normalize((string) $r->focus_keyword) === $n);
            if ($hit) {
                return $hit->title ?? $hit->name;
            }
        }

        return null;
    }

    private function previewUrl(string $type, string $slug): string
    {
        $base = rtrim(config('app.url'), '/');

        return match ($type) {
            'job' => $base.'/jobs/…/'.($slug ?: 'job').'-…',
            'post' => $base.'/blog/'.($slug ?: '…'),
            'company' => $base.'/companies/'.($slug ?: '…'),
            default => $base.'/'.($slug ?: '…'),
        };
    }

    private function add(string $key, string $status, string $message, int $weight): void
    {
        $this->checks[] = compact('key', 'status', 'message', 'weight');
    }

    private function score(): int
    {
        $total = array_sum(array_column($this->checks, 'weight'));
        $got = 0;
        foreach ($this->checks as $c) {
            $got += $c['weight'] * ['good' => 1, 'warn' => 0.5, 'bad' => 0][$c['status']];
        }

        return $total ? (int) round($got / $total * 100) : 0;
    }

    private function sorted(): array
    {
        $order = ['bad' => 0, 'warn' => 1, 'good' => 2];
        $c = $this->checks;
        usort($c, fn ($a, $b) => [$order[$a['status']], -$a['weight']] <=> [$order[$b['status']], -$b['weight']]);

        return $c;
    }
}
