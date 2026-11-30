<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\PostCategory;
use Illuminate\Http\Request;
use App\Support\Seo;

class BlogController extends Controller
{
    public function index(Request $request)
    {
        $cat = PostCategory::where('slug', (string) $request->query('cat'))->first();
        $q = trim((string) $request->query('q', ''));
        $posts = Post::published()->with('category')
            ->when($cat, fn ($w) => $w->where('post_category_id', $cat->id))
            ->when($q !== '', fn ($w) => $w->where(fn ($s) => $s->where('title', 'like', "%{$q}%")->orWhere('excerpt', 'like', "%{$q}%")))
            ->latest('published_at')->paginate(13)->withQueryString();
        $cats = PostCategory::whereHas('posts', fn ($q) => $q->published())->withCount(['posts' => fn ($q) => $q->published()])
            ->orderByDesc('posts_count')->take(10)->get();

        return view('blog.index', compact('posts', 'cats', 'cat', 'q'));
    }

    public function show(string $slug)
    {
        $post = Post::published()->with('category')->where('slug', $slug)->first();
        if (! $post) {
            // المقال اتغير رابطه من لوحة التحكم
            return \App\Models\Redirect::responseFor(request()->getPathInfo()) ?? abort(404);
        }
        $related = Post::published()->whereKeyNot($post->id)
            ->when($post->post_category_id, fn ($q) => $q->where('post_category_id', $post->post_category_id))
            ->latest('published_at')->take(4)->get();
        $crumbs = [['الرئيسية', url('/')], ['المقالات', route('blog.index')], [$post->title, $post->url()]];

        [$body, $toc] = \App\Support\Prose::toc(\App\Support\Prose::clean($post->body, $post->title));

        return view('blog.show', [
            'post' => $post, 'related' => $related, 'crumbs' => $crumbs, 'body' => $body, 'toc' => $toc,
            'schema' => Seo::graph(Seo::organization(), Seo::breadcrumbs($crumbs), Seo::article($post), Seo::faq(\App\Support\Prose::faq($body)) ?? []),
        ]);
    }
}
