<?php

declare(strict_types=1);

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use JeffersonGoncalves\VisitorFingerprint\VpnDetection\VpnDetectionIoVpnDetectionDriver;

it('flags a vpn address', function () {
    Http::fake(['api.vpndetection.io/*' => Http::response(['ip' => '45.83.91.1', 'is_vpn' => true, 'is_tor' => false, 'is_relay' => false])]);

    $result = app(VpnDetectionIoVpnDetectionDriver::class)->check('45.83.91.1');

    expect($result->isVpn)->toBeTrue()
        ->and($result->isTor)->toBeFalse()
        ->and($result->confidence)->toBe(0.8)
        ->and($result->provider)->toBe('vpndetection_io');
});

it('flags a tor address', function () {
    Http::fake(['api.vpndetection.io/*' => Http::response(['ip' => '185.220.101.1', 'is_vpn' => false, 'is_tor' => true, 'is_relay' => false])]);

    $result = app(VpnDetectionIoVpnDetectionDriver::class)->check('185.220.101.1');

    expect($result->isTor)->toBeTrue()
        ->and($result->isVpn)->toBeFalse();
});

it('reads the proxy and hosting flags a paid key answers', function () {
    Http::fake(['api.vpndetection.io/*' => Http::response(['ip' => '203.0.113.9', 'is_vpn' => false, 'is_tor' => false, 'is_resproxy' => true, 'is_hosting' => true])]);

    $result = app(VpnDetectionIoVpnDetectionDriver::class)->check('203.0.113.9');

    expect($result->isProxy)->toBeTrue()
        ->and($result->isDatacenter)->toBeTrue();
});

it('returns a clean verdict for a clean address', function () {
    Http::fake(['api.vpndetection.io/*' => Http::response(['ip' => '8.8.8.8', 'is_vpn' => false, 'is_tor' => false, 'is_relay' => false])]);

    $result = app(VpnDetectionIoVpnDetectionDriver::class)->check('8.8.8.8');

    expect($result->isVpn)->toBeFalse()
        ->and($result->confidence)->toBe(0.0);
});

it('leaves the confidence null when the answer has no vpn flag', function () {
    Http::fake(['api.vpndetection.io/*' => Http::response(['ip' => '8.8.4.4', 'is_tor' => false, 'is_relay' => false])]);

    $result = app(VpnDetectionIoVpnDetectionDriver::class)->check('8.8.4.4');

    expect($result->isVpn)->toBeFalse()
        ->and($result->confidence)->toBeNull();
});

it('sends the api key as a bearer token when one is set', function () {
    config()->set('visitor-fingerprint.vpn_detection.vpndetection_api_key', 'test-key');
    Http::fake(['api.vpndetection.io/*' => Http::response(['ip' => '1.1.1.1', 'is_vpn' => false, 'is_tor' => false])]);

    app(VpnDetectionIoVpnDetectionDriver::class)->check('1.1.1.1');

    Http::assertSent(fn (Request $request) => $request->url() === 'https://api.vpndetection.io/1.1.1.1'
        && $request->hasHeader('Authorization', 'Bearer test-key'));
});

it('sends no authorization header without a key', function () {
    Http::fake(['api.vpndetection.io/*' => Http::response(['ip' => '1.0.0.1', 'is_vpn' => false, 'is_tor' => false])]);

    app(VpnDetectionIoVpnDetectionDriver::class)->check('1.0.0.1');

    Http::assertSent(fn (Request $request) => ! $request->hasHeader('Authorization'));
});

it('returns no verdict on an error response', function () {
    Http::fake(['api.vpndetection.io/*' => Http::response(['error' => 'invalid API key'], 401)]);

    $result = app(VpnDetectionIoVpnDetectionDriver::class)->check('9.9.9.9');

    expect($result->isVpn)->toBeFalse()
        ->and($result->confidence)->toBeNull();
});
