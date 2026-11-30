<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Redirect;
use App\Support\Slugger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PostController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $host = parse_url(config('app.url'), PHP_URL_HOST);
        $posts = Post::with('category')
            ->when($q !== '', fn ($w) => $w->where('title', 'like', "%{$q}%"))
            ->when($request->query('status'), fn ($w, $st) => $w->where('status', $st))
            ->when($request->query('seo') === 'nodesc', fn ($w) => $w->where(fn ($s) => $s->whereNull('seo_description')->orWhere('seo_description', '')))
            ->when($request->query('seo') === 'nolinks', fn ($w) => $w->where('body', 'not like', '%href="/%')->where('body', 'not like', "%{$host}%"))
            ->latest('id')->paginate(30)->withQueryString();

        return view('admin.posts.index', ['posts' => $posts, 'q' => $q]);
    }

    public function create()
    {
        $post = new Post(['status' => 'published', 'published_at' => now()]);
        // جاي من صفحة فرص الكلمات: العنوان متعبّي بالكلمة
        $post->title = mb_substr((string) request('title', ''), 0, 190) ?: null;

        return $this->form($post);
    }

    public function store(Request $request)
    {
        $post = Post::create($this->validated($request) + ['author_id' => $request->user()->id]);

        return redirect()->route('admin.posts.edit', $post)->with('ok', 'اتنشر المقال.');
    }

    public function edit(Post $post)
    {
        return $this->form($post);
    }

    public function update(Request $request, Post $post)
    {
        $oldUrl = $post->url();
        $post->update($this->validated($request, $post));
        Redirect::moved($oldUrl, $post->url());

        return back()->with('ok', $oldUrl !== $post->url() ? 'اتحفظ، والرابط القديم بيحوّل 301 للجديد.' : 'اتحفظت التعديلات.');
    }

    public function destroy(Post $post)
    {
        Redirect::add($post->url(), '/blog');
        $post->delete();

        return redirect()->route('admin.posts.index')->with('ok', 'اتمسح المقال، ورابطه بيحوّل لصفحة المقالات.');
    }

    private function form(Post $post)
    {
        return view('admin.posts.form', ['post' => $post, 'categories' => PostCategory::orderBy('name')->get(['id', 'name'])]);
    }

    private function validated(Request $request, ?Post $post = null): array
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'slug' => ['nullable', 'string', 'max:120', 'regex:/^[a-z0-9-]+$/', Rule::unique('posts')->ignore($post)],
            'post_category_id' => 'nullable|exists:post_categories,id',
            'excerpt' => 'nullable|string|max:500',
            'body' => 'nullable|string',
            'cover' => 'nullable|string|max:255',
            'status' => 'required|in:draft,published',
            'published_at' => 'nullable|date',
            'seo_title' => 'nullable|string|max:255', 'seo_description' => 'nullable|string|max:320',
            'focus_keyword' => 'nullable|string|max:255',
        ]);
        $data['slug'] = ($data['slug'] ?? '') ?: Slugger::unique(Post::class, Slugger::make($data['title'], 6), $post?->id);
        if ($data['status'] === 'published' && empty($data['published_at'])) {
            $data['published_at'] = $post?->published_at ?? now();
        }

        return $data;
    }
}
