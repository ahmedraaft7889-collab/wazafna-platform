<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Models\Redirect;
use App\Support\StaticPage;
use Illuminate\Http\Request;

/**
 * أي رابط مالوش Route: صفحة ثابتة، أو تحويل 301 من رابط قديم، أو 404.
 */
class FallbackController extends Controller
{
    public function __invoke(Request $request)
    {
        $path = Redirect::normalize($request->getPathInfo());

        // خرايط الووردبريس القديمة (Rank Math) اللي متسجلة في سيرش كونسول
        if (preg_match('/^(sitemap_index|[a-z_]+-sitemap\d*)\.xml$/', $path)) {
            return redirect('/sitemap.xml', 301);
        }

        if ($to = config("wazafna.legacy_pages.{$path}")) {
            return redirect($to, 301);
        }

        if ($page = Page::where('slug', $path)->where('status', 'published')->first()) {
            return response()->view(StaticPage::is($page->body) ? 'static-page' : 'page', ['page' => $page]);
        }

        if ($redirect = Redirect::responseFor($path)) {
            return $redirect;
        }

        // بقايا الووردبريس: /feed في آخر أي رابط، و job-location/{دولة}/{مدينة}
        if ($fallback = $this->legacyFallback($path)) {
            return redirect($fallback, 301);
        }

        abort(404);
    }

    private function legacyFallback(string $path): ?string
    {
        if (preg_match('#^(.+)/feed$#u', $path, $m)) {
            $base = $m[1];
            if ($to = Redirect::where('from_path', $base)->value('to_path')) {
                return $to;
            }
            if (Page::where('slug', $base)->exists()) {
                return '/'.$base;
            }
        }

        // وسوم المقالات القديمة: مالهاش مقابل، أقرب حاجة ليها المدونة
        if (preg_match('#^tag/[^/]+(/page/\d+)?$#u', $path)) {
            return '/blog';
        }

        if (preg_match('#^(job-location|job-category|job-type)/[^/]+/([^/]+)$#u', $path, $m)) {
            $child = Redirect::where('from_path', "{$m[1]}/{$m[2]}")->value('to_path');
            if ($child) {
                return $child;
            }
        }

        return null;
    }
}
