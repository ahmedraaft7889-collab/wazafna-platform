<?php

namespace App\Http\Controllers\Employer;

use App\Http\Controllers\Controller;
use App\Models\Country;
use Illuminate\Http\Request;

/** بيانات الشركة وصفحتها العامة */
class CompanyController extends Controller
{
    public function edit(Request $request)
    {
        return view('employer.company', ['company' => $request->user()->company, 'countries' => Country::where('active', true)->orderBy('sort')->get()]);
    }

    public function update(Request $request)
    {
        $company = $request->user()->company;
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'about' => 'nullable|string|max:5000',
            'website' => 'nullable|url|max:255', 'email' => 'nullable|email|max:255',
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\s]{8,20}$/'],
            'country_id' => 'required|exists:countries,id',
            'logo' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:1024|dimensions:min_width=100,min_height=100',
        ], [], ['logo' => 'اللوجو', 'about' => 'نبذة']);

        if ($request->hasFile('logo')) {
            $path = $request->file('logo')->store('logos', 'public');
            $data['logo'] = '/storage/'.$path;
        } else {
            unset($data['logo']);
        }
        if (isset($data['about'])) {
            $data['about'] = collect(preg_split('/\R{2,}/u', strip_tags($data['about'])))->map(fn ($p) => '<p>'.nl2br(e(trim($p)), false).'</p>')->implode("\n");
        }
        $company->update($data);

        return back()->with('ok', 'اتحفظت بيانات الشركة.');
    }
}
