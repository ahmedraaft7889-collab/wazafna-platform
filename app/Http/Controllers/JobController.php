<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Country;
use App\Models\JobListing;
use App\Models\Location;
use App\Support\Seo;
use Illuminate\Http\Request;

class JobController extends Controller
{
    private const WITH = ['company', 'location', 'country', 'category'];

    /** /jobs : كل الوظائف + البحث بالكلمة والدولة والمدينة */
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $slug = fn ($k) => preg_match('/^[a-z0-9-]+$/', (string) $request->query($k, '')) ? (string) $request->query($k) : '';
        // المدينة أدق من الدولة؛ و place متساب للروابط القديمة
        $place = $slug('city') ?: $slug('place') ?: $slug('country');
        [$location, $country] = $place !== '' ? $this->resolvePlace($place) : [null, null];
        $where = $location?->name ?? $country?->name;

        $heading = match (true) {
            $q !== '' => "نتائج البحث عن: {$q}".($where ? " في {$where}" : ''),
            $where !== null => "وظائف {$where}",
            default => 'وظائف في السعودية والخليج ومصر',
        };

        return $this->listing($request, $location, $country, null, [
            'heading' => $heading,
            'hl' => $q !== '' ? $q : ($where ?? 'السعودية والخليج ومصر'),
            'intro' => null,
            'seoTitle' => $q !== '' ? "وظائف {$q}" : ($where ? "وظائف {$where}" : 'أحدث الوظائف في السعودية والخليج ومصر اليوم'),
            'seoDescription' => 'كل الوظائف المتاحة اليوم في السعودية والإمارات والكويت وقطر والبحرين وعُمان ومصر '.now()->year.'، بالشروط والمرتب وطريقة التقديم. فلتر حسب الدولة والتخصص وقدّم مجانًا على وظفنا.',
            'noindex' => $q !== '' || $place !== '',
            // نتيجة البحث بالمكان بس ليها صفحة أصلية
            'canonical' => $place !== '' && $q === '' ? route('jobs.place', $place) : route('jobs.index'),
            'crumbs' => [['الرئيسية', url('/')], ['كل الوظائف', route('jobs.index')]],
            'alertFor' => ['location_id' => $location?->id, 'country_id' => $country?->id, 'label' => $where ? "وظائف {$where} الجديدة" : 'الوظايف الجديدة'],
            'sel' => ['country' => $country?->slug, 'city' => $location?->slug, 'q' => $q],
            'action' => route('jobs.index'),
            'chipUrl' => fn ($c) => route('jobs.index', array_filter(['country' => $c, 'q' => $q])),
            'allUrl' => route('jobs.index', array_filter(['q' => $q])),
        ]);
    }

    /** /jobs/{place} : وظائف مدينة أو دولة */
    public function place(Request $request, string $place)
    {
        [$location, $country] = $this->resolvePlace($place);
        $name = $location?->name ?? $country->name;

        return $this->listing($request, $location, $country, null, [
            'heading' => "وظائف {$name}",
            'hl' => $name,
            'intro' => $location?->intro,
            'customSeoTitle' => $location?->seo_title,
            'seoTitle' => $location?->seo_title ?: "وظائف {$name} اليوم ".now()->year.' | جميع التخصصات',
            'seoDescription' => $location?->seo_description ?: "أحدث وظائف {$name} اليوم ".now()->year." من شركات موثقة في كل التخصصات، بالشروط والمرتب وطريقة التقديم. محدثة يوميًا، فلتر حسب التخصص وقدّم مجانًا على وظفنا.",
            'canonical' => route('jobs.place', $place),
            'crumbs' => [['الرئيسية', url('/')], ['كل الوظائف', route('jobs.index')], ["وظائف {$name}", route('jobs.place', $place)]],
            'alertFor' => ['location_id' => $location?->id, 'country_id' => $country->id, 'label' => "وظائف {$name} الجديدة"],
            'sel' => ['country' => $country->slug, 'city' => $location?->slug],
            'action' => route('jobs.place', $place),
            'chipUrl' => fn ($c) => route('jobs.place', $c),
            'allUrl' => route('jobs.index'),
        ]);
    }

    /** /jobs/{place}/{field} : مثلًا وظائف التعليم في الرياض */
    public function placeField(Request $request, string $place, string $field)
    {
        [$location, $country] = $this->resolvePlace($place);
        $category = Category::where('slug', $field)->firstOrFail();
        $name = $location?->name ?? $country->name;

        return $this->listing($request, $location, $country, $category, [
            'heading' => "وظائف {$category->name} في {$name}",
            'hl' => $name,
            'intro' => null,
            'seoTitle' => "وظائف {$category->name} في {$name} ".now()->year,
            'seoDescription' => "كل وظائف {$category->name} المتاحة في {$name} اليوم ".now()->year." من شركات موثقة، بالشروط والمرتب وطريقة التقديم. محدثة يوميًا، وقدّم مجانًا على وظفنا.",
            'canonical' => route('jobs.place.field', [$place, $field]),
            'crumbs' => [['الرئيسية', url('/')], ["وظائف {$name}", route('jobs.place', $place)],
                [$category->name, route('jobs.place.field', [$place, $field])]],
            'alertFor' => ['location_id' => $location?->id, 'country_id' => $country->id, 'category_id' => $category->id, 'label' => "وظائف {$category->name} في {$name}"],
            'showSearch' => false,
            'action' => route('jobs.place.field', [$place, $field]),
            'chipUrl' => fn ($c) => route('jobs.place.field', [$c, $field]),
            'allUrl' => route('jobs.field', $field),
        ]);
    }

    /** /field/{field} : تخصص في كل الدول */
    public function field(Request $request, string $field)
    {
        $category = Category::where('slug', $field)->firstOrFail();

        return $this->listing($request, null, null, $category, [
            'heading' => "وظائف {$category->name}",
            'hl' => $category->name,
            'intro' => $category->intro,
            'customSeoTitle' => $category->seo_title,
            'seoTitle' => $category->seo_title ?: "وظائف {$category->name} في السعودية والخليج ومصر ".now()->year,
            'seoDescription' => $category->seo_description ?: "أحدث وظائف {$category->name} في السعودية ودول الخليج ومصر ".now()->year." من شركات موثقة، بالشروط والمرتب وطريقة التقديم. محدثة يوميًا، وقدّم مجانًا على وظفنا.",
            'canonical' => route('jobs.field', $field),
            'crumbs' => [['الرئيسية', url('/')], ['كل الوظائف', route('jobs.index')], ["وظائف {$category->name}", route('jobs.field', $field)]],
            'alertFor' => ['category_id' => $category->id, 'label' => "وظائف {$category->name} الجديدة"],
            // صفحة التخصص من غير خانة بحث (طلب أحمد)
            'showSearch' => false,
            'action' => route('jobs.field', $field),
            'chipUrl' => fn ($c) => route('jobs.place.field', [$c, $field]),
            'allUrl' => route('jobs.field', $field),
        ]);
    }

    /**
     * قايمة وظايف بفلاتر الصفحة الجانبية: التخصص، نوع الدوام، تاريخ النشر، المميزة، والترتيب.
     * عدد كل اختيار بيتحسب مع باقي الفلاتر ما عدا فلتره هو.
     */
    private function listing(Request $request, ?Location $location, ?Country $country, ?Category $category, array $view)
    {
        $q = trim((string) $request->query('q', ''));
        $fieldSlugs = array_values(array_filter((array) $request->query('field', []), fn ($v) => is_string($v) && preg_match('/^[a-z0-9-]+$/', $v)));
        $types = array_values(array_intersect((array) $request->query('type', []), array_keys(JobListing::TYPES)));
        $days = in_array((int) $request->query('days'), [1, 3, 7, 30], true) ? (int) $request->query('days') : 0;
        $featured = $request->boolean('featured');
        $sort = $request->query('sort') === 'salary' ? 'salary' : 'latest';
        $fieldIds = $fieldSlugs ? Category::whereIn('slug', $fieldSlugs)->pluck('id') : collect();

        $terms = $q !== '' ? \App\Support\ArabicSearch::variants($q) : [];
        $base = fn () => JobListing::open()
            ->when($location || $country, fn ($w) => $this->scopePlace($w, $location, $country))
            ->when($category, fn ($w) => $w->inCategory([$category->id]))
            // البحث في العنوان والتخصص والشركة والوصف مع توحيد الهمزات/التاء المربوطة ومرادفات المسميات
            ->when($terms !== [], fn ($w) => $w->where(function ($s) use ($terms) {
                foreach ($terms as $term) {
                    $like = "%{$term}%";
                    $s->orWhere('title', 'like', $like)
                        ->orWhereHas('categories', fn ($c) => $c->where('name', 'like', $like))
                        ->orWhereHas('company', fn ($c) => $c->where('name', 'like', $like))
                        ->orWhere('description', 'like', $like);
                }
            }));
        $apply = fn ($w, ?string $except = null) => $w
            ->when($except !== 'field' && $fieldIds->isNotEmpty(), fn ($x) => $x->inCategory($fieldIds))
            ->when($except !== 'type' && $types, fn ($x) => $x->whereIn('employment_type', $types))
            ->when($days, fn ($x) => $x->where('published_at', '>=', now()->subDays($days)))
            ->when($featured, fn ($x) => $x->where('featured', true));

        $jobs = $apply($base())->with(self::WITH)
            ->when($sort === 'salary', fn ($x) => $x->orderByRaw('salary_max is null')->orderByDesc('salary_max'))
            // اللي الكلمة في عنوانها الأول
            ->when($q !== '', fn ($x) => $x->orderByRaw('title like ? desc', ["%{$q}%"]))
            ->orderByDesc('featured')->latest('published_at')
            ->paginate(config('wazafna.per_page'))->withQueryString();

        $fieldCounts = $category ? collect() : \Illuminate\Support\Facades\DB::table('category_job_listing')
            ->whereIn('job_listing_id', $apply($base(), 'field')->select('job_listings.id'))
            ->selectRaw('category_id, count(*) as n')->groupBy('category_id')->pluck('n', 'category_id');
        $facetFields = Category::whereIn('id', $fieldCounts->keys())->get(['id', 'name', 'slug'])
            ->map(fn ($c) => ['slug' => $c->slug, 'name' => $c->name, 'n' => (int) $fieldCounts[$c->id]])
            ->sortByDesc('n')->values();
        $typeCounts = $apply($base(), 'type')->selectRaw('employment_type, count(*) as n')->groupBy('employment_type')->pluck('n', 'employment_type');

        $countryCounts = JobListing::open()->when($category, fn ($w) => $w->inCategory([$category->id]))
            ->selectRaw('country_id, count(*) as n')->groupBy('country_id')->pluck('n', 'country_id');
        $chipUrl = $view['chipUrl'];
        $chips = Country::where('active', true)->orderBy('sort')->get()
            ->map(fn ($c) => ['name' => $c->name, 'slug' => $c->slug, 'code' => $c->code, 'n' => (int) ($countryCounts[$c->id] ?? 0),
                'url' => $chipUrl($c->slug), 'on' => $country?->id === $c->id]);
        $latest = $base()->max('published_at');
        $filtered = $fieldIds->isNotEmpty() || $types || $days || $featured || $sort !== 'latest';
        if (empty($view['customSeoTitle']) && ! $filtered && $q === '' && $jobs->total() > 0 && ($location || $country || $category)) {
            $countTxt = '('.number_format($jobs->total()).' وظيفة متاحة)';
            if ($category && ($location || $country)) {
                $view['seoTitle'] = "وظائف {$category->name} في ".($location?->name ?? $country->name).' '.now()->year." {$countTxt}";
            } elseif ($location || $country) {
                $view['seoTitle'] = 'وظائف '.($location?->name ?? $country->name).' اليوم '.now()->year." {$countTxt} | جميع التخصصات";
            } elseif ($category) {
                $view['seoTitle'] = "وظائف {$category->name} ".now()->year.' في الخليج ومصر ('.number_format($jobs->total()).' وظيفة)';
            }
        }
        unset($view['chipUrl'], $view['customSeoTitle']);

        return view('jobs.index', $view + [
            'jobs' => $jobs,
            'noindex' => ($view['noindex'] ?? false) || $filtered || $jobs->total() === 0 || $jobs->currentPage() > 1,
            'showSearch' => $view['showSearch'] ?? true,
            'facetFields' => $facetFields,
            'typeCounts' => $typeCounts,
            'chips' => $chips,
            'allCount' => (int) $countryCounts->sum(),
            'latestAt' => $latest ? \Illuminate\Support\Carbon::parse($latest) : null,
            'f' => ['field' => $fieldSlugs, 'type' => $types, 'days' => $days, 'featured' => $featured, 'sort' => $sort, 'q' => $q],
            'filtered' => $filtered,
            'browseFields' => Category::whereHas('jobs', fn ($j) => $j->open())->withCount(['jobs' => fn ($j) => $j->open()])->orderByDesc('jobs_count')->take(16)->get(),
            'category' => $category,
        ]);
    }

    /** /jobs/{place}/{slug}-{id} */
    public function show(string $place, string $job)
    {
        $id = (int) substr($job, (int) strrpos('-'.$job, '-'));
        $listing = JobListing::published()->with(self::WITH)->find($id);
        if (! $listing) {
            // وظيفة اتمسحت: بتحوّل لوظائف نفس المدينة (لو ليها تحويل)
            return \App\Models\Redirect::responseFor(request()->getPathInfo()) ?? abort(404);
        }

        // الرابط لازم يكون الرابط الأساسي بالظبط، غير كده 301
        if ($place !== $listing->placeSlug() || $job !== $listing->pathSlug()) {
            return redirect()->to($listing->url(), 301);
        }

        JobListing::whereKey($listing->id)->increment('views');

        $similar = JobListing::open()->with(self::WITH)->whereKeyNot($listing->id)
            ->where(fn ($w) => $w->where('category_id', $listing->category_id)->orWhere('location_id', $listing->location_id))
            ->latest('published_at')->take(6)->get();

        $crumbs = [['الرئيسية', url('/')], ['الوظائف', route('jobs.index')]];
        if ($listing->location || $listing->country) {
            $crumbs[] = ['وظائف '.($listing->location?->name ?? $listing->country->name), route('jobs.place', $listing->placeSlug())];
            if ($listing->category) {
                $crumbs[] = [$listing->category->name, route('jobs.place.field', [$listing->placeSlug(), $listing->category->slug])];
            }
        }
        $crumbs[] = [$listing->title, $listing->url()];

        $user = \App\Support\Viewer::user();

        return view('jobs.show', [
            'job' => $listing,
            'similar' => $similar,
            'crumbs' => $crumbs,
            'isSaved' => $user ? $user->hasSavedJob($listing->id) : false,
            'isApplied' => $user ? $user->hasAppliedJob($listing->id) : false,
            'schema' => Seo::graph(Seo::organization(), Seo::breadcrumbs($crumbs), Seo::jobPosting($listing) ?? []),
        ]);
    }

    /** @return array{0:?Location,1:?Country} */
    private function resolvePlace(string $place): array
    {
        $location = Location::with('country')->where('slug', $place)->first();
        if ($location) {
            return [$location, $location->country];
        }
        $country = Country::where('slug', $place)->first();
        abort_unless($country, 404);

        return [null, $country];
    }

    private function scopePlace($query, ?Location $location, ?Country $country)
    {
        return $location
            ? $query->where('location_id', $location->id)
            : $query->where('country_id', $country->id);
    }
}
