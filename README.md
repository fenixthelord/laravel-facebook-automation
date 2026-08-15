# Laravel Facebook Automation

Target version: `v0.2.0-beta.1`

Laravel package for Facebook Page product automation with Filament 5, queues, signed webhooks, optional OpenAI copy generation, analytics synchronization, alerts, and PDF/Excel exports.

This is a beta release. Validate it against a non-critical Page before enabling automatic publishing.

[Arabic documentation](README.ar.md)

## Requirements

- PHP `^8.3`
- Laravel `^12.0|^13.0`
- Filament `^5.0`
- A Meta app and the Facebook Page permissions required by the features you enable
- A queue worker for queued publishing and reply jobs
- Laravel Scheduler when package scheduling is enabled

## Installation

```bash
composer require fenixthelord/laravel-facebook-automation:^0.2@beta
php artisan facebook-automation:install --migrate
```

For a non-standard product schema:

```bash
php artisan facebook-automation:install --migrate --provider
```

## Core configuration

`config/facebook-automation.php` is the source of truth. Environment variables are read only from that config file.

```env
FACEBOOK_AUTOMATION_ENABLED=true
FACEBOOK_APP_ID=
FACEBOOK_APP_SECRET=
FACEBOOK_PAGE_ID=
FACEBOOK_PAGE_ACCESS_TOKEN=
FACEBOOK_VERIFY_TOKEN=
FACEBOOK_GRAPH_VERSION=v25.0
FACEBOOK_AUTOMATION_REGISTER_SCHEDULE=true
FACEBOOK_AUTOMATION_TIMEZONE=UTC
FACEBOOK_AUTOMATION_FILAMENT=true
FACEBOOK_AUTOMATION_FILAMENT_PANELS=admin
```

Do not commit Meta tokens, app secrets, OpenAI keys, or Slack webhook URLs.

## Product integration

The default product model is configurable:

```env
FACEBOOK_AUTOMATION_PRODUCT_MODEL=App\Models\Product
```

For a different schema, configure `facebook-automation.products` or provide an implementation of `Contracts\ProductProvider`.

The package does not assume an application `User` model.

## Webhook

Default route:

```text
GET|POST /facebook-automation/webhook
```

GET performs Meta verification using `FACEBOOK_VERIFY_TOKEN`.

POST validates `X-Hub-Signature-256` by default with SHA-256 HMAC over the raw request body and `FACEBOOK_APP_SECRET`.

```env
FACEBOOK_VALIDATE_WEBHOOK_SIGNATURE=true
FACEBOOK_WEBHOOK_IDEMPOTENCY_TTL=86400
```

Invalid or missing signatures are rejected before payload processing. Malformed JSON is rejected. Duplicate comment events use an atomic cache key and the queued comment job is unique as an additional duplicate-processing guard.

## Queue reliability

Example worker:

```bash
php artisan queue:work --queue=facebook,default --sleep=2 --tries=3 --timeout=180
```

Publishing, preparation, link-comment, and comment-processing jobs define bounded retries, backoff, timeouts, and uniqueness windows. Persisted external IDs are checked before repeating remote side effects where possible.

A remote API cannot provide a strict exactly-once guarantee if a process dies after the remote write succeeds but before the local transaction stores the returned ID.

## Scheduler

When `FACEBOOK_AUTOMATION_REGISTER_SCHEDULE=true`, the package registers:

- `facebook-automation:prepare` every minute;
- `facebook-automation:publish-due` every minute;
- `facebook-automation:analytics:sync` using `FACEBOOK_AUTOMATION_ANALYTICS_SCHEDULE`;
- `facebook-automation:check-alerts` using `FACEBOOK_AUTOMATION_ALERTS_SCHEDULE` when alerts are enabled.

```env
FACEBOOK_AUTOMATION_ANALYTICS_SCHEDULE=0 2 * * *
FACEBOOK_AUTOMATION_ALERTS_SCHEDULE=0 9 * * *
```

All package schedules use `FACEBOOK_AUTOMATION_TIMEZONE`.

## Analytics setup

Create an Analytics Page in Filament with its Page ID, display name, Page Access Token, and active flag. The token uses Laravel's encrypted Eloquent cast before it is stored.

Manual sync:

```bash
php artisan facebook-automation:analytics:sync
php artisan facebook-automation:analytics:sync --page=123456789
```

A Page failure is reported as a failure; it is not converted into an empty successful dataset. The sync command continues with other configured Pages and exits with failure if any Page failed.

## Analytics metric semantics

The beta keeps current and legacy exposure metrics separate:

| Field | Meaning |
|---|---|
| Media Viewers | Current unique audience metric (`page_total_media_view_unique` / `post_total_media_view_unique`) when available. |
| Media Views | Current view-count metric (`page_media_view` / `post_media_view`) when available. |
| Legacy Reach | Historical unique reach only. It is never populated from Media Views or legacy Impressions. |
| Legacy Impressions | Historical impression count only. |
| Calculated Engagement | Reactions + comments + shares + clicks. |
| Post Engagement Rate | `Calculated Engagement / unique post audience * 100`; Media Viewers are preferred and legacy Reach is only a fallback. |
| Meta Engagement | Meta's reported engagement metric, stored separately from the package calculation. |
| New Followers | `page_daily_follows_unique` when available. |
| Messaging Response Rate | Messaging-only metric. It is never used as post engagement. |

Missing metrics remain nullable rather than being silently rewritten to zero. A successful value of zero is still stored as zero.

`Audience Volume` in dashboard/report rollups is explicitly the sum of synchronized daily unique audience values. It is not presented as a de-duplicated unique audience across the whole multi-day period.

## Graph API behavior

All Facebook Graph requests use the single version key:

```php
config('facebook-automation.graph.version')
```

Analytics GET behavior includes:

- configurable current Page/Post metric lists;
- per-metric Page Insight requests so one unsupported metric does not erase unrelated data;
- bounded transient retries for connection errors, HTTP 429, and selected 5xx statuses;
- no retry for authentication/permission failures;
- bounded `Retry-After` handling;
- bounded pagination and cycle detection;
- pagination restricted to exact HTTPS `graph.facebook.com` URLs;
- malformed JSON detection;
- exceptions instead of silent empty results for real API failures;
- credential redaction in package-owned logs and persisted error messages.

## Analytics alerts

```env
FACEBOOK_AUTOMATION_ALERTS_ENABLED=true
FACEBOOK_AUTOMATION_ALERTS_SCHEDULE=0 9 * * *
FACEBOOK_AUTOMATION_ENGAGEMENT_THRESHOLD=2.0
FACEBOOK_AUTOMATION_REACH_DROP_THRESHOLD=30
FACEBOOK_AUTOMATION_ALERT_EMAIL=
FACEBOOK_AUTOMATION_SLACK_WEBHOOK=
```

Engagement alerts use synchronized posts from the previous seven completed days and the same calculated engagement formula used by the dashboard.

Audience-drop alerts compare daily unique audience for those seven completed days with the immediately preceding seven completed days. The windows do not overlap.

Email uses Laravel on-demand notifications. The package does not enumerate `App\Models\User`. Slack is optional and a Slack delivery failure does not block the email channel.

## Exports

```env
FACEBOOK_AUTOMATION_EXPORTS_ENABLED=true
FACEBOOK_AUTOMATION_EXPORTS_DISK=local
FACEBOOK_AUTOMATION_EXPORTS_PATH=exports/facebook-automation
```

```bash
php artisan facebook-automation:analytics:export --page=123456 --days=30 --format=pdf
php artisan facebook-automation:analytics:export --page=123456 --days=30 --format=excel
php artisan facebook-automation:analytics:export --page=123456 --days=30 --format=posts-excel
```

When exports are disabled, the command refuses the operation and the Filament export action is hidden.

## Filament 5

The package plugin discovers Resources, Pages, and Widgets. Analytics uses Filament 5 `Schema` and `Filament\Actions` APIs. The Analytics dashboard route is `/facebook-analytics` inside the configured panel rather than overriding the panel root dashboard route.

Manual plugin registration:

```php
use Fenixthelord\FacebookAutomation\FacebookAutomationPlugin;

public function panel(\Filament\Panel $panel): \Filament\Panel
{
    return $panel->plugin(FacebookAutomationPlugin::make());
}
```

## Commands

| Command | Purpose |
|---|---|
| `facebook-automation:doctor --facebook` | Installation and optional live Meta credential check |
| `facebook-automation:prepare` | Prepare scheduled product posts |
| `facebook-automation:publish-due` | Queue due prepared posts |
| `facebook-automation:analytics:sync` | Sync active Analytics Pages |
| `facebook-automation:analytics:export` | Export analytics |
| `facebook-automation:check-alerts` | Evaluate analytics alerts |

## Validation

The release workflow is intentionally not triggered on every branch push. It runs for pull requests or by manual dispatch so audit work does not waste GitHub Actions minutes.

The PR matrix covers:

- PHP 8.3 + Laravel 12
- PHP 8.3 + Laravel 13
- PHP 8.4 + Laravel 12
- PHP 8.4 + Laravel 13

Each matrix job validates Composer metadata, installs dependencies, lints PHP, runs package architecture guards, runs Pint, and runs PHPUnit.

See `BUILD_REPORT.md` for the exact release-candidate validation status.

## Security

- Analytics Page tokens are encrypted at rest.
- Webhook HMAC is verified over the raw body before JSON processing.
- Package-owned error persistence and logging redact configured Meta/OpenAI/Slack secrets and common inline token forms.
- Analytics raw payloads are sanitized before persistence.
- Archive artifacts and `.env` files are ignored and release guards reject committed archives.

See `SECURITY.md`.

## Beta limitations

- Meta metric availability varies by Page permissions and API capability; unsupported optional metrics may be absent.
- Live Meta/OpenAI calls are not made by the automated test suite; integration tests use Laravel HTTP fakes.
- External write APIs cannot be made mathematically exactly-once across every process-crash boundary.

## Publishing

See `PUBLISHING.md`. Do not create `v0.2.0-beta.1` until the release candidate CI is green and the final audit report is updated.

## License

MIT. See `LICENSE`.
