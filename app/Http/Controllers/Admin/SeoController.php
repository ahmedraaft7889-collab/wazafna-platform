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

        return response()->json($result);
    }

    /** يقترح رابط إنجليزي قصير من العنوان العربي */
    public function slug(Request $request)
    {
        return response()->json(['slug' => Slugger::make((string) $request->input('title', ''))]);
    }
}
