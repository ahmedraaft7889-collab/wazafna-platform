<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Google\GoogleApi;
use App\Services\Google\Reports;
use App\Services\Keywords\Ideas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** فرص الكلمات: ترند + اقتراحات بحث + فرص سيرش كونسول، مع اللي عندنا في الموقع لكل كلمة. */
class KeywordsController extends Controller
{
    public function index(Request $request)
    {
        $tab = in_array($request->query('tab'), ['gsc', 'suggest', 'trends'], true) ? $request->query('tab') : 'suggest';
        $geo = in_array($request->query('geo'), Ideas::GEOS, true) ? $request->query('geo') : null;
        $find = Ideas::norm((string) $request->query('q', ''));
        $jobsOnly = $tab === 'trends' && ! $request->boolean('all');

        $rows = collect(Reports::get('kw.'.$tab) ?? []);
        if ($geo) {
            $rows = $rows->filter(fn ($r) => $tab === 'suggest' ? isset($r['geos'][$geo]) : (($r['geo'] ?? null) === $geo || $tab === 'gsc'));
        }
        if ($jobsOnly) $rows = $rows->where('job', true);
        if ($find !== '') $rows = $rows->filter(fn ($r) => str_contains(Ideas::norm($r['q']), $find));
        $total = $rows->count();
        $rows = $rows->take(150)->values();

        $idx = Ideas::index();
        $rows = $rows->map(function ($r) use ($idx) {
            [$r['jobs'], $r['post']] = Ideas::coverage($r['q'], $idx);

            return $r;
        });

        $status = DB::table('google_reports')->whereIn('key', ['kw.trends.status', 'kw.suggest.status', 'kw.gsc.status'])->get()->keyBy('key');

        return view('admin.keywords.index', [
            'tab' => $tab, 'geo' => $geo, 'rows' => $rows, 'total' => $total, 'jobsOnly' => $jobsOnly,
            'status' => $status, 'gscReady' => GoogleApi::configured(),
            'counts' => [
                'suggest' => count(Reports::get('kw.suggest') ?? []),
                'trends' => collect(Reports::get('kw.trends') ?? [])->where('job', true)->count(),
                'gsc' => count(Reports::get('kw.gsc') ?? []),
            ],
        ]);
    }

    public function refresh()
    {
        @set_time_limit(120);
        $errors = Ideas::sync(['trends', 'gsc']);

        return back()->with($errors ? 'err' : 'ok', $errors ? implode(' — ', $errors) : 'اتحدث الترند وفرص سيرش كونسول. اقتراحات البحث بتتحدث لوحدها كل يوم الفجر.');
    }
}
