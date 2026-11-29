<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use Illuminate\Http\Request;

class PlanController extends Controller
{
    public function index()
    {
        return view('admin.plans.index', ['plans' => Plan::withCount(['subscriptions' => fn ($q) => $q->where('status', 'active')])->orderBy('sort')->get()]);
    }

    public function edit(Plan $plan)
    {
        return view('admin.plans.edit', ['plan' => $plan]);
    }

    public function update(Request $request, Plan $plan)
    {
        $data = $request->validate([
            'name' => 'required|string|max:80',
            'price' => 'required|integer|min:0',
            'price_egp' => 'required|integer|min:0',
            'currency' => 'required|string|size:3',
            'period' => 'required|in:month,year',
            'job_limit' => 'required|integer|min:0',
            'job_duration_days' => 'required|integer|min:1|max:365',
            'featured_limit' => 'required|integer|min:0',
            'features' => 'nullable|string',
            'sort' => 'required|integer|min:0',
        ]);
        $data['features'] = array_values(array_filter(array_map('trim', preg_split('/\R/u', (string) ($data['features'] ?? ''))))) ?: null;
        $plan->update($data + ['active' => $request->boolean('active')]);

        return redirect()->route('admin.plans.index')->with('ok', 'اتحفظت الباقة.');
    }
}
