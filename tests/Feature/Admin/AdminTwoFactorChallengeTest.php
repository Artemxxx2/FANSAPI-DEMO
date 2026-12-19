<?php

use App\Models\Admin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('redirects admin with confirmed 2FA to the challenge screen on login', function () {
    $admin = Admin::create([
        'name' => 'Admin 2FA',
        'email' => 'admin2fa@example.com',
        'password' => 'secret123',
    ]);
    $admin->forceFill([
        'two_factor_secret' => encrypt('TESTSECRETKEY123'),
        'two_factor_confirmed_at' => now(),
    ])->save();

    $this->post('/admin/login', [
        'email' => 'admin2fa@example.com',
        'password' => 'secret123',
    ])
        ->assertRedirect('/admin/two-factor-challenge');

    $this->assertGuest('admin');
});

it('authenticates admin after verifying a valid 2FA code', function () {
    $admin = Admin::create([
        'name' => 'Admin 2FA',
        'email' => 'admin2fa@example.com',
        'password' => 'secret123',
    ]);
    $admin->forceFill([
        'two_factor_secret' => encrypt('TESTSECRETKEY123'),
        'two_factor_confirmed_at' => now(),
    ])->save();

    $mockProvider = Mockery::mock(TwoFactorAuthenticationProvider::class);
    $mockProvider->shouldReceive('verify')
        ->once()
        ->with('TESTSECRETKEY123', '123456')
        ->andReturn(true);
    $this->app->instance(TwoFactorAuthenticationProvider::class, $mockProvider);

    $this->withSession([
        'admin_2fa_id' => $admin->id,
        'admin_2fa_remember' => false,
    ])
        ->post('/admin/two-factor-challenge', ['code' => '123456'])
        ->assertRedirect('/admin');

    $this->assertAuthenticatedAs($admin, 'admin');
});

it('rejects an invalid 2FA code', function () {
    $admin = Admin::create([
        'name' => 'Admin 2FA',
        'email' => 'admin2fa@example.com',
        'password' => 'secret123',
    ]);
    $admin->forceFill([
        'two_factor_secret' => encrypt('TESTSECRETKEY123'),
        'two_factor_confirmed_at' => now(),
    ])->save();

    $mockProvider = Mockery::mock(TwoFactorAuthenticationProvider::class);
    $mockProvider->shouldReceive('verify')
        ->once()
        ->with('TESTSECRETKEY123', '000000')
        ->andReturn(false);
    $this->app->instance(TwoFactorAuthenticationProvider::class, $mockProvider);

    $this->withSession([
        'admin_2fa_id' => $admin->id,
        'admin_2fa_remember' => false,
    ])
        ->post('/admin/two-factor-challenge', ['code' => '000000'])
        ->assertSessionHasErrors('code');

    $this->assertGuest('admin');
});
