<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Models\Redirect;
use App\Support\Slugger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PageController extends Controller
{
    /** روابط محجوزة لصفحات الموقع، الصفحة الثابتة ماينفعش تاخدها */
    private const RESERVED = ['jobs', 'field', 'companies', 'blog', 'admin', 'employer', 'employers', 'webhooks', 'storage', 'wp-json', 'llms.txt', 'robots.txt', 'up'];

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $pages = Page::when($q !== '', fn ($w) => $w->where('title', 'like', "%{$q}%"))->latest('id')->paginate(30)->withQueryString();

        return view('admin.pages.index', ['pages' => $pages, 'q' => $q]);
    }

    public function create()
    {
        return view('admin.pages.form', ['page' => new Page(['status' => 'published', 'template' => 'default'])]);
    }

    public function store(Request $request)
    {
        $page = Page::create($this->validated($request));

        return redirect()->route('admin.pages.edit', $page)->with('ok', 'اتعملت الصفحة: '.$page->url());
    }

    public function edit(Page $page)
    {
        return view('admin.pages.form', ['page' => $page]);
    }

    public function update(Request $request, Page $page)
    {
        $oldUrl = $page->url();
        $page->update($this->validated($request, $page));
        Redirect::moved($oldUrl, $page->url());

        return back()->with('ok', $oldUrl !== $page->url() ? 'اتحفظ، والرابط القديم بيحوّل 301 للجديد.' : 'اتحفظت التعديلات.');
    }

    public function destroy(Page $page)
    {
        Redirect::add($page->url(), '/');
        $page->delete();

        return redirect()->route('admin.pages.index')->with('ok', 'اتمسحت الصفحة.');
    }

    private function validated(Request $request, ?Page $page = null): array
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'slug' => ['nullable', 'string', 'max:120', 'regex:/^[a-z0-9-]+(\/[a-z0-9-]+)*$/', Rule::unique('pages')->ignore($page),
                Rule::notIn(self::RESERVED)],
            'body' => 'nullable|string',
            'status' => 'required|in:draft,published',
            'seo_title' => 'nullable|string|max:255', 'seo_description' => 'nullable|string|max:320',
        ], ['slug.not_in' => 'الرابط ده محجوز لقسم في الموقع، اختار رابط تاني.']);
        $data['slug'] = ($data['slug'] ?? '') ?: Slugger::unique(Page::class, Slugger::make($data['title'], 5), $page?->id);

        return $data;
    }
}
