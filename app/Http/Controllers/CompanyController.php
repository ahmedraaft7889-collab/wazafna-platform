<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Support\Seo;

class CompanyController extends Controller
{
    public function index()
    {
        $companies = Company::withCount(['jobs' => fn ($q) => $q->open()])
            ->orderByDesc('jobs_count')->orderBy('name')->paginate(40);

        return view('companies.index', compact('companies'));
    }

    public function show(string $slug)
    {
        $company = Company::where('slug', $slug)->first();
        if (! $company) {
            return \App\Models\Redirect::responseFor(request()->getPathInfo()) ?? abort(404);
        }
        $jobs = $company->jobs()->open()->with(['location', 'country', 'category', 'company'])->latest('published_at')->get();
        $crumbs = [['الرئيسية', url('/')], ['الشركات', route('companies.index')], [$company->name, $company->url()]];

        return view('companies.show', [
            'company' => $company, 'jobs' => $jobs, 'crumbs' => $crumbs,
            'schema' => Seo::graph(Seo::breadcrumbs($crumbs), Seo::company($company)),
        ]);
    }
}
