<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Support\Seo;
use Illuminate\Http\Request;

class CompanyController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $hiring = $request->query('show') === 'hiring';
        $companies = Company::with('country')->withCount(['jobs' => fn ($w) => $w->open()])
            ->when($q !== '', fn ($w) => $w->where('name', 'like', "%{$q}%"))
            ->when($hiring, fn ($w) => $w->whereHas('jobs', fn ($j) => $j->open()))
            ->orderByDesc('jobs_count')->orderByDesc('verified')->orderBy('name')
            ->paginate(24)->withQueryString();

        return view('companies.index', [
            'companies' => $companies, 'q' => $q, 'hiring' => $hiring,
            'total' => Company::count(),
            'hiringCount' => Company::whereHas('jobs', fn ($j) => $j->open())->count(),
        ]);
    }

    public function show(string $slug)
    {
        $company = Company::where('slug', $slug)->first();
        if (! $company) {
            return \App\Models\Redirect::responseFor(request()->getPathInfo()) ?? abort(404);
        }
        $company->loadMissing('country');
        $jobs = $company->jobs()->open()->with(['location', 'country', 'category', 'company'])->latest('published_at')->get();
        $similar = Company::whereKeyNot($company->id)
            ->when($company->country_id, fn ($w) => $w->where('country_id', $company->country_id))
            ->whereHas('jobs', fn ($j) => $j->open())->withCount(['jobs' => fn ($j) => $j->open()])
            ->orderByDesc('jobs_count')->take(5)->get();
        $crumbs = [['الرئيسية', url('/')], ['الشركات', route('companies.index')], [$company->name, $company->url()]];

        return view('companies.show', [
            'company' => $company, 'jobs' => $jobs, 'crumbs' => $crumbs, 'similar' => $similar,
            'noindex' => ! Company::whereKey($company->id)->indexable()->exists(),
            'cities' => $jobs->map(fn ($j) => $j->location?->name)->filter()->unique()->values(),
            'schema' => Seo::graph(Seo::breadcrumbs($crumbs), Seo::company($company)),
        ]);
    }
}
