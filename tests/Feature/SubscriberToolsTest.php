<?php

namespace Tests\Feature;

use App\Mail\ConfirmSubscription;
use App\Models\Subscriber;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SubscriberToolsTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function admin(): User
    {
        return User::create(['name' => 'A', 'email' => 'admin@x.test', 'password' => 'secret-pass-1', 'role' => 'admin']);
    }

    private function pending(string $email, int $daysOld): Subscriber
    {
        $s = Subscriber::create(['email' => $email]);
        $s->timestamps = false;
        $s->forceFill(['created_at' => now()->subDays($daysOld), 'updated_at' => now()->subDays($daysOld)])->save();

        return $s->fresh();
    }

    public function test_spam_guard_blocks_bots_and_fake_emails(): void
    {
        Mail::fake();
        $this->post('/alerts', ['email' => 'bot@example.com', '_h' => ''])->assertSessionHas('alert_bad');
        $this->post('/alerts', ['email' => 'x@mailinator.com'])->assertSessionHas('alert_bad');
        $this->post('/alerts', ['email' => 'a.b.c.d@gmail.com'])->assertSessionHas('alert_bad');
        $this->post('/register', ['name' => 'Bot', 'email' => 'bot2@example.com', 'password' => 'secret-pass-1', 'password_confirmation' => 'secret-pass-1', '_h' => 'nope'])
            ->assertSessionHasErrors('email');
        $this->assertSame(0, Subscriber::count());
        $this->assertSame(0, User::where('email', 'bot2@example.com')->count());
        Mail::assertNothingSent();

        $this->post('/alerts', ['email' => 'real@example.com'])->assertSessionHas('alert_ok');
        Mail::assertSent(ConfirmSubscription::class, 1);
    }

    public function test_confirmation_is_sent_at_most_once_a_day(): void
    {
        Mail::fake();
        $this->post('/alerts', ['email' => 'once@example.com']);
        $this->post('/alerts', ['email' => 'once@example.com']);
        Mail::assertSent(ConfirmSubscription::class, 1);

        $s = Subscriber::firstWhere('email', 'once@example.com');
        $this->actingAs($this->admin())->post("/admin/subscribers/{$s->id}/resend")->assertSessionHas('error');
        Mail::assertSent(ConfirmSubscription::class, 1);

        $this->travel(25)->hours();
        $this->post("/admin/subscribers/{$s->id}/resend")->assertSessionHas('ok');
        $this->post("/admin/subscribers/{$s->id}/resend")->assertSessionHas('error');
        Mail::assertSent(ConfirmSubscription::class, 2);
    }

    public function test_resend_all_purge_stale_and_counts(): void
    {
        Mail::fake();
        $this->pending('old@example.com', 10);
        $this->pending('two-days@example.com', 2);
        $this->pending('fresh@example.com', 0);
        Subscriber::create(['email' => 'ok@example.com', 'confirmed_at' => now()]);
        $admin = $this->admin();

        $this->actingAs($admin)->get('/admin/subscribers')->assertOk()
            ->assertSee('المشتركين دلوقتي')->assertSee('مستنيين تأكيد من أكتر من 7 أيام')->assertSee('إعادة إرسال التأكيد للكل (2)');

        $this->post('/admin/subscribers/resend-all')->assertSessionHas('ok');
        Mail::assertSent(ConfirmSubscription::class, 2);
        $this->post('/admin/subscribers/resend-all');
        Mail::assertSent(ConfirmSubscription::class, 2);

        $this->post('/admin/subscribers/purge-stale')->assertSessionHas('ok');
        $this->assertFalse(Subscriber::where('email', 'old@example.com')->exists());
        $this->assertSame(3, Subscriber::count());
    }
}
