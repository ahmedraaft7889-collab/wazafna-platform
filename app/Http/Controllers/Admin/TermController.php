<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Country;
use App\Models\Location;
use App\Models\PostCategory;
use App\Models\Redirect;
use App\Support\Slugger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** المدن، تخصصات الوظائف، وأقسام المقالات: نفس الشاشة */
class TermController extends Controller
{
    private const KINDS = [
        'locations' => ['model' => Location::class, 'title' => 'المدن', 'one' => 'مدينة'],
        'categories' => ['model' => Category::class, 'title' => 'تخصصات الوظائف', 'one' => 'تخصص'],
        'post-categories' => ['model' => PostCategory::class, 'title' => 'أقسام المقالات', 'one' => 'قسم'],
    ];

    public function index(string $kind)
    {
        $model = self::KINDS[$kind]['model'];
        $query = $model::query()->orderBy('name');
        if ($kind !== 'post-categories') {
            $query->withCount(['jobs' => fn ($q) => $q->open()]);
        }
        if ($kind === 'locations') {
            $query->with('country');
        }

        return view('admin.terms.index', $this->meta($kind) + ['terms' => $query->get(), 'term' => new $model]);
    }

    public function store(Request $request, string $kind)
    {
        $model = self::KINDS[$kind]['model'];
        $model::create($this->validated($request, $kind));

        return back()->with('ok', 'اتضافت.');
    }

    public function edit(string $kind, int $id)
    {
        $model = self::KINDS[$kind]['model'];

        return view('admin.terms.edit', $this->meta($kind) + ['term' => $model::findOrFail($id)]);
    }

    public function update(Request $request, string $kind, int $id)
    {
        $term = self::KINDS[$kind]['model']::findOrFail($id);
        $oldUrl = $this->publicUrl($kind, $term);
        $term->update($this->validated($request, $kind, $term));
        if ($oldUrl) {
            Redirect::moved($oldUrl, $this->publicUrl($kind, $term));
        }

        return redirect()->route('admin.terms.index', $kind)->with('ok', 'اتحفظت التعديلات.');
    }

    public function destroy(string $kind, int $id)
    {
        $term = self::KINDS[$kind]['model']::findOrFail($id);
        if ($url = $this->publicUrl($kind, $term)) {
            Redirect::add($url, '/jobs');
        }
        $term->delete();

        return back()->with('ok', 'اتمسحت.');
    }

    private function meta(string $kind): array
    {
        return ['kind' => $kind] + self::KINDS[$kind] + ['countries' => $kind === 'locations' ? Country::orderBy('sort')->get(['id', 'name']) : collect()];
    }

    private function publicUrl(string $kind, $term): ?string
    {
        return match ($kind) {
            'locations' => route('jobs.place', $term->slug),
            'categories' => route('jobs.field', $term->slug),
            default => null,
        };
    }

    private function validated(Request $request, string $kind, $term = null): array
    {
        $table = (new (self::KINDS[$kind]['model']))->getTable();
        $rules = [
            'name' => 'required|string|max:120',
            'slug' => ['nullable', 'string', 'max:80', 'regex:/^[a-z0-9-]+$/', Rule::unique($table)->ignore($term)],
        ];
        if ($kind !== 'post-categories') {
            $rules += ['intro' => 'nullable|string', 'seo_title' => 'nullable|string|max:255', 'seo_description' => 'nullable|string|max:320'];
        }
        if ($kind === 'locations') {
            $rules['country_id'] = 'required|exists:countries,id';
        }
        $data = $request->validate($rules);
        $data['slug'] = ($data['slug'] ?? '') ?: Slugger::unique(self::KINDS[$kind]['model'], Slugger::make($data['name'], 3), $term?->id);
        // رابط المدينة ماينفعش يساوي رابط دولة (الاتنين تحت /jobs/...)
        if ($kind === 'locations' && Country::where('slug', $data['slug'])->exists()) {
            $data['slug'] .= '-city';
        }

        return $data;
    }
}
