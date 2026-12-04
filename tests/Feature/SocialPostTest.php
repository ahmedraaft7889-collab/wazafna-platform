<?php

namespace Tests\Feature;

use App\Models\Country;
use App\Models\JobListing;
use App\Models\Location;
use App\Models\SocialPost;
use App\Models\User;
use App\Services\Social\X;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SocialPostTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function job(array $attrs = []): JobListing
    {
        $sa = Country::where('code', 'SA')->first();
        $riyadh = Location::firstOrCreate(['slug' => 'riyadh'], ['name' => 'الرياض', 'country_id' => $sa->id]);

        return JobListing::create($attrs + ['title' => 'محاسب في الرياض', 'slug' => 'accountant-riyadh', 'location_id' => $riyadh->id,
            'country_id' => $sa->id, 'salary_min' => 6000, 'published_at' => now()->subMinutes(3)]);
    }

    public function test_posts_new_jobs_once_and_skips_imported_ones(): void
    {
        config(['services.telegram.token' => 'T', 'services.telegram.channel' => '@wazafna', 'services.facebook.page_id' => null]);
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 77]])]);
        $new = $this->job();
        $this->job(['wp_id' => 123]);          // منقولة من الووردبريس
        $this->job(['published_at' => now()->subDays(5)]); // قديمة

        $this->artisan('wazafna:social-post')->assertSuccessful();
        $this->artisan('wazafna:social-post')->assertSuccessful();

        Http::assertSentCount(1);
        Http::assertSent(fn ($r) => str_contains($r['text'], 'محاسب في الرياض') && str_contains($r['text'], '#وظائف_الرياض')
            && str_contains($r['text'], '✨ وظيفة جديدة') && str_contains($r['text'], 'قدّم الآن قبل إغلاق التقديم')
            && $r['reply_markup']['inline_keyboard'][0][0]['url'] === $new->url()
            && str_starts_with($r['reply_markup']['inline_keyboard'][1][0]['url'], 'https://t.me/share/url?'));
        $wa = \App\Services\Social\Telegram::text($new, new \App\Services\Social\Message($new), 'whatsapp');
        $this->assertStringContainsString('*💼 ', $wa);
        $this->assertStringContainsString($new->url(), $wa);
        $this->assertStringNotContainsString('<b>', $wa);
        $this->assertSame('77', SocialPost::where('network', 'telegram')->value('external_id'));
        $this->assertSame(1, SocialPost::where('network', 'whatsapp')->where('status', 'pending')->count());
    }

    public function test_whatsapp_channel_posts_through_waha_including_queued_jobs(): void
    {
        config(['services.telegram.token' => null, 'services.waha.url' => 'https://waha.test/', 'services.waha.key' => 'K',
            'services.waha.session' => 'default', 'services.waha.channel' => '120363000000000000@newsletter']);
        Http::fake(['waha.test/api/sendText' => Http::response(['id' => ['_serialized' => 'true_120363@newsletter_ABC']])]);
        $job = $this->job();
        SocialPost::create(['job_listing_id' => $job->id, 'network' => 'whatsapp', 'status' => 'pending']); // من الطابور اليدوي

        $this->artisan('wazafna:social-post')->assertSuccessful();
        $this->artisan('wazafna:social-post')->assertSuccessful();

        Http::assertSentCount(1);
        Http::assertSent(fn ($r) => $r->url() === 'https://waha.test/api/sendText' && $r->hasHeader('X-Api-Key', 'K')
            && $r['chatId'] === '120363000000000000@newsletter' && $r['session'] === 'default'
            && str_contains($r['text'], '*💼 ') && str_contains($r['text'], $job->url()));
        $row = SocialPost::where('network', 'whatsapp')->sole();
        $this->assertSame('sent', $row->status);
        $this->assertSame('true_120363@newsletter_ABC', $row->external_id);
    }

    public function test_whatsapp_check_lists_admin_channels(): void
    {
        $admin = \App\Models\User::create(['name' => 'A', 'email' => 'wa-admin@example.com', 'password' => 'secret-123', 'role' => 'admin']);
        config(['services.waha.url' => 'https://waha.test', 'services.waha.key' => 'K', 'services.waha.channel' => null]);
        Http::fake([
            'waha.test/api/sessions/default' => Http::response(['name' => 'default', 'status' => 'WORKING']),
            'waha.test/api/default/channels' => Http::response([['id' => '1203@newsletter', 'name' => 'وظفنا', 'role' => 'OWNER'], ['id' => '9@newsletter', 'name' => 'x', 'role' => 'SUBSCRIBER']]),
        ]);
        $this->actingAs($admin)->from('/admin/social/settings')->post('/admin/social/settings/check/whatsapp')
            ->assertSessionHas('ok', fn ($m) => str_contains($m, '1203@newsletter') && ! str_contains($m, '9@newsletter'));
    }

    public function test_failures_are_recorded_and_retried_up_to_three_times(): void
    {
        config(['services.telegram.token' => 'T', 'services.telegram.channel' => '@wazafna']);
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => false, 'description' => 'Bad Request: chat not found'], 400)]);
        $this->job();
        foreach (range(1, 4) as $i) {
            $this->artisan('wazafna:social-post');
        }
        Http::assertSentCount(3);
        $row = SocialPost::where('network', 'telegram')->first();
        $this->assertSame('failed', $row->status);
        $this->assertStringContainsString('chat not found', $row->error);
    }

    public function test_x_oauth1_signature_matches_reference(): void
    {
        // المثال الرسمي من توثيق تويتر لتوقيع OAuth 1.0a (من غير body params)
        config(['services.x' => ['consumer_key' => 'xvz1evFS4wEEPTGEFPHBog', 'consumer_secret' => 'kAcSOqF21Fu85e7zjz7ZN2U4ZRhfV3WpwPAoE3Z7kBw',
            'token' => '370773112-GmHxMAgYyLbNEtIKZeRNFsMKPR9EyMZeS9weJAEb', 'token_secret' => 'LswwdoUaIvS8ltyTt5jkRh4J50vUPVVHtR2YPi5kE']]);
        $h = (new X)->authHeader('POST', 'https://api.x.com/2/tweets', 'abc', 1700000000);
        $this->assertStringStartsWith('OAuth oauth_consumer_key="xvz1evFS4wEEPTGEFPHBog"', $h);
        $base = 'POST&'.rawurlencode('https://api.x.com/2/tweets').'&'.rawurlencode('oauth_consumer_key=xvz1evFS4wEEPTGEFPHBog&oauth_nonce=abc&oauth_signature_method=HMAC-SHA1&oauth_timestamp=1700000000&oauth_token=370773112-GmHxMAgYyLbNEtIKZeRNFsMKPR9EyMZeS9weJAEb&oauth_version=1.0');
        $sig = base64_encode(hash_hmac('sha1', $base, 'kAcSOqF21Fu85e7zjz7ZN2U4ZRhfV3WpwPAoE3Z7kBw&LswwdoUaIvS8ltyTt5jkRh4J50vUPVVHtR2YPi5kE', true));
        $this->assertStringContainsString('oauth_signature="'.rawurlencode($sig).'"', $h);
    }

    public function test_x_message_fits_280(): void
    {
        $job = $this->job(['title' => str_repeat('مطلوب محاسب خبير ', 20)]);
        $short = (new \App\Services\Social\Message($job))->short();
        $len = mb_strlen(preg_replace('#https?://\S+#', str_repeat('x', 23), $short));
        $this->assertLessThanOrEqual(280, $len);
    }

    public function test_admin_social_page_and_whatsapp_queue(): void
    {
        $job = $this->job();
        $post = SocialPost::create(['job_listing_id' => $job->id, 'network' => 'whatsapp', 'status' => 'pending']);
        $admin = User::factory()->create(['role' => 'editor']);
        $this->actingAs($admin)->get('/admin/social')->assertOk()->assertSee('محاسب في الرياض');
        $this->actingAs($admin)->post("/admin/social/{$post->id}/whatsapp/done");
        $this->assertSame('manual', $post->fresh()->status);
    }

    public function test_post_studio_shows_job_data_for_canvas(): void
    {
        $job = $this->job();
        $admin = User::factory()->create(['role' => 'editor']);
        $this->actingAs($admin)->get('/admin/social/studio')->assertOk()->assertSee('window.STUDIO', false)->assertSee($job->url(), false);
        $this->actingAs($admin)->get('/admin/social/studio?q=مهندس')->assertOk()->assertSee('مفيش نتايج');
    }

    public function test_studio_gemini_text_and_background(): void
    {
        $job = $this->job();
        $admin = User::factory()->create(['role' => 'editor']);
        $this->actingAs($admin)->postJson("/admin/social/studio/{$job->id}/ai/text")->assertStatus(422);

        config(['services.gemini.key' => 'test-key']);
        \Illuminate\Support\Facades\Http::fake([
            '*gemini-2.5-flash:generateContent' => \Illuminate\Support\Facades\Http::response(['candidates' => [['content' => ['parts' => [['text' => 'بوست تجريبي']]]]]]),
        ]);
        $this->actingAs($admin)->get('/admin/social/studio')->assertSee('اكتبه بجيميناي');
        $this->actingAs($admin)->postJson("/admin/social/studio/{$job->id}/ai/text", ['style' => 'pro'])->assertOk()->assertJson(['text' => 'بوست تجريبي']);
        $this->actingAs($admin)->postJson("/admin/social/studio/{$job->id}/ai/bg")->assertStatus(405);
        \Illuminate\Support\Facades\Http::assertSent(fn ($r) => $r->hasHeader('x-goog-api-key', 'test-key'));
    }

    public function test_studio_free_backgrounds(): void
    {
        $job = $this->job();
        $admin = User::factory()->create(['role' => 'editor']);
        $this->actingAs($admin)->postJson("/admin/social/studio/{$job->id}/bg/pixabay")->assertStatus(422);

        config(['services.pixabay.key' => 'px', 'services.cf_ai.account' => 'acc', 'services.cf_ai.token' => 'cft']);
        \Illuminate\Support\Facades\Http::fake([
            'pixabay.com/api/*' => \Illuminate\Support\Facades\Http::response(['hits' => [['user' => 'Ali', 'largeImageURL' => 'https://cdn.pixabay.com/a.jpg']]]),
            'cdn.pixabay.com/*' => \Illuminate\Support\Facades\Http::response('IMG', 200, ['Content-Type' => 'image/jpeg']),
            'api.cloudflare.com/*' => \Illuminate\Support\Facades\Http::response(['result' => ['image' => 'QkFTRQ=='], 'success' => true]),
            'image.pollinations.ai/*' => \Illuminate\Support\Facades\Http::response('PNG', 200, ['Content-Type' => 'image/png']),
        ]);
        $this->actingAs($admin)->get('/admin/social/studio')->assertSee('صورة حقيقية (Pixabay)');
        $this->actingAs($admin)->postJson("/admin/social/studio/{$job->id}/bg/pixabay", ['size' => 'story'])->assertOk()
            ->assertJson(['image' => 'data:image/jpeg;base64,'.base64_encode('IMG')])->assertJsonPath('credit', 'صورة: Ali (Pixabay)');
        $this->actingAs($admin)->postJson("/admin/social/studio/{$job->id}/bg/cloudflare")->assertOk()->assertJson(['image' => 'data:image/jpeg;base64,QkFTRQ==']);
        $this->actingAs($admin)->postJson("/admin/social/studio/{$job->id}/bg/pollinations", ['size' => 'story'])->assertOk()->assertJson(['image' => 'data:image/png;base64,'.base64_encode('PNG')]);
        \Illuminate\Support\Facades\Http::assertSent(fn ($r) => str_contains($r->url(), 'pixabay.com/api') && str_contains($r->url(), 'key=px') && str_contains($r->url(), 'orientation=vertical'));
        \Illuminate\Support\Facades\Http::assertSent(fn ($r) => str_contains($r->url(), 'accounts/acc/ai/run/@cf/black-forest-labs/flux-1-schnell') && $r->hasHeader('Authorization', 'Bearer cft') && ! isset($r['seed']));
        \Illuminate\Support\Facades\Http::assertSent(fn ($r) => str_contains($r->url(), 'pollinations') && str_contains($r->url(), 'height=1920'));
    }
}
