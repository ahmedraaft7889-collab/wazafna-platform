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
    public function __invoke()
    {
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
            'companyCount' => Company::count(),
            'posts' => Post::published()->latest('published_at')->take(3)->get(),
            'todayCount' => JobListing::open()->where('published_at', '>=', now()->startOfDay())->count(),
            'openCount' => JobListing::open()->count(),
            'schema' => Seo::graph(Seo::organization(), Seo::website()),
        ]);
    }
}
