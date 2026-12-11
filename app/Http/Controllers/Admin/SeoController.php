<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\SeoAnalyzer;
use App\Support\Slugger;
use Illuminate\Http\Request;

class SeoController extends Controller
{
    /** بيتنادى من المحرر كل ما الكاتب يوقف كتابة (~400ms) */
    public function analyze(Request $request, SeoAnalyzer $seo)
    {
        $in = $request->validate([
            'type' => 'required|in:job,post,page,company',
            'id' => 'nullable|integer',
        ]) + $request->only([
            'title', 'seo_title', 'seo_description', 'slug', 'focus_keyword', 'content', 'excerpt', 'cover',
            'salary_min', 'salary_max', 'salary_text', 'location_id', 'country_id', 'category_id', 'company_id',
            'expires_at', 'apply_url', 'apply_email', 'apply_whatsapp',
        ]);
        $in = array_map(fn ($v) => is_string($v) ? mb_substr($v, 0, 200000) : $v, $in);

        $result = $seo->analyze($in);
        $result['links'] = $seo->linkSuggestions(
            (string) ($in['focus_keyword'] ?? ''), (string) ($in['title'] ?? ''), (string) ($in['content'] ?? ''),
            isset($in['id']) ? (int) $in['id'] : null, $in['type'],
        );

        $result['insights'] = $this->insights($seo, $in);

        return response()->json($result);
    }

    /** كلمات سيرش كونسول للصفحة + الكلمات والأسئلة القريبة، ومين فيهم موجود في المحتوى */
    private function insights(SeoAnalyzer $seo, array $in): array
    {
        $html = (string) ($in['content'] ?? '');
        $all = $html.' <p>'.e((string) ($in['title'] ?? '')).'</p>';
        $url = null;
        if (! empty($in['id'])) {
            $model = match ($in['type']) {
                'post' => \App\Models\Post::find($in['id']), 'job' => \App\Models\JobListing::find($in['id']),
                'page' => \App\Models\Page::find($in['id']), default => null,
            };
            $url = $model?->url();
        }
        $queries = array_map(fn ($q) => $q + ['in' => $seo->contains($all, $q['q'])],
            $url ? \App\Services\Seo\Insights::queries($url) : []);
        $rel = \App\Services\Seo\Insights::related((string) ($in['focus_keyword'] ?? ''));

        return [
            'queries' => $queries,
            'terms' => array_map(fn ($t) => ['t' => $t, 'in' => $seo->contains($all, $t)], $rel['terms']),
            'questions' => $rel['questions'],
        ];
    }

    /** يقترح رابط إنجليزي قصير من العنوان العربي */
    public function slug(Request $request)
    {
        $title = (string) $request->input('title', '');
        // في فورم الوظيفة: لو نفس المسمى موجود لنفس الشركة، الاقتراح بييجي بتمييز
        $slug = $request->input('type') === 'job'
            ? Slugger::forJob($title, $request->integer('company_id') ?: null, $request->integer('id') ?: null)
            : Slugger::make($title);

        return response()->json(['slug' => $slug]);
    }
}
