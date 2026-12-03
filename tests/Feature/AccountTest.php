<?php

namespace Tests\Feature;

use App\Mail\ResetPasswordMail;
use App\Models\Category;
use App\Models\Country;
use App\Models\JobListing;
use App\Models\Subscriber;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_forgot_password_sends_arabic_link_and_resets(): void
    {
        Mail::fake();
        $user = User::create(['name' => 'سارة', 'email' => 'sara@example.com', 'password' => 'old-password', 'role' => 'seeker']);

        $this->get('/login')->assertSee('نسيت كلمة المرور؟');
        $this->get('/admin/login')->assertSee('نسيت كلمة المرور؟');
        $this->post('/forgot-password', ['email' => 'sara@example.com'])->assertSessionHas('ok');
        $this->post('/forgot-password', ['email' => 'nobody@example.com'])->assertSessionHas('ok'); // نفس الرد
        Mail::assertSent(ResetPasswordMail::class, 1);

        $token = Password::createToken($user);
        $this->get("/reset-password/{$token}?email=sara@example.com")->assertOk()->assertSee('كلمة مرور جديدة');
        $this->post('/reset-password', ['token' => $token, 'email' => 'sara@example.com', 'password' => 'new-password-1', 'password_confirmation' => 'new-password-1'])
            ->assertRedirect('/login');
        $this->assertTrue(Hash::check('new-password-1', $user->fresh()->password));
    }

    public function test_seeker_edits_profile_and_password_and_sees_alert_status(): void
    {
        $user = User::create(['name' => 'علي', 'email' => 'ali@example.com', 'password' => 'secret-123', 'role' => 'seeker']);
        Subscriber::create(['email' => 'ali@example.com', 'frequency' => 'daily', 'confirmed_at' => now()]);

        $this->actingAs($user)->get('/account')->assertOk()->assertSee('بياناتي')->assertSee('شغّالة')->assertSee('غيّر المجال أو المدينة');
        $this->put('/account/profile', ['name' => 'علي محمد', 'email' => 'ali2@example.com'])->assertSessionHas('ok');
        $this->assertSame('علي محمد', $user->fresh()->name);

        $this->put('/account/password', ['current_password' => 'wrong', 'password' => 'x12345678', 'password_confirmation' => 'x12345678'])
            ->assertSessionHasErrorsIn('pw', 'current_password');
        $this->put('/account/password', ['current_password' => 'secret-123', 'password' => 'x12345678', 'password_confirmation' => 'x12345678'])->assertSessionHas('ok');
        $this->assertTrue(Hash::check('x12345678', $user->fresh()->password));
    }

    public function test_alert_signup_survives_mail_server_failure(): void
    {
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('mail down'));
        $this->from('/jobs')->post('/alerts', ['email' => 'x@example.com', 'newsletter' => 0])
            ->assertRedirect()->assertSessionHas('alert_bad');
        $this->assertDatabaseHas('subscribers', ['email' => 'x@example.com']);
    }

    public function test_job_shows_on_every_field_it_belongs_to(): void
    {
        $sa = Country::where('code', 'SA')->first();
        $edu = Category::firstOrCreate(['slug' => 'education'], ['name' => 'التعليم']);
        $gov = Category::firstOrCreate(['slug' => 'government'], ['name' => 'حكومية']);
        $job = JobListing::create(['title' => 'معلم في وزارة التعليم', 'slug' => 'moe-teacher', 'category_id' => $edu->id, 'country_id' => $sa->id, 'published_at' => now()]);
        $job->categories()->syncWithoutDetaching([$gov->id]);

        $this->get('/field/government')->assertOk()->assertSee('معلم في وزارة التعليم');
        $this->get('/field/education')->assertOk()->assertSee('معلم في وزارة التعليم');
        $this->get('/jobs?field[]=government')->assertOk()->assertSee('معلم في وزارة التعليم');
        $this->assertSame(1, Category::withCount('jobs')->find($gov->id)->jobs_count);

        $job->update(['category_id' => $gov->id]); // تغيير الأساسي بيشيل القديم
        $this->assertEqualsCanonicalizing([$gov->id], $job->categories()->pluck('categories.id')->all());
    }

    public function test_admin_saves_smtp_settings_and_site_switches_to_smtp(): void
    {
        $admin = User::create(['name' => 'أحمد', 'email' => 'admin@example.com', 'password' => 'secret-123', 'role' => 'admin']);
        $this->actingAs($admin)->get('/admin/mail/settings')->assertOk()->assertSee('smtp-relay.brevo.com', false)->assertSee('info@wazafna.com');
        $this->put('/admin/mail/settings', ['s' => ['mail_host' => 'smtp-relay.brevo.com', 'mail_port' => '587', 'mail_username' => 'u@x.test', 'mail_password' => 'key-123456',
            'mail_from_address' => 'info@wazafna.com', 'mail_from_name' => 'وظفنا']])->assertSessionHas('ok');
        $this->assertDatabaseHas('settings', ['key' => 'mail_password']);
        $this->assertStringNotContainsString('key-123456', (string) \DB::table('settings')->where('key', 'mail_password')->value('value'));

        config(['mail.default' => 'sendmail']);
        \App\Support\Settings::apply();
        $this->assertSame('smtp', config('mail.default'));
        $this->assertSame('info@wazafna.com', config('mail.from.address'));
        $this->get('/admin/mail/settings')->assertSee('••••3456');
    }

    public function test_seeker_opening_admin_is_sent_to_admin_login_not_403(): void
    {
        $seeker = User::create(['name' => 'س', 'email' => 's@example.com', 'password' => 'secret-123', 'role' => 'seeker']);
        $this->actingAs($seeker)->get('/admin')->assertRedirect('/admin/login')->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_password_fields_get_show_toggle_only_where_needed(): void
    {
        $this->get('/login')->assertOk()->assertSee('pw-eye', false);
        $this->get('/')->assertOk()->assertDontSee('pw-eye', false);
    }

    public function test_seeker_can_save_and_track_applied_jobs(): void
    {
        $sa = Country::where('code', 'SA')->first();
        $job = JobListing::create([
            'title' => 'مهندس شبكات في الرياض', 'slug' => 'network-engineer',
            'country_id' => $sa->id, 'apply_url' => 'https://example.com/apply', 'published_at' => now(),
        ]);

        $this->post(route('account.jobs.save', $job))->assertRedirect('/login');

        $seeker = User::create(['name' => 'كريم', 'email' => 'kareem@example.com', 'password' => 'secret-123', 'role' => 'seeker']);
        $this->actingAs($seeker)->post(route('account.jobs.save', $job))->assertRedirect();
        $this->assertDatabaseHas('saved_jobs', ['user_id' => $seeker->id, 'job_listing_id' => $job->id]);

        $this->actingAs($seeker)->post(route('account.jobs.apply', $job))->assertRedirect();
        $this->assertDatabaseHas('job_applications', ['user_id' => $seeker->id, 'job_listing_id' => $job->id]);

        $this->actingAs($seeker)->get('/account')->assertOk()
            ->assertSee('الوظائف المحفوظة (1)')
            ->assertSee('سجل التقديمات (1)')
            ->assertSee('مهندس شبكات في الرياض');

        // الصفحة العامة بتتخصّص بس لما كوكي wz_user موجودة (يعني Cloudflare عدّاها من غير كاش)
        $this->actingAs($seeker)->withUnencryptedCookie('wz_user', '1')->get($job->url())->assertOk()
            ->assertSee('محفوظة ✓')
            ->assertSee('قدّمت عليها ✓');

        // إعادة الضغط بتشيل الحفظ والتقديم
        $this->actingAs($seeker)->post(route('account.jobs.save', $job))->assertRedirect();
        $this->actingAs($seeker)->post(route('account.jobs.apply', $job))->assertRedirect();
        $this->assertDatabaseMissing('saved_jobs', ['user_id' => $seeker->id, 'job_listing_id' => $job->id]);
        $this->assertDatabaseMissing('job_applications', ['user_id' => $seeker->id, 'job_listing_id' => $job->id]);
    }
}
