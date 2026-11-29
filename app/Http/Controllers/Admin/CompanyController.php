<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Country;
use App\Models\Redirect;
use App\Support\Slugger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CompanyController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $companies = Company::withCount('jobs')->when($q !== '', fn ($w) => $w->where('name', 'like', "%{$q}%"))
            ->latest('id')->paginate(30)->withQueryString();

        return view('admin.companies.index', ['companies' => $companies, 'q' => $q]);
    }

    public function create()
    {
        return $this->form(new Company(['country_id' => Country::where('code', 'SA')->value('id')]));
    }

    public function store(Request $request)
    {
        $company = Company::create($this->validated($request));

        return redirect()->route('admin.companies.edit', $company)->with('ok', 'اتضافت الشركة.');
    }

    public function edit(Company $company)
    {
        return $this->form($company);
    }

    public function update(Request $request, Company $company)
    {
        $oldUrl = $company->url();
        $company->update($this->validated($request, $company));
        Redirect::moved($oldUrl, $company->url());

        return back()->with('ok', 'اتحفظت التعديلات.');
    }

    public function destroy(Company $company)
    {
        Redirect::add($company->url(), '/companies');
        $company->delete();

        return redirect()->route('admin.companies.index')->with('ok', 'اتمسحت الشركة. وظايفها فضلت من غير شركة.');
    }

    private function form(Company $company)
    {
        return view('admin.companies.form', [
            'company' => $company, 'countries' => Country::orderBy('sort')->get(['id', 'name']),
            'plans' => \App\Models\Plan::orderBy('sort')->get(['id', 'name', 'price']),
            'sub' => $company->exists ? $company->activeSubscription()?->load('plan') : null,
            'users' => $company->exists ? $company->users()->get(['id', 'name', 'email']) : collect(),
        ]);
    }

    private function validated(Request $request, ?Company $company = null): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => ['nullable', 'string', 'max:120', 'regex:/^[a-z0-9-]+$/', Rule::unique('companies')->ignore($company)],
            'logo' => 'nullable|string|max:255',
            'about' => 'nullable|string',
            'website' => 'nullable|url|max:255', 'email' => 'nullable|email|max:255', 'phone' => 'nullable|string|max:30',
            'country_id' => 'nullable|exists:countries,id',
            'seo_title' => 'nullable|string|max:255', 'seo_description' => 'nullable|string|max:320',
            'focus_keyword' => 'nullable|string|max:255',
        ]);
        $data['verified'] = $request->boolean('verified');
        $data['status'] = $request->input('status') === 'blocked' ? 'blocked' : 'active';
        $data['slug'] = ($data['slug'] ?? '') ?: Slugger::unique(Company::class, Slugger::make($data['name'], 4), $company?->id);

        return $data;
    }
}
