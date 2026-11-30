<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** حاجات لازم تفضل صح عشان قاعدة كاش Cloudflare */
class CacheSafetyTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_logged_in_users_get_marker_cookie_and_lose_it_on_logout(): void
    {
        $user = User::create(['name' => 'سارة', 'email' => 'sara@example.com', 'password' => 'pass-12345', 'role' => 'seeker']);

        $this->get('/')->assertCookieMissing('wz_user');
        $this->post('/login', ['email' => 'sara@example.com', 'password' => 'pass-12345'])->assertCookie('wz_user', '1', false);
        $this->actingAs($user)->get('/account')->assertOk();

        $this->app['auth']->logout();
        $res = $this->withUnencryptedCookie('wz_user', '1')->get('/');
        $this->assertTrue($res->headers->getCookies()[0]->isCleared() || collect($res->headers->getCookies())->contains(fn ($c) => $c->getName() === 'wz_user' && $c->isCleared()));
    }

    public function test_public_forms_still_accept_posts(): void
    {
        Mail::fake();
        $this->post('/alerts', ['email' => 'new@example.com'])->assertStatus(302);
        $this->post('/contact', ['name' => 'أحمد', 'email' => 'a@example.com', 'message' => 'رسالة تجربة للتواصل مع الموقع'])->assertStatus(302);
    }
}
