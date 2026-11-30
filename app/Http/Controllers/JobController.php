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

    /** /jobs : كل الوظائف + البحث */
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $slug = fn ($k) => preg_match('/^[a-z0-9-]+$/', (string) $request->query($k, '')) ? (string) $request->query($k) : '';
        // المدينة أدق من الدولة؛ و place متساب للروابط القديمة
        $place = $slug('city') ?: $slug('place') ?: $slug('country');
        [$location, $country] = $place !== '' ? $this->resolvePlace($place) : [null, null];
        $where = $location?->name ?? $country?->name;

        $jobs = JobListing::open()->with(self::WITH)
            ->when($place !== '', fn ($w) => $this->scopePlace($w, $location, $country))
            ->when($q !== '', fn ($w) => $w->where(fn ($s) => $s->where('title', 'like', "%{$q}%")
                ->orWhereHas('company', fn ($c) => $c->where('name', 'like', "%{$q}%"))))
            ->orderByDesc('featured')->latest('published_at')
            ->paginate(config('wazafna.per_page'))->withQueryString();

        $heading = match (true) {
            $q !== '' => "نتائج البحث عن: {$q}".($where ? " في {$where}" : ''),
            $where !== null => "وظائف {$where}",
            default => 'أحدث الوظائف في السعودية والخليج ومصر',
        };

        return view('jobs.index', [
            'jobs' => $jobs,
            'heading' => $heading,
            'intro' => null,
            'seoTitle' => $q !== '' ? "وظائف {$q}" : ($where ? "وظائف {$where}" : 'أحدث الوظائف في السعودية والخليج ومصر اليوم'),
            'seoDescription' => config('wazafna.description'),
            'noindex' => $q !== '' || $place !== '' || $jobs->currentPage() > 1,
            // نتيجة البحث بالمكان بس ليها صفحة أصلية
            'canonical' => $place !== '' && $q === '' ? route('jobs.place', $place) : route('jobs.index'),
            'crumbs' => [['الرئيسية', url('/')], ['الوظائف', route('jobs.index')]],
            'alertFor' => ['location_id' => $location?->id, 'country_id' => $country?->id, 'label' => $where ? "وظائف {$where} الجديدة" : 'الوظايف الجديدة'],
            'sel' => ['country' => $country?->slug, 'city' => $location?->slug],
        ]);
    }

    /** /jobs/{place} : وظائف مدينة أو دولة */
    public function place(string $place)
    {
        [$location, $country] = $this->resolvePlace($place);
        $jobs = $this->scopePlace(JobListing::open()->with(self::WITH), $location, $country)
            ->orderByDesc('featured')->latest('published_at')
            ->paginate(config('wazafna.per_page'));

        $name = $location?->name ?? $country->name;

        return view('jobs.index', [
            'jobs' => $jobs,
            'heading' => "وظائف {$name}",
            'intro' => $location?->intro,
            'seoTitle' => $location?->seo_title ?: "وظائف {$name} اليوم ".now()->year.' | جميع التخصصات',
            'seoDescription' => $location?->seo_description ?: "أحدث وظائف {$name} من شركات موثقة، محدثة يوميًا. فلتر حسب التخصص وقدّم مجانًا على وظفنا.",
            'noindex' => $jobs->total() === 0 || $jobs->currentPage() > 1,
            'canonical' => route('jobs.place', $place),
            'crumbs' => [['الرئيسية', url('/')], ['الوظائف', route('jobs.index')], ["وظائف {$name}", route('jobs.place', $place)]],
            'fields' => Category::whereHas('jobs', fn ($w) => $this->scopePlace($w->open(), $location, $country))->get(),
            'place' => $place,
            'alertFor' => ['location_id' => $location?->id, 'country_id' => $country->id, 'label' => "وظائف {$name} الجديدة"],
            'sel' => ['country' => $country->slug, 'city' => $location?->slug],
        ]);
    }

    /** /jobs/{place}/{field} : مثلًا وظائف التعليم في الرياض */
    public function placeField(string $place, string $field)
    {
        [$location, $country] = $this->resolvePlace($place);
        $category = Category::where('slug', $field)->firstOrFail();
        $jobs = $this->scopePlace(JobListing::open()->with(self::WITH)->where('category_id', $category->id), $location, $country)
            ->latest('published_at')->paginate(config('wazafna.per_page'));

        $name = $location?->name ?? $country->name;

        return view('jobs.index', [
            'jobs' => $jobs,
            'heading' => "وظائف {$category->name} في {$name}",
            'intro' => null,
            'seoTitle' => "وظائف {$category->name} في {$name} ".now()->year,
            'seoDescription' => "كل وظائف {$category->name} المتاحة في {$name} اليوم من شركات موثقة. قدّم مجانًا على وظفنا.",
            // صفحة فاضية مش بتتفهرس عشان جوجل مايعتبرهاش محتوى ضعيف
            'noindex' => $jobs->total() === 0 || $jobs->currentPage() > 1,
            'canonical' => route('jobs.place.field', [$place, $field]),
            'crumbs' => [['الرئيسية', url('/')], ["وظائف {$name}", route('jobs.place', $place)],
                [$category->name, route('jobs.place.field', [$place, $field])]],
            'alertFor' => ['location_id' => $location?->id, 'country_id' => $country->id, 'category_id' => $category->id, 'label' => "وظائف {$category->name} في {$name}"],
        ]);
    }

    /** /field/{field} : تخصص في كل الدول */
    public function field(string $field)
    {
        $category = Category::where('slug', $field)->firstOrFail();
        $jobs = JobListing::open()->with(self::WITH)->where('category_id', $category->id)
            ->latest('published_at')->paginate(config('wazafna.per_page'));

        return view('jobs.index', [
            'jobs' => $jobs,
            'heading' => "وظائف {$category->name}",
            'intro' => $category->intro,
            'seoTitle' => $category->seo_title ?: "وظائف {$category->name} في السعودية والخليج ومصر ".now()->year,
            'seoDescription' => $category->seo_description ?: "أحدث وظائف {$category->name} في السعودية ودول الخليج ومصر، محدثة يوميًا من شركات موثقة.",
            'noindex' => $jobs->total() === 0 || $jobs->currentPage() > 1,
            'canonical' => route('jobs.field', $field),
            'crumbs' => [['الرئيسية', url('/')], ['الوظائف', route('jobs.index')], ["وظائف {$category->name}", route('jobs.field', $field)]],
            'alertFor' => ['category_id' => $category->id, 'label' => "وظائف {$category->name} الجديدة"],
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

        return view('jobs.show', [
            'job' => $listing,
            'similar' => $similar,
            'crumbs' => $crumbs,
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
