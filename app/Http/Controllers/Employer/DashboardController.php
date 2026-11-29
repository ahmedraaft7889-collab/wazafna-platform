<?php

namespace App\Http\Controllers\Employer;

use App\Http\Controllers\Controller;
use App\Services\Billing;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request, Billing $billing)
    {
        $company = $request->user()->company;

        return view('employer.dashboard', [
            'company' => $company,
            'sub' => $billing->current($company),
            'jobs' => $company->jobs()->with(['location', 'country'])->latest('id')->paginate(20),
            'views' => (int) $company->jobs()->sum('views'),
        ]);
    }
}
