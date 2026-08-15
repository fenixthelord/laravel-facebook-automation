# Changelog

All notable changes to this project are documented here.

## [Unreleased]

## [0.2.0-beta.1] - 2026-08-15

- Added hardened Facebook analytics synchronization, alerts, PDF/Excel exports, and Filament analytics UI.
- Unified all Graph API calls on `facebook-automation.graph.version`.
- Reworked Graph failures to fail visibly instead of silently returning empty analytics data.
- Added bounded pagination, transient retry handling, safe pagination-host validation, and malformed JSON detection.
- Separated current Media Viewers/Media Views from legacy Reach/Impressions fields.
- Defined calculated post engagement as reactions + comments + shares + clicks over unique post audience.
- Kept Meta engagement and messaging response metrics separate from calculated post engagement.
- Replaced the obsolete New Likes follower proxy with configurable current follower metrics.
- Removed the package dependency on `App\Models\User`; email alerts use on-demand notification routing.
- Made alert thresholds, schedules, recipients, Graph metrics, retries, and export switches config-driven.
- Fixed the Filament plugin class, Filament 5 Analytics resource APIs, widget discovery, and Analytics dashboard route.
- Fixed the webhook route to the invokable controller and made duplicate-event cache acquisition atomic.
- Added strict webhook tests for valid, invalid, missing, and malformed requests.
- Added centralized secret redaction for package-owned logs and persisted errors.
- Added analytics migration correctness tests, Graph service tests, alert tests, and Filament compatibility tests.
- Removed staging/archive artifacts from the release branch.
- CI no longer runs on every audit-branch push; the full compatibility matrix runs on pull requests or manual dispatch.

## [0.1.0-beta.3] - 2026-07-28

- Fixed the final Laravel Pint style violations in the link-comment job and content policy.
- Replaced ambiguous unary negations with explicit boolean comparisons without changing behaviour.

## [0.1.0-beta.2] - 2026-07-28

- Fixed Laravel Pint issues reported by CI.

## [0.1.0-beta.1] - 2026-07-28

- Initial public beta.
- Automated product post preparation and scheduled publishing.
- Safe OpenAI copy generation with deterministic template fallback.
- Product link in the first Page comment.
- Private Messenger reply and optional public comment reply.
- Signed Meta webhook endpoint.
- Queue jobs with uniqueness, retries, and duplicate-post protection.
- Filament 5 settings, posts, auto-replies, and reply logs.
- Generic configurable product provider plus a custom contract for advanced projects.
