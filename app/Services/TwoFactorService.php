<?php

namespace App\Services;

use App\Mail\TwoFactorCodeMail;
use App\Models\TrustedDevice;
use App\Models\TwoFactorCode;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Email-code two-step verification for the admin panel.
 *
 * Rules (see brief): 6-digit cryptographically random code, stored HASHED,
 * valid 10 minutes, single use, 5 wrong attempts => locked for 15 minutes,
 * resend allowed once every 60 seconds, optional "trust this device" for 30 days.
 */
class TwoFactorService
{
    public const CODE_TTL_MINUTES = 10;
    public const MAX_ATTEMPTS = 5;
    public const LOCK_MINUTES = 15;
    public const RESEND_COOLDOWN_SECONDS = 60;
    public const TRUST_DAYS = 30;
    public const TRUST_COOKIE = 'aa_trusted_device';

    public const OK = 'ok';
    public const INVALID = 'invalid';
    public const EXPIRED = 'expired';
    public const LOCKED = 'locked';

    /** Seconds the user must still wait before asking for another code (0 = can resend now). */
    public function resendWaitSeconds(User $user): int
    {
        $record = $user->twoFactorCode()->first();

        if (! $record?->last_sent_at) {
            return 0;
        }

        return max(0, self::RESEND_COOLDOWN_SECONDS - (int) $record->last_sent_at->diffInSeconds(now(), true));
    }

    /** Minutes left on a lock-out (0 if not locked). */
    public function lockedMinutes(User $user): int
    {
        $locked = $user->twoFactorCode()->first()?->locked_until;

        return ($locked && $locked->isFuture()) ? (int) ceil(now()->diffInSeconds($locked, true) / 60) : 0;
    }

    /**
     * Create and email a fresh code. Returns false if blocked by lock-out or resend cooldown.
     * The email is sent immediately (not queued) so the plain code is never written to the jobs table.
     */
    public function sendCode(User $user): bool
    {
        if ($this->lockedMinutes($user) > 0 || $this->resendWaitSeconds($user) > 0) {
            return false;
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $existing = $user->twoFactorCode()->first();

        // Attempts are deliberately NOT reset on resend (otherwise "resend" would bypass the 5-try limit),
        // unless a previous lock-out has already expired.
        $attempts = ($existing && $existing->locked_until && $existing->locked_until->isPast()) ? 0 : ($existing->attempts ?? 0);

        TwoFactorCode::updateOrCreate(['user_id' => $user->id], [
            'code_hash' => Hash::make($code),
            'expires_at' => now()->addMinutes(self::CODE_TTL_MINUTES),
            'attempts' => $attempts,
            'locked_until' => null,
            'last_sent_at' => now(),
        ]);

        Mail::to($user->email)->send(new TwoFactorCodeMail($user, $code, self::CODE_TTL_MINUTES));

        return true;
    }

    /** Check a submitted code. Single use: it is deleted on success. */
    public function verify(User $user, string $input): string
    {
        $record = $user->twoFactorCode()->first();

        if (! $record) {
            return self::EXPIRED;
        }

        if ($record->locked_until && $record->locked_until->isFuture()) {
            return self::LOCKED;
        }

        if ($record->expires_at->isPast()) {
            return self::EXPIRED;
        }

        if (Hash::check(preg_replace('/\D+/', '', $input), $record->code_hash)) {
            $record->delete(); // single use

            return self::OK;
        }

        $record->attempts++;

        if ($record->attempts >= self::MAX_ATTEMPTS) {
            $record->locked_until = now()->addMinutes(self::LOCK_MINUTES);
            $record->attempts = 0;
            $record->save();

            return self::LOCKED;
        }

        $record->save();

        return self::INVALID;
    }

    public function attemptsLeft(User $user): int
    {
        return max(0, self::MAX_ATTEMPTS - (int) ($user->twoFactorCode()->value('attempts') ?? 0));
    }

    /** Create a trusted-device token; returns the raw cookie value "userId|token". */
    public function trustDevice(User $user, ?string $userAgent): string
    {
        $token = Str::random(60);

        TrustedDevice::create([
            'user_id' => $user->id,
            'token_hash' => hash('sha256', $token),
            'user_agent' => Str::limit((string) $userAgent, 250, ''),
            'expires_at' => now()->addDays(self::TRUST_DAYS),
        ]);

        return $user->id.'|'.$token;
    }

    /** Is the given cookie value a valid, unexpired trusted-device token for this user? */
    public function isTrusted(User $user, ?string $cookie): bool
    {
        if (! $cookie || ! str_contains($cookie, '|')) {
            return false;
        }

        [$id, $token] = explode('|', $cookie, 2);

        if ((int) $id !== $user->id) {
            return false;
        }

        return TrustedDevice::where('user_id', $user->id)
            ->where('token_hash', hash('sha256', $token))
            ->where('expires_at', '>', now())
            ->exists();
    }
}
