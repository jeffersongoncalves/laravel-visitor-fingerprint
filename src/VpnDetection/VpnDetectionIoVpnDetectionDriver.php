<?php

namespace JeffersonGoncalves\VisitorFingerprint\VpnDetection;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use JeffersonGoncalves\VisitorFingerprint\Contracts\VpnDetectionDriver;
use JeffersonGoncalves\VisitorFingerprint\Data\ThreatResult;
use Throwable;

/**
 * VPNDetection (vpndetection.io) — works keyless; a free key keeps `is_vpn`
 * answered on every lookup. An answer without `is_vpn` has no VPN verdict,
 * so its confidence stays null rather than reading as clean. The proxy and
 * hosting flags come back only for a paid key.
 */
class VpnDetectionIoVpnDetectionDriver implements VpnDetectionDriver
{
    private const PROXY_FLAGS = ['is_resproxy', 'is_dcproxy', 'is_mobproxy', 'is_pubproxy', 'is_ispproxy'];

    public function check(string $ip): ThreatResult
    {
        return Cache::remember(
            $this->cacheKey($ip),
            (int) config('visitor-fingerprint.vpn_detection.cache_ttl', 3600),
            fn () => $this->lookup($ip)
        );
    }

    protected function lookup(string $ip): ThreatResult
    {
        try {
            $request = Http::timeout((float) config('visitor-fingerprint.vpn_detection.timeout', 2.0));

            $apiKey = config('visitor-fingerprint.vpn_detection.vpndetection_api_key');
            if ($apiKey) {
                $request = $request->withToken($apiKey);
            }

            $response = $request->get('https://api.vpndetection.io/'.rawurlencode($ip));
            $data = $response->json();

            if (! $response->successful() || ! is_array($data)) {
                return new ThreatResult(provider: 'vpndetection_io');
            }

            $isVpn = ($data['is_vpn'] ?? null) === true;
            $isTor = ($data['is_tor'] ?? null) === true;
            $isProxy = collect(self::PROXY_FLAGS)->contains(fn (string $flag) => ($data[$flag] ?? null) === true);
            $isDatacenter = ($data['is_hosting'] ?? null) === true;

            $flagged = $isVpn || $isTor || $isProxy || $isDatacenter;

            return new ThreatResult(
                isVpn: $isVpn,
                isProxy: $isProxy,
                isTor: $isTor,
                isDatacenter: $isDatacenter,
                confidence: $flagged ? 0.8 : (isset($data['is_vpn']) ? 0.0 : null),
                provider: 'vpndetection_io',
            );
        } catch (ConnectionException) {
            return new ThreatResult(provider: 'vpndetection_io');
        } catch (Throwable $e) {
            report($e);

            return new ThreatResult(provider: 'vpndetection_io');
        }
    }

    protected function cacheKey(string $ip): string
    {
        return "visitor_fingerprint:vpn:vpndetection:{$ip}";
    }
}
