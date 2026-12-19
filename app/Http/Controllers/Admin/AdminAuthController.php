<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdminLoginRequest;
use App\Http\Requests\Admin\AdminTwoFactorChallengeRequest;
use App\Models\Admin;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;

class AdminAuthController extends Controller
{
    private const SESSION_2FA_ID_KEY = 'admin_2fa_id';

    private const SESSION_2FA_REMEMBER_KEY = 'admin_2fa_remember';

    public function showLogin(): Response|RedirectResponse
    {
        if (Auth::guard('admin')->check()) {
            return redirect()->route('admin.dashboard');
        }

        return Inertia::render('admin/login');
    }

    public function login(AdminLoginRequest $request): RedirectResponse
    {
        $email = $request->string('email')->toString();
        $password = $request->string('password')->toString();
        $remember = $request->boolean('remember');

        $admin = Admin::where('email', $email)->first();

        if (! $admin || ! Hash::check($password, $admin->password)) {
            throw ValidationException::withMessages([
                'email' => 'Invalid admin credentials.',
            ]);
        }

        if ($admin->two_factor_confirmed_at !== null) {
            $request->session()->put(self::SESSION_2FA_ID_KEY, $admin->id);
            $request->session()->put(self::SESSION_2FA_REMEMBER_KEY, $remember);

            return redirect()->route('admin.two-factor.challenge');
        }

        Auth::guard('admin')->login($admin, $remember);
        $request->session()->regenerate();

        return redirect()->route('admin.dashboard');
    }

    public function showTwoFactorChallenge(Request $request): Response|RedirectResponse
    {
        if (! $request->session()->has(self::SESSION_2FA_ID_KEY)) {
            return redirect()->route('admin.login');
        }

        return Inertia::render('admin/two-factor-challenge');
    }

    public function verifyTwoFactorChallenge(
        AdminTwoFactorChallengeRequest $request,
        TwoFactorAuthenticationProvider $provider,
    ): RedirectResponse {
        $adminId = $request->session()->get(self::SESSION_2FA_ID_KEY);
        $admin = is_int($adminId) ? Admin::find($adminId) : null;

        if (! $admin || $admin->two_factor_secret === null) {
            $request->session()->forget([self::SESSION_2FA_ID_KEY, self::SESSION_2FA_REMEMBER_KEY]);

            return redirect()->route('admin.login');
        }

        $recoveryCode = $request->string('recovery_code')->toString();
        $code = $request->string('code')->toString();

        if ($recoveryCode !== '') {
            $validRecoveryCode = collect($admin->recoveryCodes())
                ->first(fn (string $item) => hash_equals($item, $recoveryCode));

            if ($validRecoveryCode === null) {
                throw ValidationException::withMessages([
                    'recovery_code' => 'The provided recovery code is invalid.',
                ]);
            }

            $admin->replaceRecoveryCode($validRecoveryCode);
        } elseif (! $provider->verify(decrypt($admin->two_factor_secret), $code)) {
            throw ValidationException::withMessages([
                'code' => 'The provided two-factor authentication code is invalid.',
            ]);
        }

        $remember = (bool) $request->session()->pull(self::SESSION_2FA_REMEMBER_KEY, false);
        $request->session()->forget(self::SESSION_2FA_ID_KEY);

        Auth::guard('admin')->login($admin, $remember);
        $request->session()->regenerate();

        return redirect()->route('admin.dashboard');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('admin')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
