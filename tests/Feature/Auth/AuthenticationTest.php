<?php

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    $this->adminRole = Role::query()->create([
        'role_name' => 'admin',
        'description' => 'Administrator',
    ]);

    $this->customerRole = Role::query()->create([
        'role_name' => 'customer',
        'description' => 'Customer',
    ]);
});

test('admin login screen can be rendered from its canonical route', function () {
    $response = $this->get(route('admin.login'));

    $response
        ->assertStatus(200)
        ->assertSee('action="'.route('admin.login.store').'"', false);
});

test('legacy login route redirects to the canonical admin login', function () {
    $this->get('/login')
        ->assertRedirect(route('admin.login', absolute: false));
});

test('authenticated admin is redirected from login to the dashboard', function () {
    $admin = User::factory()->create([
        'role_id' => $this->adminRole->id,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.login'))
        ->assertRedirect(route('dashboard', absolute: false));
});

test('authenticated customer is redirected from admin login to the home page', function () {
    $customer = User::factory()->create([
        'role_id' => $this->customerRole->id,
    ]);

    $this->actingAs($customer)
        ->get(route('admin.login'))
        ->assertRedirect(route('home', absolute: false));
});

test('admin can authenticate and the session id is regenerated', function () {
    $admin = User::factory()->create([
        'role_id' => $this->adminRole->id,
    ]);

    $this->withSession([
        'login_probe' => 'before-login',
        'url.intended' => route('home'),
    ]);
    $previousSessionId = $this->app['session']->getId();

    $response = $this->post(route('admin.login.store'), [
        'email' => $admin->email,
        'password' => 'password',
    ]);

    $this->assertAuthenticatedAs($admin);
    $response->assertRedirect(route('dashboard', absolute: false));
    expect($this->app['session']->getId())->not->toBe($previousSessionId);
});

test('remember me restores the admin after the normal session is lost', function () {
    $admin = User::factory()->create([
        'role_id' => $this->adminRole->id,
    ]);
    $guard = Auth::guard('web');
    $recallerName = $guard->getRecallerName();

    $response = $this->post(route('admin.login.store'), [
        'email' => $admin->email,
        'password' => 'password',
        'remember' => '1',
    ]);

    $response->assertCookieNotExpired($recallerName);
    $recallerValue = $response->getCookie($recallerName)?->getValue();

    expect($recallerValue)->not->toBeNull()
        ->and($admin->fresh()->remember_token)->not->toBeNull()
        ->and(config('auth.guards.web.remember'))->toBe(43200);

    $this->app['session']->invalidate();
    $this->app['auth']->forgetGuards();

    $this->withCookie($recallerName, $recallerValue)
        ->get(route('dashboard'))
        ->assertOk();

    expect(Auth::guard('web')->viaRemember())->toBeTrue();
    $this->assertAuthenticatedAs($admin);
});

test('login without remember me does not create a persistent login cookie', function () {
    $admin = User::factory()->create([
        'role_id' => $this->adminRole->id,
    ]);
    $recallerName = Auth::guard('web')->getRecallerName();

    $response = $this->post(route('admin.login.store'), [
        'email' => $admin->email,
        'password' => 'password',
    ]);

    $response->assertCookieMissing($recallerName);
    expect($admin->fresh()->remember_token)->toBeNull();
});

test('logout expires the remember cookie and rotates its database token', function () {
    $admin = User::factory()->create([
        'role_id' => $this->adminRole->id,
    ]);
    $recallerName = Auth::guard('web')->getRecallerName();

    $loginResponse = $this->post(route('admin.login.store'), [
        'email' => $admin->email,
        'password' => 'password',
        'remember' => '1',
    ]);
    $recallerValue = $loginResponse->getCookie($recallerName)?->getValue();
    $previousRememberToken = $admin->fresh()->remember_token;

    $this->app['session']->invalidate();
    $this->app['auth']->forgetGuards();

    $logoutResponse = $this
        ->withCookie($recallerName, $recallerValue)
        ->post(route('admin.logout'));

    $logoutResponse->assertCookieExpired($recallerName);
    $this->assertGuest();
    expect($admin->fresh()->remember_token)
        ->not->toBe($previousRememberToken);
});

test('customer account can not authenticate through the admin login', function () {
    $customer = User::factory()->create([
        'role_id' => $this->customerRole->id,
    ]);

    $this->post(route('admin.login.store'), [
        'email' => $customer->email,
        'password' => 'password',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('admin can not authenticate with invalid password', function () {
    $admin = User::factory()->create([
        'role_id' => $this->adminRole->id,
    ]);

    $this->post(route('admin.login.store'), [
        'email' => $admin->email,
        'password' => 'wrong-password',
    ]);

    $this->assertGuest();
});

test('admin logout invalidates session data and regenerates the csrf token', function () {
    $admin = User::factory()->create([
        'role_id' => $this->adminRole->id,
    ]);

    $this->actingAs($admin)->withSession(['admin_probe' => 'authenticated']);
    $previousToken = $this->app['session']->token();

    $response = $this->post(route('admin.logout'));

    $this->assertGuest();
    $response->assertRedirect(route('admin.login', absolute: false));
    $response->assertSessionHas('status', 'Anda telah berhasil logout.');
    $response->assertSessionMissing('admin_probe');
    expect($this->app['session']->token())->not->toBe($previousToken);
    expect($response->headers->get('Cache-Control'))
        ->toContain('no-store')
        ->toContain('no-cache')
        ->toContain('private');
});

test('admin session is invalidated after the password changes', function () {
    $admin = User::factory()->create([
        'role_id' => $this->adminRole->id,
    ]);

    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk();

    $admin->forceFill([
        'password' => Hash::make('new-password'),
    ])->save();

    $this->get(route('dashboard'))
        ->assertRedirect(route('admin.login', absolute: false));

    $this->assertGuest();
});

test('admin pages are not cached by the browser', function () {
    $admin = User::factory()->create([
        'role_id' => $this->adminRole->id,
    ]);

    $response = $this->actingAs($admin)->get(route('dashboard'));

    $response->assertOk();
    $response->assertSee('action="'.route('admin.logout').'"', false);
    expect($response->headers->get('Cache-Control'))
        ->toContain('no-store')
        ->toContain('no-cache')
        ->toContain('private');
});
