<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SocialSettingsTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role = 'admin'): User
    {
        return User::create(['name' => 'A', 'email' => $role.'@x.test', 'password' => 'secret-pass-1', 'role' => $role]);
    }

    public function test_admin_saves_keys_encrypted_and_they_override_env(): void
    {
        config(['services.telegram.token' => null]);
        $this->actingAs($this->user())->put('/admin/social/settings', ['s' => [
            'telegram_token' => '123:ABC-secret-token', 'telegram_channel' => '@wazafnaa', 'facebook_page_id' => '604448860211828',
        ]])->assertSessionHasNoErrors();

        $raw = DB::table('settings')->where('key', 'telegram_token')->value('value');
        $this->assertNotEquals('123:ABC-secret-token', $raw);           // متشفّر
        $this->assertSame('123:ABC-secret-token', config('services.telegram.token'));

        config(['services.telegram.token' => null]);
        Settings::apply();                                               // طلب جديد
        $this->assertSame('123:ABC-secret-token', config('services.telegram.token'));

        // الصفحة مابتعرضش السر، آخر 4 حروف بس
        $this->get('/admin/social/settings')->assertOk()->assertDontSee('123:ABC-secret-token')->assertSee('••••oken');
    }

    public function test_empty_secret_keeps_old_value_and_clear_removes_it(): void
    {
        $admin = $this->user();
        Settings::put('facebook_token', 'EAAold-token');
        $this->actingAs($admin)->put('/admin/social/settings', ['s' => ['facebook_token' => '']]);
        $this->assertTrue(Settings::has('facebook_token'));

        $this->actingAs($admin)->put('/admin/social/settings', ['s' => [], 'clear' => ['facebook_token' => 1]]);
        $this->assertFalse(Settings::has('facebook_token'));
    }

    public function test_editors_cannot_see_keys(): void
    {
        $this->actingAs($this->user('editor'))->get('/admin/social/settings')->assertForbidden();
    }

    public function test_bad_channel_is_rejected(): void
    {
        $this->actingAs($this->user())->put('/admin/social/settings', ['s' => ['telegram_channel' => 't.me/wazafnaa']])
            ->assertSessionHasErrors('s.telegram_channel');
    }

    public function test_facebook_check_swaps_user_token_for_page_token(): void
    {
        $admin = $this->user();
        Settings::put('facebook_page_id', '604');
        Settings::put('facebook_token', 'EAAsystem');
        Http::fake([
            'graph.facebook.com/v21.0/me*' => Http::response(['id' => '999', 'name' => 'Ahmed']),
            'graph.facebook.com/v21.0/604*' => Http::response(['name' => 'وظفنا', 'access_token' => 'EAApage', 'id' => '604']),
        ]);
        $this->actingAs($admin)->post('/admin/social/settings/check/facebook')->assertSessionHas('ok');
        $this->assertSame('EAApage', config('services.facebook.token'));
    }

    public function test_telegram_check_reports_bot_not_admin(): void
    {
        Settings::put('telegram_token', '1:T');
        Settings::put('telegram_channel', '@wazafnaa');
        Http::fake([
            'api.telegram.org/bot1:T/getMe' => Http::response(['ok' => true, 'result' => ['id' => 5, 'username' => 'wazafna_bot']]),
            'api.telegram.org/bot1:T/getChatMember*' => Http::response(['ok' => true, 'result' => ['status' => 'member']]),
        ]);
        $this->actingAs($this->user())->post('/admin/social/settings/check/telegram')->assertSessionHas('err');
    }
}
