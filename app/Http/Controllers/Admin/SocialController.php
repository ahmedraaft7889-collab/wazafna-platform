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
