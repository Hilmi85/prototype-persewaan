<?php

use App\Http\Middleware\EnforceCanonicalUrl;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    Route::middleware('web')->post('/_test/session-expired/customer', function (): never {
        throw new TokenMismatchException('CSRF token mismatch.');
    });

    Route::middleware('web')->post('/admin/_test/session-expired', function (): never {
        throw new TokenMismatchException('CSRF token mismatch.');
    });
});

test('session uses an eight hour idle lifetime', function () {
    expect(config('session.lifetime'))
        ->toBe(480)
        ->and(config('session.expire_on_close'))->toBeFalse();
});

test('customer token mismatch returns to the previous page and keeps non-sensitive input', function () {
    $response = $this
        ->from('/checkout/keranjang')
        ->post('/_test/session-expired/customer', [
            'fullname' => 'Pelanggan Quin',
            'password' => 'jangan-disimpan',
            'checkout_token' => 'token-lama',
        ]);

    $response
        ->assertStatus(303)
        ->assertRedirect('/checkout/keranjang')
        ->assertSessionHas('session_expired');

    expect(session()->getOldInput('fullname'))->toBe('Pelanggan Quin')
        ->and(session()->getOldInput('password'))->toBeNull()
        ->and(session()->getOldInput('checkout_token'))->toBeNull();
});

test('admin token mismatch redirects to the canonical login with a clear message', function () {
    $this->post('/admin/_test/session-expired')
        ->assertStatus(303)
        ->assertRedirect(route('admin.login', absolute: false))
        ->assertSessionHas('session_expired');
});

test('json token mismatch remains a structured 419 response', function () {
    $this->postJson('/_test/session-expired/customer')
        ->assertStatus(419)
        ->assertJson([
            'code' => 'session_expired',
        ])
        ->assertJsonStructure([
            'message',
            'code',
            'reload_url',
        ]);
});

test('safe requests from another origin are redirected to the canonical url', function () {
    config([
        'app.enforce_canonical_url' => true,
        'app.url' => 'http://prototype-persewaan.test',
    ]);

    $request = Request::create('http://localhost/katalog?search=kebaya', 'GET');
    $response = app(EnforceCanonicalUrl::class)->handle(
        $request,
        fn () => response('next')
    );

    expect($response->getStatusCode())->toBe(302)
        ->and($response->headers->get('Location'))
        ->toBe('http://prototype-persewaan.test/katalog?search=kebaya');
});

test('unsafe json requests from another origin are rejected before csrf processing', function () {
    config([
        'app.enforce_canonical_url' => true,
        'app.url' => 'http://prototype-persewaan.test',
    ]);

    $request = Request::create(
        'http://localhost/checkout/keranjang',
        'POST',
        server: ['HTTP_ACCEPT' => 'application/json']
    );
    $response = app(EnforceCanonicalUrl::class)->handle(
        $request,
        fn () => response('next')
    );

    expect($response->getStatusCode())->toBe(409)
        ->and($response->getData(true)['code'])->toBe('canonical_url_mismatch')
        ->and($response->getData(true)['canonical_url'])
        ->toBe('http://prototype-persewaan.test/checkout/keranjang');
});
