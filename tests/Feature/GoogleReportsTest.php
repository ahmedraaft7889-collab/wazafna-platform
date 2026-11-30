<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GoogleReportsTest extends TestCase
{
    use RefreshDatabase;

    private function admin(string $role = 'admin'): User
    {
        return User::create(['name' => 'A', 'email' => $role.'@x.test', 'password' => 'secret-pass-1', 'role' => $role]);
    }

    private function keyJson(): string
    {
        $pk = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        openssl_pkey_export($pk, $pem);

        return json_encode(['type' => 'service_account', 'client_email' => 'reader@wazafna.iam.gserviceaccount.com', 'private_key' => $pem]);
    }

    private function fakeGoogle(): void
    {
        Http::fake([
            'oauth2.googleapis.com/token' => Http::response(['access_token' => 'tok-1', 'expires_in' => 3600]),
            'www.googleapis.com/webmasters/*' => function ($req) {
                $dims = $req['dimensions'] ?? [];
                $row = fn ($k, $c) => ['keys' => $k, 'clicks' => $c, 'impressions' => $c * 20, 'ctr' => 0.05, 'position' => 7.3];

                return Http::response(['rows' => match ($dims[0] ?? null) {
                    null => [['clicks' => 120, 'impressions' => 2400, 'ctr' => 0.05, 'position' => 8.2]],
                    'date' => [$row([now('Asia/Riyadh')->subDay()->toDateString()], 9)],
                    'query' => [$row(['وظائف الرياض'], 40)],
                    'page' => [$row(['https://wazafna.com/jobs/riyadh/arabic-teacher-1'], 30)],
                    'country' => [$row(['sau'], 80)],
                    'device' => [$row(['MOBILE'], 90), $row(['DESKTOP'], 30)],
                }]);
            },
            'analyticsdata.googleapis.com/*:runRealtimeReport' => function ($req) {
                $dims = array_column($req['dimensions'] ?? [], 'name');

                return Http::response(['rows' => [[
                    'dimensionValues' => array_map(fn ($d) => ['value' => match ($d) {
                        'minutesAgo' => '00', 'unifiedScreenName' => 'وظائف جدة الآن', 'countryId' => 'KW', 'country' => 'Kuwait', default => 'mobile',
                    }], $dims),
                    'metricValues' => [['value' => '7']],
                ]]]);
            },
            'analyticsdata.googleapis.com/*' => function ($req) {
                $dims = array_column($req['dimensions'] ?? [], 'name');
                $metrics = array_column($req['metrics'] ?? [], 'name');
                $vals = fn () => array_map(fn () => ['value' => '50'], $metrics);

                return Http::response(['rows' => [[
                    'dimensionValues' => array_map(fn ($d) => ['value' => match ($d) {
                        'date' => now('Asia/Riyadh')->format('Ymd'), 'sessionDefaultChannelGroup' => 'Organic Search',
                        'countryId' => 'EG', 'country' => 'Egypt', 'deviceCategory' => 'mobile', 'pagePath' => '/jobs',
                        'pageTitle' => 'كل الوظائف | وظفنا', default => 'google',
                    }], $dims),
                    'metricValues' => $vals(),
                ]]]);
            },
        ]);
    }

    public function test_pages_show_connect_prompt_before_setup_and_are_admin_only(): void
    {
        $this->actingAs($this->admin())->get('/admin/search-console')->assertOk()->assertSee('لسه ماربطناش');
        $this->get('/admin/analytics')->assertOk()->assertSee('اربط جوجل');
        $this->actingAs($this->admin('editor'))->get('/admin/analytics')->assertForbidden();
    }

    public function test_saving_key_syncs_reports_and_pages_show_numbers(): void
    {
        $this->fakeGoogle();
        $key = $this->keyJson();
        $this->actingAs($this->admin())->put('/admin/google/settings', ['key' => $key, 'site' => 'sc-domain:wazafna.com', 'property' => '558117515'])
            ->assertSessionHasNoErrors()->assertSessionHas('ok');

        $this->assertNotSame($key, DB::table('settings')->where('key', 'google_key')->value('value')); // متشفّر
        Http::assertSent(fn ($r) => str_contains($r->url(), 'sites/sc-domain%3Awazafna.com/searchAnalytics/query'));
        Http::assertSent(fn ($r) => str_contains($r->url(), 'properties/558117515:runReport'));

        $this->get('/admin/search-console')->assertOk()->assertSee('وظائف الرياض')->assertSee('السعودية')->assertSee('موبايل')->assertSee('120');
        $this->get('/admin/analytics')->assertOk()->assertSee('بحث جوجل وغيره')->assertSee('مصر')->assertSee('كل الوظائف')->assertSee('على الموقع دلوقتي')->assertSee('وظائف جدة الآن')->assertSee('الكويت');
        $this->get('/admin/analytics')->assertSee('id="geo-map"', false)->assertSee('geo-data', false)->assertSee('admin-map.js', false);
        $cities = \App\Services\Google\Reports::get('ga.cities');
        $this->assertSame('EG', $cities[0]['cc']);   // المدينة مش معروفة ← مركز الدولة
        $page = $this->get('/admin/google/settings')->assertOk()->assertSee('reader@wazafna.iam.gserviceaccount.com');
        $page->assertDontSee('PRIVATE KEY');
    }

    public function test_bad_key_is_rejected_and_google_errors_are_explained(): void
    {
        $this->actingAs($this->admin())->put('/admin/google/settings', ['key' => '{"hello":1}', 'site' => 'x', 'property' => 'G-123'])
            ->assertSessionHasErrors(['key', 'property']);

        Http::fake([
            'oauth2.googleapis.com/token' => Http::response(['access_token' => 't', 'expires_in' => 3600]),
            '*' => Http::response(['error' => ['message' => 'User does not have sufficient permission']], 403),
        ]);
        $this->put('/admin/google/settings', ['key' => $this->keyJson(), 'site' => 'sc-domain:wazafna.com', 'property' => '558117515'])
            ->assertSessionHas('err');
        $this->get('/admin/search-console')->assertOk()->assertSee('مالوش صلاحية على Search Console');
    }

    public function test_analytics_syncs_every_ten_minutes_and_search_console_hourly(): void
    {
        $events = collect(app(\Illuminate\Console\Scheduling\Schedule::class)->events())->map->command->filter(fn ($c) => str_contains((string) $c, 'google-sync'))->values();
        $this->assertCount(2, $events);
        $this->assertTrue($events->contains(fn ($c) => str_contains($c, '--only=ga')));
        $this->assertTrue($events->contains(fn ($c) => str_contains($c, '--only=gsc')));
    }

    private function seedPlaces(): void
    {
        DB::table('geo_places')->insert([
            ['key' => 'SA|riyadh', 'lat' => 24.688, 'lon' => 46.722, 'src' => 'gn'],
            ['key' => 'SA|jeddah', 'lat' => 21.49, 'lon' => 39.186, 'src' => 'gn'],
            ['key' => 'SA|khobar', 'lat' => 26.279, 'lon' => 50.208, 'src' => 'gn'],
        ]);
    }

    public function test_unknown_cities_are_looked_up_once_on_openstreetmap(): void
    {
        $this->seedPlaces();
        Http::fake(['nominatim.openstreetmap.org/*' => Http::sequence()
            ->push([['lat' => '26.4207', 'lon' => '50.0888']])   // Qurayyat Al Ulya
            ->push([])->push([])]);                              // Nowhere: city ثم q
        $rows = [['d' => ['Riyadh', 'SA'], 'm' => [5]], ['d' => ['Qurayyat Al Ulya', 'SA'], 'm' => [2]], ['d' => ['Nowhere', 'SA'], 'm' => [1]], ['d' => ['(not set)', 'SA'], 'm' => [4]]];
        $this->assertSame(1, \App\Support\Geo::resolveMissing($rows));
        Http::assertSentCount(3);   // الرياض معروفة و(not set) مابنسألش عنها
        Http::assertSent(fn ($r) => str_contains($r->url(), 'countrycodes=sa') && $r->hasHeader('User-Agent'));
        $this->assertTrue(\App\Support\Geo::locate('Qurayyat Al Ulya', 'SA')[2]);
        $this->assertSame(['key' => 'SA|nowhere', 'lat' => null], (array) DB::table('geo_places')->where('key', 'SA|nowhere')->first(['key', 'lat']));

        // المرة الجاية مابنسألش تاني عن اللي اتحفظ (لقيناه أو لأ)
        \App\Support\Geo::resolveMissing($rows);
        Http::assertSentCount(3);
    }

    public function test_geo_locates_google_city_names_and_merges_points(): void
    {
        $this->seedPlaces();
        $this->assertSame([24.688, 46.722, true], \App\Support\Geo::locate('Riyadh', 'SA'));
        $this->assertTrue(\App\Support\Geo::locate('Al Khobar', 'SA')[2]);
        $this->assertFalse(\App\Support\Geo::locate('(not set)', 'SA')[2]);   // مركز السعودية
        $this->assertNull(\App\Support\Geo::locate('x', 'ZZ'));

        $pts = \App\Support\Geo::points([
            ['d' => ['Jeddah', 'SA'], 'm' => [5]], ['d' => ['Riyadh', 'SA'], 'm' => [9]],
            ['d' => ['(not set)', 'SA'], 'm' => [2]], ['d' => ['Nowhere', 'SA'], 'm' => [1]],
        ]);
        $this->assertSame(['الرياض', 'جدة', ''], array_column($pts, 'city'));
        $this->assertSame(3, $pts[2]['n']);   // اللي مالهمش مدينة اتجمعوا على الدولة
        $this->assertSame('السعودية', $pts[0]['country']);
    }

    public function test_sync_command_does_nothing_without_key(): void
    {
        Http::fake();
        $this->artisan('wazafna:google-sync')->assertSuccessful();
        Http::assertNothingSent();
    }
}
