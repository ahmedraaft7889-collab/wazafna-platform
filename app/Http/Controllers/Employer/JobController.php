<?php

namespace App\Http\Controllers\Employer;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Country;
use App\Models\JobListing;
use App\Models\Location;
use App\Services\Billing;
use App\Support\Slugger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** الشركة بتنزّل وظايفها: كل وظيفة بتتخصم من رصيد الباقة */
class JobController extends Controller
{
    public function create(Request $request, Billing $billing)
    {
        $sub = $billing->current($request->user()->company);
        if (! $sub?->canPostJob()) {
            return redirect()->route('employer.billing')->with('bad', 'خلص رصيد الوظائف في باقتك. رقّي الباقة عشان تنزّل وظايف أكتر.');
        }

        return $this->form(new JobListing([
            'employment_type' => 'FULL_TIME', 'salary_period' => 'MONTH',
            'country_id' => $request->user()->company->country_id,
        ]), $sub);
    }

    public function store(Request $request, Billing $billing)
    {
        $company = $request->user()->company;
        $sub = $billing->current($company);
        $data = $this->validated($request);
        $data['slug'] = Slugger::forJob($data['title'], $company->id);
        $featured = $billing->consume($sub, $request->boolean('featured'));

        $job = JobListing::create($data + [
            'company_id' => $company->id,
            'user_id' => $request->user()->id,
            'subscription_id' => $sub->id,
            'featured' => $featured,
            // الشركة الموثقة بتنشر على طول، الجديدة بتستنى مراجعة سريعة
            'status' => $company->verified ? 'published' : 'pending',
            'published_at' => now(),
            'expires_at' => now()->addDays($sub->plan->job_duration_days),
        ]);

        return redirect()->route('employer.dashboard')->with('ok', $job->status === 'published'
            ? 'اتنشرت الوظيفة، وهتتنشر على السوشيال خلال دقايق.'
            : 'استلمنا الوظيفة، وهنراجعها وننشرها خلال ساعات. بعد ما نوثّق حساب شركتك، وظايفك هتتنشر على طول.');
    }

    public function edit(Request $request, JobListing $job)
    {
        $this->own($request, $job);

        return $this->form($job, $job->subscription);
    }

    public function update(Request $request, JobListing $job)
    {
        $this->own($request, $job);
        $data = $this->validated($request);
        // الرابط مايتغيرش غير لو المسمى اتغير
        $data['slug'] = $data['title'] === $job->title ? $job->slug : Slugger::forJob($data['title'], $job->company_id, $job->id, $job->published_at);
        $job->update($data + [
            // تعديل من شركة لسه مش موثقة بيرجع للمراجعة
            'status' => $request->user()->company->verified || $job->status !== 'published' ? $job->status : 'pending',
        ]);

        return redirect()->route('employer.dashboard')->with('ok', 'اتحفظ التعديل.');
    }

    /** قفل الوظيفة (اتملت): الصفحة بتفضل بس بتبقى منتهية */
    public function close(Request $request, JobListing $job)
    {
        $this->own($request, $job);
        $job->update(['expires_at' => now()->subMinute()]);

        return back()->with('ok', 'اتقفلت الوظيفة.');
    }

    private function own(Request $request, JobListing $job): void
    {
        abort_unless($job->company_id === $request->user()->company_id, 404);
    }

    private function form(JobListing $job, $sub)
    {
        return view('employer.job-form', [
            'job' => $job, 'sub' => $sub,
            'categories' => Category::orderBy('name')->get(['id', 'name']),
            'locations' => Location::with('country:id,name')->orderBy('name')->get(),
            'countries' => Country::orderBy('sort')->get(['id', 'name']),
        ]);
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => 'required|string|min:8|max:150',
            'description' => 'required|string|min:80|max:20000',
            'tasks' => 'nullable|string|max:5000', 'requirements' => 'nullable|string|max:5000', 'perks' => 'nullable|string|max:5000',
            'category_id' => 'required|exists:categories,id',
            'location_id' => 'nullable|exists:locations,id',
            'country_id' => 'required|exists:countries,id',
            'employment_type' => ['required', Rule::in(array_keys(JobListing::TYPES))],
            'salary_min' => 'nullable|integer|min:0|max:10000000', 'salary_max' => 'nullable|integer|min:0|max:10000000',
            'salary_period' => 'required|in:MONTH,YEAR',
            'salary_text' => 'nullable|string|max:100',
            'experience' => 'nullable|string|max:100', 'gender' => 'nullable|in:male,female',
            'apply_url' => 'nullable|url|max:255', 'apply_email' => 'nullable|email|max:255',
            'apply_whatsapp' => 'nullable|string|max:30',
        ], [], ['description' => 'وصف الوظيفة']);

        if (empty($data['apply_url']) && empty($data['apply_email']) && empty($data['apply_whatsapp'])) {
            throw \Illuminate\Validation\ValidationException::withMessages(['apply_email' => 'حط طريقة تقديم واحدة على الأقل: واتساب أو إيميل أو رابط.']);
        }
        foreach (['tasks', 'requirements', 'perks'] as $list) {
            $lines = array_values(array_filter(array_map('trim', preg_split('/\R/u', (string) ($data[$list] ?? '')))));
            $data[$list] = $lines ?: null;
        }
        // الشركة مالهاش تتحكم في HTML: النص بيتحول لفقرات
        $data['description'] = collect(preg_split('/\R{2,}/u', strip_tags($data['description'])))
            ->map(fn ($p) => '<p>'.nl2br(e(trim($p)), false).'</p>')->filter(fn ($p) => $p !== '<p></p>')->implode("\n");
        if (! empty($data['location_id'])) {
            $data['country_id'] = Location::whereKey($data['location_id'])->value('country_id');
        }
        if (! empty($data['apply_whatsapp'])) {
            $data['apply_whatsapp'] = preg_replace('/\D/', '', strtr($data['apply_whatsapp'], array_flip(['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'])));
        }

        return $data;
    }
}
