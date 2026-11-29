<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\JobListing;
use App\Models\Plan;

/** /employers: صفحة الشركات والأسعار */
class EmployersController extends Controller
{
    public function __invoke()
    {
        return view('employers', [
            'plans' => Plan::where('active', true)->orderBy('sort')->get(),
            'jobs' => JobListing::open()->count(),
            'companies' => Company::count(),
            'canonical' => route('employers'),
        ]);
    }
}
