<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Company;
use App\Models\Country;
use App\Models\JobListing;
use App\Models\Location;
use App\Models\Redirect;
use App\Support\Slugger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class JobController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $jobs = JobListing::with(['company', 'location', 'country', 'category'])
            ->when($q !== '', fn ($w) => $w->where(fn ($s) => $s->where('title', 'like', "%{$q}%")->orWhere('id', (int) $q)))
            ->when($request->query('status'), fn ($w, $st) => $w->where('status', $st))
            ->when($request->query('seo') === 'nokw', fn ($w) => $w->where(fn ($s) => $s->whereNull('focus_keyword')->orWhere('focus_keyword', '')))
            ->when($request->query('seo') === 'nosalary', fn ($w) => $w->whereNull('salary_min')->whereNull('salary_max'))
            ->when($request->query('seo') === 'nocity', fn ($w) => $w->whereNull('location_id'))
            ->latest('id')->paginate(30)->withQueryString();

        return view('admin.jobs.index', ['jobs' => $jobs, 'q' => $q]);
    }

    public function create()
    {
        return $this->form(new JobListing([
            'status' => 'published', 'employment_type' => 'FULL_TIME', 'salary_period' => 'MONTH',
            'country_id' => Country::where('code', 'SA')->value('id'), 'published_at' => now(),
            'expires_at' => now()->addDays(JobListing::DEFAULT_DAYS),
        ]));
    }

    public function store(Request $request)
    {
        $job = JobListing::create($this->validated($request));
        $this->syncExtra($request, $job);

        return redirect()->route('admin.jobs.edit', $job)->with('ok', 'اتنشرت الوظيفة. '.($job->status === 'published' ? 'رابطها: '.$job->url() : ''));
    }

    public function edit(JobListing $job)
    {
        return $this->form($job);
    }

    public function update(Request $request, JobListing $job)
    {
        // صفحة الوظيفة بتحوّل 301 لوحدها بالـ id لو الرابط اتغير، فمش محتاجين نسجل تحويل
        $job->update($this->validated($request, $job));
        $this->syncExtra($request, $job);

        return back()->with('ok', 'اتحفظت التعديلات.');
    }

    /** موافقة على وظيفة نزّلتها شركة */
    public function approve(JobListing $job)
    {
        $job->update(['status' => 'published', 'published_at' => now()]);

        return back()->with('ok', 'اتنشرت الوظيفة.');
    }

    public function duplicate(JobListing $job)
    {
        $copy = $job->replicate(['views', 'wp_id']);
        $copy->fill(['status' => 'draft', 'title' => $job->title, 'published_at' => null, 'focus_keyword' => null,
            'slug' => Slugger::forJob($job->title, $job->company_id, null, now(), $job->slug)])->save();

        return redirect()->route('admin.jobs.edit', $copy)->with('ok', 'اتعملت نسخة كمسودة. عدّلها وانشرها.');
    }

    public function destroy(JobListing $job)
    {
        // الرابط القديم يروح لصفحة وظائف نفس المدينة بدل 404
        $job->loadMissing(['location', 'country']);
        Redirect::add($job->url(), '/jobs/'.$job->placeSlug());
        $job->delete();

        return redirect()->route('admin.jobs.index')->with('ok', 'اتمسحت الوظيفة، ورابطها بيحوّل لوظائف نفس المدينة.');
    }

    private function form(JobListing $job)
    {
        return view('admin.jobs.form', [
            'job' => $job,
            'duplicates' => $job->exists ? $this->duplicates($job) : collect(),
            'companies' => Company::orderBy('name')->get(['id', 'name']),
            'categories' => Category::orderBy('name')->get(['id', 'name']),
            'locations' => Location::with('country:id,name')->orderBy('country_id')->orderBy('name')->get(['id', 'name', 'country_id']),
            'countries' => Country::orderBy('sort')->get(['id', 'name', 'currency']),
        ]);
    }

    /** وظائف بنفس العنوان (والشركة لو محددة) خلال آخر 7 أيام */
    private function duplicates(JobListing $job)
    {
        return JobListing::whereKeyNot($job->id)
            ->where('created_at', '>=', now()->subDays(7))
            ->where('title', $job->title)
            ->when($job->company_id, fn ($q) => $q->where('company_id', $job->company_id))
            ->latest('id')->take(5)->get(['id', 'title', 'status', 'created_at']);
    }

    /** تخصصات إضافية (زي «حكومية») جنب التخصص الأساسي */
    private function syncExtra(Request $request, JobListing $job): void
    {
        $ids = collect((array) $request->input('extra_categories', []))->map(fn ($v) => (int) $v)
            ->filter(fn ($v) => Category::whereKey($v)->exists())->push($job->category_id)->filter()->unique()->values();
        $job->categories()->sync($ids->all());
    }

    private function validated(Request $request, ?JobListing $job = null): array
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'slug' => ['nullable', 'string', 'max:80', 'regex:/^[a-z0-9-]+$/'],
            'description' => 'nullable|string',
            'tasks' => 'nullable|string', 'requirements' => 'nullable|string', 'perks' => 'nullable|string',
            'company_id' => 'nullable|exists:companies,id',
            'category_id' => 'nullable|exists:categories,id',
            'location_id' => 'nullable|exists:locations,id',
            'country_id' => 'nullable|exists:countries,id',
            'employment_type' => ['required', Rule::in(array_keys(JobListing::TYPES))],
            'salary_min' => 'nullable|integer|min:0', 'salary_max' => 'nullable|integer|min:0',
            'salary_currency' => ['nullable', Rule::in(array_keys(JobListing::CURRENCIES))],
            'salary_period' => 'required|in:MONTH,YEAR',
            'salary_text' => 'nullable|string|max:255',
            'experience' => 'nullable|string|max:255', 'gender' => 'nullable|in:male,female',
            'apply_url' => 'nullable|url|max:255', 'apply_email' => 'nullable|email|max:255',
            'apply_whatsapp' => 'nullable|string|max:30',
            'status' => 'required|in:draft,pending,published',
            'published_at' => 'nullable|date', 'expires_at' => 'nullable|date',
            'image' => 'nullable|string|max:255',
            'seo_title' => 'nullable|string|max:255', 'seo_description' => 'nullable|string|max:320',
            'focus_keyword' => 'nullable|string|max:255',
        ]);

        foreach (['tasks', 'requirements', 'perks'] as $list) {
            $lines = array_values(array_filter(array_map('trim', preg_split('/\R/u', (string) ($data[$list] ?? '')))));
            $data[$list] = $lines ?: null;
        }
        // الرابط المختصر: لو اتكرر لنفس الشركة (نفس المسمى) بيتضاف له تمييز
        $data['slug'] = ($data['slug'] ?? '') !== '' && $data['slug'] === $job?->slug
            ? $data['slug']
            : Slugger::forJob($data['title'], isset($data['company_id']) ? (int) $data['company_id'] : null, $job?->id, $data['published_at'] ?? $job?->published_at, $data['slug'] ?? null);
        $data['featured'] = $request->boolean('featured');
        $data['urgent'] = $request->boolean('urgent');
        // المدينة بتحدد الدولة
        if (! empty($data['location_id'])) {
            $data['country_id'] = Location::whereKey($data['location_id'])->value('country_id');
        }
        if ($data['status'] === 'published' && empty($data['published_at'])) {
            $data['published_at'] = $job?->published_at ?? now();
        }
        if (! empty($data['apply_whatsapp'])) {
            $data['apply_whatsapp'] = preg_replace('/\D/', '', strtr($data['apply_whatsapp'], array_flip(['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'])));
        }

        return $data;
    }
}
