<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Middleware\EnsureTwoFactorVerified;
use App\Services\TwoFactorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;

/** The "enter your 6-digit code" screen shown after a correct email + password. */
class TwoFactorController extends Controller
{
    public function __construct(private TwoFactorService $twoFactor)
    {
    }

    public function show(Request $request)
    {
        $user = $request->user();

        if ($request->session()->get(EnsureTwoFactorVerified::SESSION_KEY) === $user->id) {
            return redirect('/'.config('app.admin_path'));
        }

        // Send the first code automatically, once per login session.
        if (! $request->session()->get('two_factor_sent')) {
            $this->twoFactor->sendCode($user);
            $request->session()->put('two_factor_sent', true);
        }

        return view('admin.two-factor', [
            'email' => $this->maskEmail($user->email),
            'lockedMinutes' => $this->twoFactor->lockedMinutes($user),
            'resendWait' => $this->twoFactor->resendWaitSeconds($user),
        ]);
    }

    public function verify(Request $request): RedirectResponse
    {
        $request->validate(['code' => ['required', 'string', 'max:12']], [
            'code.required' => 'Please type the 6-digit code from your email.',
        ]);

        $user = $request->user();

        switch ($this->twoFactor->verify($user, $request->input('code'))) {
            case TwoFactorService::OK:
                $request->session()->regenerate(); // new session id after the second step
                $request->session()->put(EnsureTwoFactorVerified::SESSION_KEY, $user->id);
                $request->session()->forget('two_factor_sent');

                if ($request->boolean('remember_device')) {
                    Cookie::queue(Cookie::make(
                        TwoFactorService::TRUST_COOKIE,
                        $this->twoFactor->trustDevice($user, $request->userAgent()),
                        TwoFactorService::TRUST_DAYS * 24 * 60,
                        '/', null, $request->isSecure(), true, false, 'lax'
                    ));
                }

                return redirect()->intended('/'.config('app.admin_path'));

            case TwoFactorService::LOCKED:
                return back()->withErrors(['code' => 'Too many wrong tries. For your safety, please wait '.TwoFactorService::LOCK_MINUTES.' minutes and try again.']);

            case TwoFactorService::EXPIRED:
                return back()->withErrors(['code' => 'This code has expired. Press "Send me a new code".']);

            default:
                $left = $this->twoFactor->attemptsLeft($user);

                return back()->withErrors(['code' => "That code is not correct. You have {$left} ".($left === 1 ? 'try' : 'tries').' left.']);
        }
    }

    public function resend(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($this->twoFactor->lockedMinutes($user) > 0) {
            return back()->withErrors(['code' => 'Too many wrong tries. Please wait a while before asking for a new code.']);
        }

        if (! $this->twoFactor->sendCode($user)) {
            return back()->withErrors(['code' => 'Please wait a minute before asking for another code.']);
        }

        return back()->with('status', 'A new code has been sent to your email.');
    }

    public function cancel(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/'.config('app.admin_path').'/login');
    }

    private function maskEmail(string $email): string
    {
        [$name, $domain] = explode('@', $email);

        return substr($name, 0, 2).str_repeat('•', max(2, strlen($name) - 2)).'@'.$domain;
    }
}
