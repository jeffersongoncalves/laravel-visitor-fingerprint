# Changelog

All notable changes to this project will be documented in this file.

## 1.2.0 - 2026-12-27

### Features

- New `vpndetection` VPN detection driver ([VPNDetection](https://vpndetection.io)). Works keyless; set `VISITOR_FINGERPRINT_VPNDETECTION_API_KEY` to keep the VPN flag on every lookup. Select it with `VISITOR_FINGERPRINT_VPN_DRIVER=vpndetection` (#21, thanks @UmanShahzad).

### Docs

- README: using the free IP2Location LITE DB11 and ASN MMDB databases with the `maxmind` GeoIP driver (#22, thanks @kim-ip2location).

The default driver is unchanged (`ip_api`).

## 1.1.0 - 2026-11-13

### Fixed

- `RefererClassifier` strips `www.` from the app host too. Same-site referers on apps served from `www.` now classify as `internal` instead of `direct`. (#15, #16)
- Referer domains match exactly or by subdomain suffix, not by substring. Forged hosts (`www.google.<site-tld>`) and look-alikes (`microsoft.com` via `t.co`, `reddit.com.evil.io`) no longer count as `search`/`social`. (#15, #16)

### Added

- Explicit lists of real search, social and email domains, including regional Google domains.
- Config key `visitor-fingerprint.referer_domains.{social,search,email}` adds extra domains to the built-in lists.

## 1.0.7 - 2026-10-28

### Fixed

- `BotDetector` flags truncated user-agents that name a rendering engine but no browser product (e.g. `Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36`). iOS/macOS WKWebView, Instagram/Facebook in-app and Android WebView stay human. (#11, #12)

## 1.0.6 - 2026-10-28

### Fixed

- `BotDetector::isBot()` now flags user agents claiming an obsolete browser version: Internet Explorer (`MSIE`/`Trident`), Chrome \< 80 and Firefox \< 70. Thresholds live in `BotDetector::MIN_MAJOR_VERSIONS`. Chrome/Firefox on iOS, Opera, Samsung Internet and Edge with current versions stay human. (#9, #10)

### CI

- Standardized tests workflow and Dependabot config; auto-merge for github-actions minor/patch updates only. (#5, #6, #7, #8)

## 1.0.5 - 2026-09-19

**Full Changelog**: https://github.com/jeffersongoncalves/laravel-visitor-fingerprint/compare/1.0.4...1.0.5

## 1.0.4 - 2026-09-13

### What's Changed

* fix: make VPN detection timeout configurable, stop logging expected timeouts as errors by @jeffersongoncalves in https://github.com/jeffersongoncalves/laravel-visitor-fingerprint/pull/3

### New Contributors

* @jeffersongoncalves made their first contribution in https://github.com/jeffersongoncalves/laravel-visitor-fingerprint/pull/3

**Full Changelog**: https://github.com/jeffersongoncalves/laravel-visitor-fingerprint/compare/1.0.3...1.0.4

## 1.0.3 - 2026-09-12

Move the geoip:update MaxMind database download command into this package.

Previously app-owned, tightly coupled to this package's own config keys/driver. Now auto-registered via the service provider — a consuming app just schedules 'geoip:update', no custom command needed. License key config falls back to the plain MAXMIND_LICENSE_KEY env var.

## 1.0.2 - 2026-09-12

Populate isp/asn when using the maxmind geoip driver.

GeoLite2-City has no ISP/ASN fields — MaxMindGeoIpDriver now also reads an optional separate GeoLite2-ASN database (visitor-fingerprint.geoip.maxmind_asn_database_path) to fill isp/asn, matching the ip_api driver's shape. Missing ASN database degrades to the prior city-only behavior, no error.

## 1.0.1 - 2026-09-11

Fixed

- geoip.maxmind_database_path now defaults to
  storage_path('app/geoip/GeoLite2-City.mmdb') instead of null, matching
  jeffersongoncalves/laravel-short-url's config default. An app already
  running a scheduled MaxMind download for short-url gets GeoIP working
  here too without setting VISITOR_FINGERPRINT_MAXMIND_DB_PATH — both
  packages read the same database file off disk.

## 1.0.0 - 2026-09-11

Initial release.

- UA parsing (browser/version/OS/device type)
- IP anonymization (IPv4 /24, IPv6 /48) and salted hashing
- Bot detection
- Accept-Language preference parsing
- Referer classification (social/search/email/internal/direct)
- GeoIP resolution: headers, ip-api, MaxMind drivers
- VPN/proxy/Tor detection: ip-api, ProxyCheck drivers
- GDPR-style personal data export/erasure, generic over any Eloquent model

Extracted from jeffersongoncalves/laravel-short-url into a standalone,
domain-agnostic package.

## \[Unreleased\]
