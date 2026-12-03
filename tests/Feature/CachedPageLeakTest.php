<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** الصفحات العامة بتتكاش في Cloudflare: ماينفعش تترسم بحساب حد إلا لو الطلب معدّي من غير كاش (كوكي wz_user) */
class CachedPageLeakTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_logged_in_request_without_bypass_cookie_renders_as_guest(): void
    {
        $admin = User::create(['name' => 'Team', 'email' => 'leak-admin@example.com', 'password' => 'secret-123', 'role' => 'admin']);

        $this->actingAs($admin)->get('/')
            ->assertOk()
            ->assertDontSee('لوحة التحكم')
            ->assertSee('إنشاء حساب')
            ->assertCookie('wz_user');
    }

    public function test_logged_in_request_with_bypass_cookie_is_personalised(): void
    {
        $admin = User::create(['name' => 'Team', 'email' => 'leak-admin2@example.com', 'password' => 'secret-123', 'role' => 'admin']);

        $this->actingAs($admin)->withUnencryptedCookie('wz_user', '1')->get('/')
            ->assertOk()
            ->assertSee('لوحة التحكم');
    }
}
