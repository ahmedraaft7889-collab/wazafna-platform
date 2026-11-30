<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Company;
use App\Models\Country;
use App\Models\JobListing;
use App\Models\Location;
use App\Models\Post;
use App\Support\Seo;

class HomeController extends Controller
{
    public function __invoke(\Illuminate\Http\Request $request)
    {
        // بحث الووردبريس القديم /?s=... (وجوجل عنده روابط ليه)
        if ($request->filled('s')) {
            return redirect()->route('jobs.index', ['q' => (string) $request->input('s')], 301);
        }
        // الروابط المختصرة القديمة /?p=123 و /?page_id=123
        if ($wpId = (int) ($request->query('p') ?: $request->query('page_id'))) {
            $target = \App\Models\Post::where('wp_id', $wpId)->first()?->url()
                ?? \App\Models\JobListing::where('wp_id', $wpId)->first()?->url()
                ?? (($page = \App\Models\Page::where('wp_id', $wpId)->first()) ? url('/'.$page->slug) : null);
            if ($target) {
                return redirect($target, 301);
            }
        }
        $with = ['company', 'location', 'country', 'category'];
        $countries = Country::where('active', true)->withCount(['jobs' => fn ($q) => $q->open()])->orderBy('sort')->get();
        // الدولة اللي فيها أكتر وظايف هي اللي بنعرض مدنها وصورتها في الهيرو
        $top = $countries->sortByDesc('jobs_count')->first();

        return view('home', [
            'featured' => JobListing::open()->with($with)->where('featured', true)->latest('published_at')->take(6)->get(),
            'latest' => JobListing::open()->with($with)->latest('published_at')->take(12)->get(),
            'countries' => $countries,
            'top' => $top,
            'cities' => Location::when($top, fn ($q) => $q->where('country_id', $top->id))
                ->withCount(['jobs' => fn ($q) => $q->open()])->orderByDesc('jobs_count')->take(16)->get()->where('jobs_count', '>', 0)->values(),
            'cityCount' => Location::whereHas('jobs', fn ($q) => $q->open())->count(),
            'fields' => Category::withCount(['jobs' => fn ($q) => $q->open()])->orderByDesc('jobs_count')->take(12)->get()->where('jobs_count', '>', 0)->values(),
            'companies' => Company::withCount(['jobs' => fn ($q) => $q->open()])->orderByDesc('verified')->orderByDesc('jobs_count')->take(8)->get(),
            // نفس عدد سايت ماب الشركات (الشركات اللي صفحتها بتتفهرس)
            'companyCount' => Company::withCount(['jobs' => fn ($q) => $q->open()])->get()->filter(fn ($c) => $c->isIndexable($c->jobs_count))->count(),
            'posts' => Post::published()->latest('published_at')->take(3)->get(),
            // آخر 24 ساعة، ولو مفيش فآخر أسبوع، عشان العداد مايختفيش أول اليوم
            'newCount' => $new = JobListing::open()->where('published_at', '>=', now()->subDay())->count(),
            'newLabel' => $new ? 'وظيفة جديدة آخر 24 ساعة' : 'وظيفة جديدة الأسبوع ده',
            'newWeek' => $new ?: JobListing::open()->where('published_at', '>=', now()->subWeek())->count(),
            'openCount' => JobListing::open()->count(),
            'schema' => Seo::graph(Seo::organization(), Seo::website()),
        ]);
    }
}
