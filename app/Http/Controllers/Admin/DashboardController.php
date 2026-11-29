<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\JobListing;
use App\Models\Post;
use App\Models\Redirect;
use App\Models\Subscription;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $open = JobListing::open();

        return view('admin.dashboard', [
            'stats' => [
                ['وظائف شغالة', (clone $open)->count(), route('admin.jobs.index')],
                ['وظائف النهارده', JobListing::published()->where('published_at', '>=', today())->count(), route('admin.jobs.index')],
                ['مستنية مراجعة', JobListing::where('status', 'pending')->count(), route('admin.jobs.index', ['status' => 'pending'])],
                ['مقالات', Post::published()->count(), route('admin.posts.index')],
                ['شركات', Company::count(), route('admin.companies.index')],
                ['اشتراكات شغالة', Subscription::where('status', 'active')->where('ends_at', '>', now())->count(), null],
            ],
            // شغل السيو اللي محتاج إيد
            'todo' => [
                ['وظائف من غير كلمة مفتاحية', JobListing::open()->where(fn ($q) => $q->whereNull('focus_keyword')->orWhere('focus_keyword', ''))->count(), route('admin.jobs.index', ['seo' => 'nokw'])],
                ['وظائف من غير راتب', JobListing::open()->whereNull('salary_min')->whereNull('salary_max')->count(), route('admin.jobs.index', ['seo' => 'nosalary'])],
                ['وظائف من غير مدينة', JobListing::open()->whereNull('location_id')->count(), route('admin.jobs.index', ['seo' => 'nocity'])],
                ['مقالات من غير وصف سيو', Post::published()->where(fn ($q) => $q->whereNull('seo_description')->orWhere('seo_description', ''))->count(), route('admin.posts.index', ['seo' => 'nodesc'])],
                ['مقالات مافيهاش روابط داخلية', Post::published()->where('body', 'not like', '%href="/%')->where('body', 'not like', '%'.parse_url(config('app.url'), PHP_URL_HOST).'%')->count(), route('admin.posts.index', ['seo' => 'nolinks'])],
            ],
            'latest' => JobListing::with(['company', 'location', 'country'])->latest()->take(8)->get(),
            'expiring' => JobListing::open()->whereBetween('expires_at', [now(), now()->addDays(3)])->count(),
            'topRedirects' => Redirect::orderByDesc('last_hit_at')->whereNotNull('last_hit_at')->take(5)->get(),
            'mostViewed' => JobListing::open()->with(['location', 'country'])->orderByDesc('views')->take(5)->get(),
        ]);
    }
}
