<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Company;
use App\Models\Country;
use App\Models\JobListing;
use App\Models\Location;
use App\Models\Page;
use App\Models\Post;
use Illuminate\Support\Facades\Cache;

/** robots.txt و llms.txt وخرائط الموقع */
class SeoFilesController extends Controller
{
    /** مفتوح لمحركات البحث وبوتات الذكاء الاصطناعي (قرار أحمد 29-11-2026) */
    public function robots()
    {
        // نسخة التجربة (new.wazafna.com) ماتتفهرسش عشان جوجل مايشوفهاش نسخة مكررة من الموقع
        if (config('wazafna.staging')) {
            return response("User-agent: *\nDisallow: /\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
        }
        // كل بوت بيقرا المجموعة بتاعته بس، فالممنوعات لازم تتكرر جوه كل مجموعة
        $private = ['Disallow: /admin', 'Disallow: /employer/', 'Disallow: /webhooks/', 'Disallow: /*?q='];
        $lines = ['User-agent: *', 'Allow: /', ...$private, ''];
        foreach (['GPTBot', 'OAI-SearchBot', 'ChatGPT-User', 'ClaudeBot', 'Claude-SearchBot', 'Claude-User', 'PerplexityBot', 'Perplexity-User', 'Google-Extended', 'Applebot-Extended', 'Bingbot', 'DuckAssistBot', 'Amazonbot', 'meta-externalagent', 'MistralAI-User', 'YouBot', 'CCBot'] as $bot) {
            $lines = [...$lines, "User-agent: {$bot}", 'Allow: /', ...$private, ''];
        }
        $lines[] = 'Sitemap: '.url('/sitemap.xml');
        $lines[] = '# ملخص الموقع للذكاء الاصطناعي: '.url('/llms.txt').' و '.url('/llms-full.txt');

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    /** ads.txt لجوجل أدسنس: من غير السطر ده الإعلانات بتتقفل أو أرباحها بتقل */
    public function ads()
    {
        $pub = preg_replace('/^ca-/', '', (string) config('wazafna.adsense_client'));
        abort_unless(str_starts_with($pub, 'pub-'), 404);

        return response("google.com, {$pub}, DIRECT, f08c47fec0942fa0\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    /** RSS لآخر المقالات (مكان /feed بتاع الووردبريس) */
    public function feed()
    {
        $posts = Post::published()->latest('published_at')->take(20)->get();
        $x = fn ($v) => htmlspecialchars((string) $v, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom"><channel>'
            .'<title>'.$x(config('wazafna.name')).'</title><link>'.$x(url('/blog')).'</link><description>'.$x(config('wazafna.description')).'</description>'
            .'<language>ar</language><atom:link href="'.$x(url('/feed')).'" rel="self" type="application/rss+xml"/>';
        foreach ($posts as $p) {
            $xml .= '<item><title>'.$x($p->title).'</title><link>'.$x($p->url()).'</link><guid isPermaLink="true">'.$x($p->url()).'</guid>'
                .'<pubDate>'.optional($p->published_at)->toRssString().'</pubDate><description>'.$x($p->excerpt ?: \Illuminate\Support\Str::limit(strip_tags((string) $p->body), 300)).'</description></item>';
        }

        return response($xml.'</channel></rss>', 200, ['Content-Type' => 'application/rss+xml; charset=UTF-8']);
    }

    /** ملخص للموقع بصيغة llmstxt.org عشان الذكاء الاصطناعي يفهمه ويقترحه */
    public function llms()
    {
        $body = Cache::remember('llms_txt', 3600, function () {
            $lines = ['# '.config('wazafna.name').' (Wazafna)', '',
                '> '.config('wazafna.description'), '',
                'وظفنا موقع وظائف عربي بيجمع الوظائف الحقيقية في السعودية والإمارات والكويت وقطر والبحرين وعُمان ومصر. كل وظيفة فيها المدينة والتخصص وطريقة التقديم، والتقديم مجاني للباحثين عن عمل.', '',
                '## صفحات أساسية', '',
                '- [أحدث الوظائف]('.route('jobs.index').'): كل الوظائف المفتوحة، محدثة يوميًا',
                '- [الشركات]('.route('companies.index').'): صفحة لكل شركة بوظائفها المفتوحة',
                '- [المقالات]('.route('blog.index').'): نصايح السيرة الذاتية والمقابلات وقوانين العمل',
                '- [أرقام سوق العمل]('.route('stats').'): عدد الوظائف المفتوحة حسب الدولة والمدينة والتخصص ومتوسط الرواتب، بيتحدث كل ساعة',
                '- [منشئ السيرة الذاتية]('.route('tools.cv').'): أداة مجانية لإنشاء سيرة ذاتية متوافقة مع ATS وتحميلها PDF',
                '- [حاسبة نهاية الخدمة]('.route('tools.eos').'): حساب مكافأة نهاية الخدمة وفق قانون العمل في السعودية والإمارات ومصر',
                '- [المحتوى الكامل]('.url('/llms-full.txt').'): كل الوظائف المفتوحة والمقالات بنص كامل', '',
                'كل وظيفة ومقالة ليها نسخة Markdown: ضيف .md في آخر الرابط.', '',
                '## الوظائف حسب الدولة', ''];
            foreach (Country::where('active', true)->orderBy('sort')->get() as $c) {
                $lines[] = "- [وظائف {$c->name}](".route('jobs.place', $c->slug).')';
            }
            array_push($lines, '', '## الوظائف حسب المدينة', '');
            foreach (Location::whereHas('jobs', fn ($q) => $q->open())->get() as $l) {
                $lines[] = "- [وظائف {$l->name}](".route('jobs.place', $l->slug).')';
            }
            array_push($lines, '', '## الوظائف حسب التخصص', '');
            foreach (Category::whereHas('jobs', fn ($q) => $q->open())->get() as $cat) {
                $lines[] = "- [وظائف {$cat->name}](".route('jobs.field', $cat->slug).')';
            }
            array_push($lines, '', '## أحدث الوظائف', '');
            foreach (JobListing::open()->with(['company', 'location', 'country'])->latest('published_at')->take(50)->get() as $j) {
                $lines[] = "- [{$j->title}]({$j->url()}): ".implode('، ', array_filter([$j->company?->name, $j->placeLabel()])); // مش trim: بيقص بايتات الحرف العربي
            }

            return implode("\n", $lines)."\n";
        });

        return response($body, 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'public, max-age=1800, s-maxage=3600',
            'ETag' => '"'.md5($body).'"',
        ]);
    }

    public function index()
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        foreach (['jobs', 'places', 'companies', 'posts', 'pages'] as $m) {
            $xml .= '<sitemap><loc>'.e(url("/sitemap-{$m}.xml")).'</loc></sitemap>';
        }

        return response($xml.'</sitemapindex>', 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function section(string $section)
    {
        $urls = match ($section) {
            'jobs' => JobListing::open()->with(['location', 'country'])->latest('published_at')->take(45000)->get()
                ->map(fn ($j) => [$j->url(), $j->updated_at]),
            'places' => collect()
                ->merge(Country::where('active', true)->whereHas('jobs', fn ($q) => $q->open())->get()->map(fn ($c) => [route('jobs.place', $c->slug), null]))
                ->merge(Location::whereHas('jobs', fn ($q) => $q->open())->get()->map(fn ($l) => [route('jobs.place', $l->slug), null]))
                ->merge(Category::whereHas('jobs', fn ($q) => $q->open())->get()->map(fn ($c) => [route('jobs.field', $c->slug), null])),
            'companies' => Company::withCount(['jobs' => fn ($q) => $q->open()])->get()
                ->filter(fn ($c) => $c->isIndexable($c->jobs_count))->map(fn ($c) => [$c->url(), $c->updated_at]),
            'posts' => Post::published()->get()->map(fn ($p) => [$p->url(), $p->updated_at]),
            'pages' => Page::where('status', 'published')->whereNotIn('slug', array_keys(config('wazafna.legacy_pages')))->get()->map(fn ($p) => [$p->url(), $p->updated_at])->prepend([route('tools.eos'), null])->prepend([route('tools.cv'), null])->prepend([route('stats'), now()])->prepend([url('/'), null]),
            default => abort(404),
        };

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        foreach ($urls as [$loc, $mod]) {
            $xml .= '<url><loc>'.e($loc).'</loc>'.($mod ? '<lastmod>'.$mod->toAtomString().'</lastmod>' : '').'</url>';
        }

        return response($xml.'</urlset>', 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
