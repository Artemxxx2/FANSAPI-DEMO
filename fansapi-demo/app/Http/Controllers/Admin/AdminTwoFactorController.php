<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdminTwoFactorCodeRequest;
use App\Models\Admin;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Fortify\Actions\ConfirmTwoFactorAuthentication;
use Laravel\Fortify\Actions\DisableTwoFactorAuthentication;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Laravel\Fortify\Actions\GenerateNewRecoveryCodes;

class AdminTwoFactorController extends Controller
{
    public function show(): Response
    {
        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();

        $enabled = $admin->two_factor_confirmed_at !== null;
        $pending = ! $enabled && $admin->two_factor_secret !== null;

        return Inertia::render('admin/two-factor', [
            'admin' => [
                'name' => $admin->name,
                'email' => $admin->email,
                'hasTwoFactor' => $enabled,
            ],
            'enabled' => $enabled,
            'pending' => $pending,
            'qrCodeSvg' => $pending ? $admin->twoFactorQrCodeSvg() : null,
            'setupKey' => $pending ? decrypt($admin->two_factor_secret) : null,
            'recoveryCodes' => $enabled ? $admin->recoveryCodes() : [],
        ]);
    }

    public function enable(EnableTwoFactorAuthentication $enable): RedirectResponse
    {
        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();
        $enable($admin);

        return back();
    }

    public function confirm(
        AdminTwoFactorCodeRequest $request,
        ConfirmTwoFactorAuthentication $confirm,
    ): RedirectResponse {
        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();
        $confirm($admin, $request->string('code')->toString());

        return back();
    }

    public function disable(DisableTwoFactorAuthentication $disable): RedirectResponse
    {
        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();
        $disable($admin);

        return back();
    }

    public function regenerateRecoveryCodes(GenerateNewRecoveryCodes $generate): RedirectResponse
    {
        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();
        $generate($admin);

        return back();
    }
}
