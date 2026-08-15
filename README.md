# Laravel Facebook Automation

**Target release:** `v0.2.0-beta.1`

Laravel Facebook Automation is a reusable Laravel package for automating Facebook Page product publishing, comment replies, content generation, scheduling, analytics, alerts, and reporting from one Filament 5 control panel.

It is designed for Laravel applications that already have a product catalog and want to turn that catalog into an automated Facebook workflow without coupling the package to a specific application structure.

> This is a beta release. Test it with a non-critical Facebook Page before enabling automatic publishing in production.

[التوثيق العربي](README.ar.md)

---

## What does this package do?

The package can:

- select eligible products from your Laravel application;
- prepare Facebook product posts automatically according to configured time slots;
- generate post copy with OpenAI or fall back to deterministic templates;
- keep price and product links out of the public caption;
- publish product images and the Facebook post through Meta Graph API;
- add the product link as the Page's first comment;
- receive signed Facebook webhooks;
- send private and/or public replies when visitors comment;
- manage posts and replies from Filament 5;
- synchronize Facebook analytics;
- calculate engagement using consistent package-owned semantics;
- send engagement/audience alerts by email or Slack;
- export analytics to PDF and Excel;
- run publishing, replies, and synchronization safely through Laravel queues and scheduler.

---

## How it works

A normal automatic cycle looks like this:

```text
Laravel Product Catalog
        |
        v
ProductProvider selects an eligible product
        |
        v
facebook-automation:prepare
        |
        v
PrepareFacebookPostJob
        |
        +--> OpenAI generation (optional)
        |        or
        +--> Template fallback
        |
        v
Facebook post draft is created
        |
        +--> review mode: wait for approval / scheduled publishing
        |
        +--> automatic mode: publish when due
        |
        v
PublishFacebookPostJob
        |
        +--> upload images
        +--> publish Facebook Page post
        +--> store Facebook post ID
        |
        v
PostFacebookLinkCommentJob
        |
        v
Product link is added as a Page comment
        |
        v
Visitor comments on Facebook
        |
        v
Signed Meta Webhook
        |
        v
ProcessFacebookCommentJob
        |
        +--> private reply
        +--> optional public reply
```

Analytics runs independently on its configured schedule and stores Page/Post metrics for dashboards, alerts, and exports.

---

## Requirements

- PHP `^8.3`
- Laravel `^12.0` or `^13.0`
- Filament `^5.0`
- JSON, Fileinfo, and Mbstring PHP extensions
- a Meta application connected to the Facebook Page
- a Facebook Page Access Token with the permissions required by the features you enable
- a Laravel queue worker
- Laravel Scheduler when automatic scheduling is enabled
- OpenAI API access only if AI generation is enabled

The package dependencies include Laravel Excel and DomPDF for analytics exports.

---

# Installation

## 1. Install the package

After `v0.2.0-beta.1` is published/tagged:

```bash
composer require fenixthelord/laravel-facebook-automation:^0.2@beta
```

## 2. Run the package installer

Recommended installation:

```bash
php artisan facebook-automation:install --migrate
```

This command:

- publishes `config/facebook-automation.php`;
- publishes the package migrations;
- runs migrations when `--migrate` is supplied;
- seeds the package default settings when the required tables exist.

If your application does not use the package's default product mapping, also publish a starter custom ProductProvider:

```bash
php artisan facebook-automation:install --migrate --provider
```

This creates:

```text
app/Facebook/CustomProductProvider.php
```

The installer does not overwrite an existing custom provider.

---

# Basic configuration

Add your Meta credentials to `.env`:

```env
FACEBOOK_AUTOMATION_ENABLED=true

FACEBOOK_APP_ID=
FACEBOOK_APP_SECRET=
FACEBOOK_PAGE_ID=
FACEBOOK_PAGE_ACCESS_TOKEN=
FACEBOOK_VERIFY_TOKEN=
FACEBOOK_GRAPH_VERSION=v25.0

FACEBOOK_HTTP_TIMEOUT=45
FACEBOOK_HTTP_RETRY_ATTEMPTS=3
FACEBOOK_HTTP_RETRY_DELAY_MS=250
```

Never commit real Meta tokens, app secrets, OpenAI keys, or Slack webhook URLs.

The package reads environment variables through:

```text
config/facebook-automation.php
```

That config file is the package configuration source of truth.

---

# Product integration

By default, the package expects a Laravel model configured by:

```env
FACEBOOK_AUTOMATION_PRODUCT_MODEL=App\Models\Product
```

The default mapping expects common product fields such as:

```text
id
name
sku
short_description
description
price
old_price
quantity
condition_label
stock_label
is_featured
```

and optional relationships for images and category.

All of these mappings can be changed in:

```php
config('facebook-automation.products')
```

If your catalog is significantly different, implement:

```php
Fenixthelord\FacebookAutomation\Contracts\ProductProvider
```

and configure your provider class in `config/facebook-automation.php`.

The package does **not** depend on `App\Models\User` and does not require your application to use a particular User model.

---

# Publishing modes

The package supports two publishing modes.

## Review mode

```env
FACEBOOK_AUTOMATION_MODE=review
```

The automation prepares content but does not automatically publish a newly generated scheduled post simply because it was generated.

This mode is recommended while testing the package or when a human should review content before publishing.

## Automatic mode

```env
FACEBOOK_AUTOMATION_MODE=automatic
```

The package prepares scheduled posts and publishes eligible posts when their configured publishing time arrives.

Do not enable automatic mode until Meta credentials, queues, product mapping, content policy, and webhook handling have been tested.

---

# Scheduling

Enable package-owned schedules:

```env
FACEBOOK_AUTOMATION_REGISTER_SCHEDULE=true
FACEBOOK_AUTOMATION_TIMEZONE=UTC
FACEBOOK_AUTOMATION_TIMES=09:00,12:00,15:00,18:00,21:00
FACEBOOK_AUTOMATION_PREPARE_MINUTES=30
FACEBOOK_AUTOMATION_GRACE_MINUTES=15
```

The configured times are Facebook publishing slots.

For example, with:

```env
FACEBOOK_AUTOMATION_TIMES=09:00,18:00
FACEBOOK_AUTOMATION_PREPARE_MINUTES=30
```

the package can begin preparing the `09:00` post from `08:30` and the `18:00` post from `17:30`.

When scheduling is enabled, the package registers:

```text
facebook-automation:prepare               every minute
facebook-automation:publish-due           every minute
facebook-automation:analytics:sync        configured cron expression
facebook-automation:check-alerts          configured cron expression
```

Analytics defaults:

```env
FACEBOOK_AUTOMATION_ANALYTICS_SCHEDULE="0 2 * * *"
FACEBOOK_AUTOMATION_ALERTS_SCHEDULE="0 9 * * *"
```

### Local scheduler

```bash
php artisan schedule:work
```

### Production scheduler

Your server should run Laravel Scheduler every minute, for example:

```cron
* * * * * cd /path/to/application && php artisan schedule:run >> /dev/null 2>&1
```

---

# Queue worker

Publishing and reply operations are queued.

Start a worker that listens to the package queue:

```bash
php artisan queue:work --queue=facebook,default --sleep=2 --tries=3 --timeout=180
```

Default queue configuration:

```env
FACEBOOK_AUTOMATION_QUEUE=facebook
FACEBOOK_AUTOMATION_QUEUE_CONNECTION=
FACEBOOK_AUTOMATION_QUEUE_TRIES=3
```

Package jobs define bounded retries, backoff, timeouts, and uniqueness windows to reduce duplicate processing.

Because Facebook is an external system, no application can guarantee mathematical exactly-once delivery if a worker crashes after Meta accepts a write but before the returned remote ID is stored locally. The package therefore also checks persisted remote IDs before repeating side effects where possible.

---

# OpenAI content generation

AI generation is optional.

```env
FACEBOOK_AUTOMATION_AI=true
FACEBOOK_AUTOMATION_TEMPLATE_FALLBACK=true

OPENAI_API_KEY=
OPENAI_MODEL=gpt-5-mini
OPENAI_TIMEOUT=60
OPENAI_MAX_OUTPUT_TOKENS=1600
```

When AI generation is enabled and a valid API key is available, the package generates structured post content through OpenAI.

When AI is disabled, unavailable, or fails and template fallback is enabled, the package uses its deterministic fallback generator.

The public-post content policy is designed to keep sensitive commercial details out of the public caption. Price and the product URL belong in the private reply / link-comment flow rather than the public caption.

---

# Manual test before enabling automation

Check package configuration:

```bash
php artisan facebook-automation:doctor
```

Also perform the optional live Facebook credential check:

```bash
php artisan facebook-automation:doctor --facebook
```

Prepare a post immediately without waiting for a configured time slot:

```bash
php artisan facebook-automation:prepare --force
```

Force a specific product:

```bash
php artisan facebook-automation:prepare --force --product=123
```

Force a specific product and request publishing after generation:

```bash
php artisan facebook-automation:prepare --force --product=123 --publish
```

Queue posts whose scheduled time has arrived:

```bash
php artisan facebook-automation:publish-due
```

These commands are useful for verifying product mapping and Meta connectivity before switching to fully automatic scheduling.

---

# Facebook Webhook

Default endpoint:

```text
GET|POST /facebook-automation/webhook
```

Use your public application URL plus that path as the Meta webhook callback URL.

Example:

```text
https://example.com/facebook-automation/webhook
```

Use the same value configured in:

```env
FACEBOOK_VERIFY_TOKEN=
```

as the webhook verification token in Meta.

Webhook security is enabled by default:

```env
FACEBOOK_VALIDATE_WEBHOOK_SIGNATURE=true
FACEBOOK_WEBHOOK_IDEMPOTENCY_TTL=86400
```

The POST webhook validates `X-Hub-Signature-256` using SHA-256 HMAC over the **raw request body** and `FACEBOOK_APP_SECRET` before processing JSON.

The webhook also uses an atomic cache idempotency key for duplicate comment deliveries, while the queued comment job adds another uniqueness guard.

Do not disable webhook signature validation in production.

---

# Comment replies

When a visitor comments on a monitored Facebook post, the package can:

- send a private reply;
- send an optional public reply;
- use configured reply templates;
- record reply state and remote response data;
- avoid processing Page-authored/self comments;
- avoid repeating completed replies.

Feature switches:

```env
FACEBOOK_AUTOMATION_PRIVATE_REPLIES=true
FACEBOOK_AUTOMATION_PUBLIC_REPLIES=true
FACEBOOK_AUTOMATION_LINK_COMMENT=true
```

Default public reply text can be customized in the package config or environment configuration.

---

# Filament 5 control panel

Filament integration is enabled by default:

```env
FACEBOOK_AUTOMATION_FILAMENT=true
FACEBOOK_AUTOMATION_FILAMENT_PANELS=admin
```

The package exposes Filament resources/pages for managing automation data, replies, settings, and analytics.

Analytics uses a dedicated dashboard route:

```text
/facebook-analytics
```

inside the configured Filament panel instead of replacing the panel root dashboard.

The plugin is normally registered automatically by the package service provider for configured panel IDs.

If manual registration is required:

```php
use Fenixthelord\FacebookAutomation\FacebookAutomationPlugin;
use Filament\Panel;

public function panel(Panel $panel): Panel
{
    return $panel
        ->plugin(FacebookAutomationPlugin::make());
}
```

---

# Analytics

Enable analytics:

```env
FACEBOOK_AUTOMATION_ANALYTICS_ENABLED=true
FACEBOOK_AUTOMATION_ANALYTICS_POSTS_LIMIT=50
FACEBOOK_AUTOMATION_ANALYTICS_INSIGHTS_DAYS=30
FACEBOOK_AUTOMATION_ANALYTICS_MAX_PAGES=20
```

Create an Analytics Page from Filament and provide:

- Facebook Page ID;
- display name;
- Page Access Token;
- active status.

The stored Analytics Page access token uses Laravel's encrypted Eloquent cast.

Manual synchronization:

```bash
php artisan facebook-automation:analytics:sync
```

Specific Page:

```bash
php artisan facebook-automation:analytics:sync --page=123456789
```

A real API failure is not silently converted into an empty successful response. The sync command continues with other active Pages and reports failure when one or more Pages fail.

---

## Analytics metric semantics

The package keeps modern exposure metrics and legacy metrics separate.

| Metric | Package meaning |
|---|---|
| **Media Viewers** | Current unique audience metric when available. |
| **Media Views** | Current content view count when available. |
| **Legacy Reach** | Historical unique reach only; never copied from views/impressions. |
| **Legacy Impressions** | Historical impression count only. |
| **Calculated Engagement** | Reactions + comments + shares + clicks. |
| **Post Engagement Rate** | Calculated Engagement / unique post audience × 100. |
| **Meta Engagement** | Meta-provided engagement metric, stored separately. |
| **New Followers** | Daily unique follows when available. |
| **Messaging Response Rate** | Messaging metric only; never treated as post engagement. |

Default modern Page metrics include:

```text
page_daily_follows_unique
page_total_media_view_unique
page_media_view
page_post_engagements
```

Default modern Post metrics include:

```text
post_total_media_view_unique
post_media_view
post_engagements
post_clicks
```

Metric lists are configurable because Meta capability and metric availability can vary by Page, permissions, and Graph API version.

Missing optional metrics remain nullable instead of being silently rewritten to zero. A real successful zero remains zero.

---

# Analytics alerts

```env
FACEBOOK_AUTOMATION_ALERTS_ENABLED=true
FACEBOOK_AUTOMATION_ALERTS_SCHEDULE="0 9 * * *"
FACEBOOK_AUTOMATION_ENGAGEMENT_THRESHOLD=2.0
FACEBOOK_AUTOMATION_REACH_DROP_THRESHOLD=30
FACEBOOK_AUTOMATION_ALERT_EMAIL=
FACEBOOK_AUTOMATION_SLACK_WEBHOOK=
```

Alerts can detect:

- engagement below the configured threshold;
- unique-audience decline compared with the previous completed period.

Email uses Laravel on-demand notifications and does not depend on an application `User` model.

Slack is optional. A Slack delivery failure does not block email notification delivery.

---

# Analytics exports

```env
FACEBOOK_AUTOMATION_EXPORTS_ENABLED=true
FACEBOOK_AUTOMATION_EXPORTS_DISK=local
FACEBOOK_AUTOMATION_EXPORTS_PATH=exports/facebook-automation
```

PDF report:

```bash
php artisan facebook-automation:analytics:export \
    --page=123456789 \
    --days=30 \
    --format=pdf
```

Daily analytics Excel:

```bash
php artisan facebook-automation:analytics:export \
    --page=123456789 \
    --days=30 \
    --format=excel
```

Post analytics Excel:

```bash
php artisan facebook-automation:analytics:export \
    --page=123456789 \
    --days=30 \
    --format=posts-excel
```

When exports are disabled, the command refuses the operation and the Filament export action is hidden.

---

# Command reference

| Command | Purpose |
|---|---|
| `facebook-automation:install` | Publish config and migrations. |
| `facebook-automation:install --migrate` | Publish package files and run migrations. |
| `facebook-automation:install --provider` | Also publish a starter custom ProductProvider. |
| `facebook-automation:doctor` | Validate package configuration. |
| `facebook-automation:doctor --facebook` | Include an optional live Meta credential check. |
| `facebook-automation:prepare` | Prepare a post when a configured slot is due. |
| `facebook-automation:prepare --force` | Prepare immediately without waiting for a slot. |
| `facebook-automation:publish-due` | Queue prepared posts whose scheduled time has arrived. |
| `facebook-automation:analytics:sync` | Synchronize active Analytics Pages. |
| `facebook-automation:analytics:export` | Export analytics as PDF/Excel. |
| `facebook-automation:check-alerts` | Evaluate configured analytics alerts. |

---

# Security

The package includes several protections for production use:

- encrypted Analytics Page access tokens at rest;
- signed Facebook webhook validation over the raw body;
- atomic webhook idempotency protection;
- queue job uniqueness and bounded retries;
- centralized secret redaction for package-owned logs and persisted external errors;
- sanitized analytics raw payload persistence;
- Graph pagination restricted to HTTPS `graph.facebook.com` URLs;
- no package dependency on an application User model;
- `.env`, archives, vendor files, and common local artifacts excluded from the release package.

See [SECURITY.md](SECURITY.md).

---

# Recommended production checklist

Before enabling `FACEBOOK_AUTOMATION_MODE=automatic`:

1. Install the package and run migrations.
2. Configure Meta credentials.
3. Verify the product mapping or custom ProductProvider.
4. Start the queue worker.
5. Configure Laravel Scheduler.
6. Run `facebook-automation:doctor --facebook`.
7. Test a forced product in review mode.
8. Confirm images and public caption content.
9. Confirm the first product-link comment.
10. Verify Meta webhook delivery and signature validation.
11. Test private/public replies with a real Facebook comment.
12. Configure an Analytics Page and run a manual sync.
13. Verify dashboards and exports.
14. Configure alert recipients if required.
15. Only then switch to automatic publishing.

---

# Troubleshooting

## No post is prepared

Check:

```env
FACEBOOK_AUTOMATION_ENABLED=true
FACEBOOK_AUTOMATION_POSTS=true
FACEBOOK_AUTOMATION_TIMES=...
FACEBOOK_AUTOMATION_TIMEZONE=...
```

Then test outside the scheduler:

```bash
php artisan facebook-automation:prepare --force
```

## Queue jobs do not run

Ensure a worker is active:

```bash
php artisan queue:work --queue=facebook,default
```

Also verify your Laravel queue connection and failed jobs.

## Facebook webhook verification fails

Verify:

- the public callback URL is reachable;
- `FACEBOOK_VERIFY_TOKEN` exactly matches Meta configuration;
- your web server is not blocking the route.

## Facebook POST webhook returns 403

Verify:

```env
FACEBOOK_APP_SECRET=
FACEBOOK_VALIDATE_WEBHOOK_SIGNATURE=true
```

and ensure the request is coming from Meta without a proxy modifying the raw body.

## Analytics returns missing metrics

Metric availability can depend on Facebook Page permissions, Page capability, Graph API version, and Meta deprecations. Optional unsupported metrics may remain unavailable without breaking unrelated metrics.

---

# CI and validation

The repository workflow is intentionally configured for:

```text
pull_request
workflow_dispatch
```

rather than every branch push, so normal audit/documentation pushes do not consume GitHub Actions minutes unnecessarily.

The validation matrix targets:

- PHP 8.3 + Laravel 12
- PHP 8.3 + Laravel 13
- PHP 8.4 + Laravel 12
- PHP 8.4 + Laravel 13

and is designed to run Composer validation, installation, PHP syntax checks, package guards, Pint, and PHPUnit.

See [BUILD_REPORT.md](BUILD_REPORT.md) for release-candidate validation status.

---

# Beta limitations

- Meta metric availability changes over time and can vary by Page permissions/capabilities.
- Automated tests use Laravel HTTP fakes and do not replace a real Meta/OpenAI integration test.
- External APIs cannot provide a perfect exactly-once guarantee across every possible process-crash boundary.
- `v0.2.0-beta.1` should not be tagged until release-candidate CI and final integration checks are complete.

---

# Publishing

See [PUBLISHING.md](PUBLISHING.md) for the release and Packagist checklist.

---

# License

MIT. See [LICENSE](LICENSE).
