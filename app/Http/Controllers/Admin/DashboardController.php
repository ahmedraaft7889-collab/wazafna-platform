<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\JobListing;
use App\Models\Post;
use App\Models\Redirect;
use App\Models\Subscriber;
use App\Models\Subscription;
use App\Models\AdminActivity;
use App\Models\AdminVisit;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $open = JobListing::open();
        $openCount = (clone $open)->count();

        // وظايف اتنشرت آخر 14 يوم (بتوقيت الرياض)
        $from = now('Asia/Riyadh')->subDays(13)->startOfDay();
        $perDay = JobListing::published()->where('published_at', '>=', $from->copy()->utc())->pluck('published_at')
            ->countBy(fn ($d) => $d->copy()->timezone('Asia/Riyadh')->format('Y-m-d'));
        $chart = collect(range(0, 13))->map(function ($i) use ($from, $perDay) {
            $d = $from->copy()->addDays($i);

            return ['date' => $d, 'n' => (int) ($perDay[$d->format('Y-m-d')] ?? 0)];
        });
        $week = $chart->slice(7)->sum('n');
        $prevWeek = $chart->take(7)->sum('n');

        return view('admin.dashboard', [
            'kpis' => [
                ['وظائف شغالة', $openCount, route('admin.jobs.index'), 'jobs', '', 'منشورة ومفتوحة للتقديم'],
                ['اتنشرت النهارده', $chart->last()['n'], route('admin.jobs.index'), 'sparkles', 'good', 'آخر 7 أيام: '.$week],
                ['مقالات النهارده', $postsToday = Post::published()->where('published_at', '>=', now('Asia/Riyadh')->startOfDay()->utc())->count(), route('admin.posts.index'), 'posts', 'good', 'آخر 7 أيام: '.Post::published()->where('published_at', '>=', now('Asia/Riyadh')->subDays(6)->startOfDay()->utc())->count()],
                ['مستنية مراجعة', JobListing::where('status', 'pending')->count(), route('admin.jobs.index', ['status' => 'pending']), 'clock', 'warn', 'وظايف من الشركات'],
                ['مشتركين التنبيهات', Subscriber::active()->count(), auth()->user()->isAdmin() ? route('admin.subscribers.index') : null, 'bell', '', 'تنبيهات ونشرة بريدية'],
            ],
            'chart' => $chart, 'week' => $week, 'prevWeek' => $prevWeek,
            'openCount' => $openCount,
            'postsCount' => Post::published()->count(),
            'live' => AdminVisit::whereNull('ended_at')->where('last_seen_at', '>', now()->subMinutes(2))->latest('last_seen_at')->get()->unique('user_id'),
            'recentActions' => AdminActivity::where('event', '!=', 'login_failed')->whereNotNull('user_id')->latest('id')->take(5)->get(),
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
            'google' => auth()->user()->isAdmin() ? $this->google() : null,
            'mostViewed' => JobListing::open()->with(['location', 'country'])->orderByDesc('views')->take(5)->get(),
        ]);
    }

    /** ملخص جوجل من الجدول المتخزن (من غير أي طلب لجوجل وقت الفتح) */
    private function google(): ?array
    {
        $ga = \App\Services\Google\Reports::get('ga.totals');
        $gsc = \App\Services\Google\Reports::get('gsc.totals');
        $kw = array_slice(\App\Services\Google\Reports::get('kw.gsc') ?? [], 0, 5);
        if (! $ga && ! $gsc && ! $kw) return null;
        $pct = fn ($a, $b) => $b ? (int) round(($a - $b) / $b * 100) : null;
        $tiles = [];
        if ($ga) {
            $tiles[] = ['الزوار', $ga['now']['activeUsers'] ?? 0, $pct($ga['now']['activeUsers'] ?? 0, $ga['prev']['activeUsers'] ?? 0), route('admin.google.ga')];
            $tiles[] = ['المشاهدات', $ga['now']['screenPageViews'] ?? 0, $pct($ga['now']['screenPageViews'] ?? 0, $ga['prev']['screenPageViews'] ?? 0), route('admin.google.ga')];
        }
        if ($gsc) {
            $tiles[] = ['ضغطات جوجل', $gsc['now']['clicks'] ?? 0, $pct($gsc['now']['clicks'] ?? 0, $gsc['prev']['clicks'] ?? 0), route('admin.google.gsc')];
            $tiles[] = ['ظهور في البحث', $gsc['now']['impr'] ?? 0, $pct($gsc['now']['impr'] ?? 0, $gsc['prev']['impr'] ?? 0), route('admin.google.gsc')];
        }

        return ['tiles' => $tiles, 'kw' => $kw];
    }
}
