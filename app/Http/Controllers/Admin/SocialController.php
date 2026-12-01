<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SocialPost;
use App\Services\Social\Message;
use App\Services\Social\Poster;

/** النشر على السوشيال: حالة كل شبكة، الأخطاء، وطابور واتساب */
class SocialController extends Controller
{
    public function index(Poster $poster)
    {
        $whatsapp = SocialPost::with(['job.company', 'job.location', 'job.country', 'job.category'])
            ->where('network', 'whatsapp')->where('status', 'pending')->latest('id')->take(30)->get()
            ->filter(fn ($p) => $p->job)->map(fn ($p) => ['post' => $p, 'text' => \App\Services\Social\Telegram::text($p->job, new Message($p->job), 'whatsapp')]);

        return view('admin.social.index', [
            'networks' => collect($poster->networks())->map(fn ($n, $k) => [
                'enabled' => $n->enabled(),
                'sent' => SocialPost::where('network', $k)->where('status', 'sent')->where('sent_at', '>=', now()->subDay())->count(),
                'failed' => SocialPost::where('network', $k)->where('status', 'failed')->count(),
            ]),
            'whatsapp' => $whatsapp,
            'whatsappUrl' => config('services.whatsapp.channel_url'),
            'recent' => SocialPost::with('job')->where('network', '!=', 'whatsapp')->latest('updated_at')->take(40)->get(),
        ]);
    }

    /** استوديو البوستات: صورة + نص جاهزين لأي وظيفة (الرسم في المتصفح) */
    public function studio(\Illuminate\Http\Request $request)
    {
        $q = trim((string) $request->query('q'));
        $jobs = \App\Models\JobListing::published()->with(['company', 'location', 'country', 'category'])
            ->when($q !== '', fn ($w) => $w->where('title', 'like', '%'.$q.'%'))
            ->latest('published_at')->take(40)->get();
        $job = $request->integer('job') ? \App\Models\JobListing::with(['company', 'location', 'country', 'category'])->find($request->integer('job')) : $jobs->first();

        return view('admin.social.studio', ['jobs' => $jobs, 'job' => $job, 'q' => $q, 'data' => $job ? self::studioData($job) : null, 'ai' => \App\Services\Studio\Gemini::enabled(), 'bgs' => \App\Services\Studio\Backgrounds::available()]);
    }

    /** جيميناي: نص البوست أو خلفية للصورة */
    public function studioAi(\Illuminate\Http\Request $request, \App\Models\JobListing $job, string $kind)
    {
        if (! \App\Services\Studio\Gemini::enabled()) {
            return response()->json(['error' => 'حط مفتاح جيميناي الأول من «مفاتيح الشبكات».'], 422);
        }
        $job->loadMissing(['company', 'location', 'country', 'category']);
        $data = self::studioData($job);
        try {
            return response()->json(['text' => \App\Services\Studio\Gemini::copy($data, (string) $request->input('style', 'friendly'))]);
        } catch (\Illuminate\Http\Client\RequestException $e) {
            $msg = $e->response->json('error.message') ?: 'HTTP '.$e->response->status();
            \Illuminate\Support\Facades\Log::warning('gemini '.$kind.': '.$e->response->status().' '.\Illuminate\Support\Str::limit($e->response->body(), 500));
            if ($e->response->status() === 429) {
                $msg = 'الحصة خلصت أو الموديل ده مش متاح في الباقة المجانية (رسم الصور في جيميناي محتاج تفعيل الدفع في Google AI Studio). التفاصيل: '.$msg;
            }

            return response()->json(['error' => 'جيميناي رفض الطلب: '.\Illuminate\Support\Str::limit($msg, 200)], 422);
        } catch (\Throwable $e) {
            return response()->json(['error' => 'مقدرتش أوصل لجيميناي: '.\Illuminate\Support\Str::limit($e->getMessage(), 200)], 422);
        }
    }

    /** خلفية مجانية: Pixabay أو Cloudflare Workers AI أو Pollinations */
    public function studioBg(\Illuminate\Http\Request $request, \App\Models\JobListing $job, string $source)
    {
        if (! (\App\Services\Studio\Backgrounds::available()[$source] ?? false)) {
            return response()->json(['error' => 'حط مفاتيح المصدر ده الأول من «مفاتيح الشبكات».'], 422);
        }
        $job->loadMissing(['company', 'location', 'country', 'category']);
        try {
            return response()->json(\App\Services\Studio\Backgrounds::fetch($source, self::studioData($job), (string) $request->input('size', 'sq'), $request->integer('n')));
        } catch (\Illuminate\Http\Client\RequestException $e) {
            \Illuminate\Support\Facades\Log::warning("studio bg $source: ".$e->response->status().' '.\Illuminate\Support\Str::limit($e->response->body(), 500));
            $msg = $e->response->json('error.message') ?: $e->response->json('errors.0.message') ?: $e->response->json('error') ?: 'HTTP '.$e->response->status();

            return response()->json(['error' => \App\Services\Studio\Backgrounds::SOURCES[$source].' رفض الطلب: '.\Illuminate\Support\Str::limit(is_string($msg) ? $msg : json_encode($msg), 200)], 422);
        } catch (\Throwable $e) {
            return response()->json(['error' => 'مقدرتش أجيب الصورة: '.\Illuminate\Support\Str::limit(preg_replace('/key=[^&\s]+/', 'key=***', $e->getMessage()), 200)], 422);
        }
    }

    /** @return array<string, mixed> */
    public static function studioData(\App\Models\JobListing $job): array
    {
        $logo = $job->company?->logo;
        $local = $logo && ! str_starts_with($logo, 'http') ? '/'.ltrim($logo, '/') : ($logo && str_starts_with($logo, url('/')) ? substr($logo, strlen(url('/'))) : null);
        $m = new Message($job);

        return [
            'title' => $job->title,
            'company' => $job->company?->name,
            'logo' => $local,
            'city' => $job->location?->name,
            'country' => $job->country?->name,
            'place' => $job->placeLabel(),
            'salary' => $job->salaryLabel(),
            'type' => $job->typeLabel(),
            'category' => $job->category?->name,
            'category_slug' => $job->category?->slug,
            'urgent' => $job->isUrgent(),
            'tasks' => array_values(array_slice((array) $job->tasks, 0, 4)),
            'reqs' => array_values(array_slice((array) $job->requirements, 0, 4)),
            'perks' => array_values(array_slice((array) $job->perks, 0, 4)),
            'url' => $job->url(),
            'tags' => $m->hashtags,
            'photo' => $job->country && is_file(public_path('images/countries/'.$job->country->slug.'.avif')) ? '/images/countries/'.$job->country->slug.'.avif' : null,
        ];
    }

    public function retry(SocialPost $post, Poster $poster)
    {
        $net = $poster->networks()[$post->network] ?? null;
        abort_unless($net && $net->enabled() && $post->job, 404);
        $ok = $poster->postOne($post->job, $post->network, $net);

        return back()->with('ok', $ok ? 'اتنشرت.' : 'لسه فاشلة: '.$post->fresh()->error);
    }

    public function whatsapp(SocialPost $post, string $action)
    {
        abort_unless($post->network === 'whatsapp' && in_array($action, ['done', 'skip'], true), 404);
        $post->update($action === 'done' ? ['status' => 'manual', 'sent_at' => now()] : ['status' => 'skipped']);

        return back();
    }
}
