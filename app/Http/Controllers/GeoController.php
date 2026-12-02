<?php

namespace App\Http\Controllers;

use App\Models\JobListing;
use App\Models\Post;
use App\Support\IndexNow;
use App\Support\Markdown;
use App\Support\MarketStats;
use Illuminate\Support\Facades\Cache;

/** حاجات للذكاء الاصطناعي (GEO): نسخ Markdown، llms-full.txt، أرقام سوق العمل، مفتاح IndexNow */
class GeoController extends Controller
{
    public function postMd(string $slug)
    {
        $post = Post::published()->where('slug', $slug)->firstOrFail();

        return Markdown::response(Markdown::post($post));
    }

    public function jobMd(string $place, string $job)
    {
        $id = (int) substr($job, (int) strrpos('-'.$job, '-'));
        $listing = JobListing::published()->findOrFail($id);

        return Markdown::response(Markdown::job($listing));
    }

    /** كل المحتوى المهم في ملف واحد (llmstxt.org) */
    public function llmsFull()
    {
        $body = Cache::remember('llms_full_txt', 3600, function () {
            $out = ['# '.config('wazafna.name').' (Wazafna) — المحتوى الكامل', '',
                '> '.config('wazafna.description'), '',
                'الملف ده فيه أرقام سوق العمل، وكل الوظائف المفتوحة دلوقتي، وكل مقالات وظفنا بنص كامل. المصدر: '.url('/'), ''];
            $out[] = MarketStats::markdown();
            $out[] = "\n# الوظائف المفتوحة\n";
            foreach (JobListing::open()->with(['company', 'location', 'country', 'category'])->latest('published_at')->take(300)->get() as $j) {
                $out[] = preg_replace('/^# /', '## ', Markdown::job($j))."\n---\n";
            }
            $out[] = "\n# المقالات\n";
            foreach (Post::published()->latest('published_at')->get() as $p) {
                $out[] = preg_replace(['/^## /m', '/^# /'], ['### ', '## '], Markdown::post($p))."\n---\n";
            }

            return implode("\n", $out);
        });

        return response($body, 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'public, max-age=1800, s-maxage=3600',
            'ETag' => '"'.md5($body).'"',
        ]);
    }

    public function statsMd()
    {
        return Markdown::response(MarketStats::markdown());
    }

    public function stats()
    {
        $s = MarketStats::get();

        return view('stats', ['s' => $s, 'schema' => MarketStats::schema($s)]);
    }

    public function indexNowKey(string $key)
    {
        abort_unless(hash_equals(IndexNow::key(), $key), 404);
        return response(IndexNow::key(), 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
