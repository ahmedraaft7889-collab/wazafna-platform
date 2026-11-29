<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Company;
use App\Models\JobListing;
use App\Models\Location;
use App\Models\Post;
use App\Support\Seo;

class HomeController extends Controller
{
    public function __invoke()
    {
        $with = ['company', 'location', 'country', 'category'];

        return view('home', [
            'featured' => JobListing::open()->with($with)->where('featured', true)->latest('published_at')->take(6)->get(),
            'latest' => JobListing::open()->with($with)->latest('published_at')->take(12)->get(),
            'cities' => Location::withCount(['jobs' => fn ($q) => $q->open()])->orderByDesc('jobs_count')->take(12)->get(),
            'fields' => Category::withCount(['jobs' => fn ($q) => $q->open()])->orderByDesc('jobs_count')->take(12)->get(),
            'companies' => Company::withCount(['jobs' => fn ($q) => $q->open()])->orderByDesc('jobs_count')->take(8)->get(),
            'posts' => Post::published()->latest('published_at')->take(3)->get(),
            'todayCount' => JobListing::open()->where('published_at', '>=', now()->startOfDay())->count(),
            'openCount' => JobListing::open()->count(),
            'schema' => Seo::graph(Seo::organization(), Seo::website()),
        ]);
    }
}
