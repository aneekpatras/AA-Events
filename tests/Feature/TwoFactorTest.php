<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureTwoFactorVerified;
use App\Mail\TwoFactorCodeMail;
use App\Models\User;
use App\Services\TwoFactorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class TwoFactorTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->superAdmin()->create();
    }

    private string $panel;

    protected function setUp(): void
    {
        parent::setUp();
        $this->panel = '/'.config('app.admin_path');
    }

    /** Log in as $user and grab the code emailed to them. */
    private function loginAndGetCode(User $user): string
    {
        Mail::fake();
        $this->actingAs($user)->get($this->panel.'/verify')->assertOk();

        $code = null;
        Mail::assertSent(TwoFactorCodeMail::class, function ($mail) use (&$code) {
            $code = $mail->code;

            return true;
        });

        return $code;
    }

    public function test_logged_in_admin_is_sent_to_verification_before_the_panel(): void
    {
        $this->actingAs($this->admin())
            ->get($this->panel)
            ->assertRedirect(route('two-factor.challenge'));
    }

    public function test_guest_is_sent_to_login(): void
    {
        $this->get($this->panel.'/verify')->assertRedirect($this->panel.'/login');
    }

    public function test_code_is_6_digits_emailed_and_stored_hashed(): void
    {
        $user = $this->admin();
        $code = $this->loginAndGetCode($user);

        $this->assertMatchesRegularExpression('/^\d{6}$/', $code);

        $stored = $user->fresh()->twoFactorCode;
        $this->assertNotSame($code, $stored->code_hash);
        $this->assertTrue(Hash::check($code, $stored->code_hash));
        $this->assertTrue($stored->expires_at->between(now()->addMinutes(9), now()->addMinutes(10)->addSecond()));
    }

    public function test_correct_code_unlocks_panel_and_is_single_use(): void
    {
        $user = $this->admin();
        $code = $this->loginAndGetCode($user);

        $this->actingAs($user)->post(route('two-factor.verify'), ['code' => $code])
            ->assertSessionHasNoErrors()
            ->assertSessionHas(EnsureTwoFactorVerified::SESSION_KEY, $user->id);

        $this->assertNull($user->fresh()->twoFactorCode); // consumed

        // The same code can't be reused from a fresh session.
        $this->flushSession();
        $this->actingAs($user)->post(route('two-factor.verify'), ['code' => $code])
            ->assertSessionHasErrors('code')
            ->assertSessionMissing(EnsureTwoFactorVerified::SESSION_KEY);
    }

    public function test_wrong_code_is_rejected(): void
    {
        $user = $this->admin();
        $this->loginAndGetCode($user);

        $this->actingAs($user)->post(route('two-factor.verify'), ['code' => '000000'])
            ->assertSessionHasErrors('code')
            ->assertSessionMissing(EnsureTwoFactorVerified::SESSION_KEY);
    }

    public function test_expired_code_is_rejected(): void
    {
        $user = $this->admin();
        $code = $this->loginAndGetCode($user);

        $this->travel(11)->minutes();

        $this->actingAs($user)->post(route('two-factor.verify'), ['code' => $code])
            ->assertSessionHasErrors('code')
            ->assertSessionMissing(EnsureTwoFactorVerified::SESSION_KEY);
    }

    public function test_five_wrong_attempts_lock_for_15_minutes_even_with_right_code(): void
    {
        $user = $this->admin();
        $code = $this->loginAndGetCode($user);

        for ($i = 0; $i < 5; $i++) {
            $this->actingAs($user)->post(route('two-factor.verify'), ['code' => '111111']);
        }

        // Locked: the correct code is refused...
        $this->actingAs($user)->post(route('two-factor.verify'), ['code' => $code])
            ->assertSessionHasErrors('code')
            ->assertSessionMissing(EnsureTwoFactorVerified::SESSION_KEY);

        // ...and a resend is refused too.
        $this->post(route('two-factor.resend'))->assertSessionHasErrors('code');

        // After 15 minutes the lock ends and a new code works.
        $this->travel(16)->minutes();
        Mail::fake();
        $this->post(route('two-factor.resend'))->assertSessionHas('status');

        $newCode = null;
        Mail::assertSent(TwoFactorCodeMail::class, function ($mail) use (&$newCode) {
            $newCode = $mail->code;

            return true;
        });

        $this->post(route('two-factor.verify'), ['code' => $newCode])
            ->assertSessionHas(EnsureTwoFactorVerified::SESSION_KEY, $user->id);
    }

    public function test_resend_has_a_60_second_cooldown(): void
    {
        $user = $this->admin();
        $this->loginAndGetCode($user);

        $this->post(route('two-factor.resend'))->assertSessionHasErrors('code');

        $this->travel(61)->seconds();
        Mail::fake();
        $this->post(route('two-factor.resend'))->assertSessionHas('status');
        Mail::assertSent(TwoFactorCodeMail::class, 1);
    }

    public function test_resend_does_not_reset_the_attempt_counter(): void
    {
        $user = $this->admin();
        $this->loginAndGetCode($user);

        for ($i = 0; $i < 3; $i++) {
            $this->actingAs($user)->post(route('two-factor.verify'), ['code' => '111111']);
        }

        $this->travel(61)->seconds();
        Mail::fake();
        $this->post(route('two-factor.resend'));

        $this->assertSame(3, $user->fresh()->twoFactorCode->attempts);
    }

    public function test_remember_device_skips_the_code_next_time(): void
    {
        $user = $this->admin();
        $code = $this->loginAndGetCode($user);

        $response = $this->actingAs($user)->post(route('two-factor.verify'), ['code' => $code, 'remember_device' => '1']);
        $response->assertCookie(TwoFactorService::TRUST_COOKIE);

        $this->assertDatabaseCount('trusted_devices', 1);
        $this->assertDatabaseMissing('trusted_devices', ['token_hash' => '']);

        // New session, same browser cookie => no code needed.
        $cookie = $response->getCookie(TwoFactorService::TRUST_COOKIE, false);
        $this->flushSession();
        $this->actingAs($user)
            ->withUnencryptedCookie(TwoFactorService::TRUST_COOKIE, $cookie->getValue())
            ->get($this->panel)
            ->assertOk();
    }

    public function test_trusted_device_expires_after_30_days(): void
    {
        $user = $this->admin();
        $cookie = app(TwoFactorService::class)->trustDevice($user, 'phpunit');

        $this->assertTrue(app(TwoFactorService::class)->isTrusted($user, $cookie));

        $this->travel(31)->days();
        $this->assertFalse(app(TwoFactorService::class)->isTrusted($user, $cookie));
    }

    public function test_trusted_cookie_of_another_user_is_not_accepted(): void
    {
        $a = $this->admin();
        $b = $this->admin();
        $cookie = app(TwoFactorService::class)->trustDevice($a, 'phpunit');

        $this->assertFalse(app(TwoFactorService::class)->isTrusted($b, $cookie));
    }
}
