# Laravel Facebook Automation

<p align="center">
  <img src="https://img.shields.io/badge/PHP-8.3+-777BB4?style=flat&logo=php" alt="PHP 8.3+">
  <img src="https://img.shields.io/badge/Laravel-12|13-FF2D20?style=flat&logo=laravel" alt="Laravel 12|13">
  <img src="https://img.shields.io/badge/Filament-5-4F46E5?style=flat" alt="Filament 5">
  <img src="https://img.shields.io/badge/Meta_Graph_API-v25.0-0668E1?style=flat&logo=facebook" alt="Meta Graph API">
  <img src="https://img.shields.io/badge/OpenAI-Responses_API-412991?style=flat&logo=openai" alt="OpenAI">
  <img src="https://img.shields.io/badge/version-0.2.0--beta-blue" alt="Version">
</p>

[العربية](README.ar.md)

A production-ready Laravel + Filament 5 package for **Facebook Page automation** with a built-in **Analytics & Reporting Suite**.

It prepares product posts, generates safe marketing copy with OpenAI, publishes to Facebook, handles webhooks, sends private Messenger replies, and now — **tracks performance, compares pages, exports reports, and alerts you when engagement drops**.

> **Status:** Public beta. Use a review workflow and a test Page before enabling full automatic publishing.

---

## ✨ What's New in v0.2

| Feature | Description |
|---------|-------------|
| 📊 **Analytics Dashboard** | Real-time Filament dashboard with Reach, Engagement, Response Rate, and Follower Growth widgets. |
| 📄 **PDF & Excel Export** | One-click export of insights and top-performing posts. |
| ⚖️ **Page Comparison (A vs B)** | Compare two Facebook Pages side-by-side across 6 key metrics. |
| 🚨 **Engagement Alerts** | Automatic alerts via Email, Slack, and Filament notifications when engagement rate or reach drops below your threshold. |
| 📸 **Instagram Insights** *(coming in v0.3)* | Sync Instagram Business Account metrics alongside Facebook. |

---

## 🚀 Features

### Core Automation
- **Automatic product selection** with repeat protection (configurable cooldown).
- **Scheduled preparation** before publish time (default: 30 min).
- **Review mode** or fully **automatic mode**.
- **OpenAI Responses API** for marketing copy generation.
- **Deterministic template fallback** when OpenAI is disabled or fails.
- **Content safety policy**: prices, URLs, and discounts are removed from public captions and sent only in private replies.
- **Product URL** placed in the first Page comment automatically.
- **Signed Meta webhook verification** (`X-Hub-Signature-256`).
- **Private Messenger replies** triggered by any customer comment.
- **Optional public comment replies** with wildcard rules.
- **Idempotent queue jobs** and duplicate-post protection.

### Analytics Suite
- **Multi-page support** — track and compare multiple Facebook Pages.
- **Daily insights sync** — reach, engagement, messages, response rate, follower growth.
- **Top-performing posts** table with engagement rate calculation.
- **30-day trend charts** (Reach vs Engagement).
- **Response time analytics** with target alerts.
- **Scheduled sync** via Laravel Scheduler (every 6 hours).

### Reporting & Alerts
- **PDF Report** — branded, printable report with stats, daily breakdown, and top posts.
- **Excel Export** — insights sheet + posts sheet.
- **Page Comparison** — select Page A vs Page B, choose period (7/30/90 days), see winner per metric.
- **Smart Alerts** — configurable thresholds for engagement rate and reach drop. Notifies via:
  - Filament database notifications
  - Email
  - Slack webhook

### Filament Panel
- **Product Posts** — review, edit, and approve scheduled posts.
- **Auto Replies** — manage reply rules and triggers.
- **Reply Log** — audit all sent replies.
- **Settings** — feature switches, timezone, scheduling times.
- **Analytics Dashboard** — visual overview of all metrics.
- **Analytics Pages** — manage connected Facebook Pages for syncing.

---

## 📋 Requirements

- PHP 8.3+
- Laravel 12 or 13
- Filament 5
- Database-backed queue for production
- A Meta app connected to a Facebook Page
- For exports: `maatwebsite/excel` and `barryvdh/laravel-dompdf`

---

## 📦 Installation

```bash
composer require fenixthelord/laravel-facebook-automation:^0.2@beta
```

Run the installer:

```bash
php artisan facebook-automation:install --migrate
```

For a non-standard product schema, publish the custom provider starter:

```bash
php artisan facebook-automation:install --migrate --provider
```

The package service provider is discovered automatically by Laravel.

---

## ⚙️ Environment Variables

Add these to `.env`:

```env
# Core
FACEBOOK_AUTOMATION_ENABLED=true

FACEBOOK_APP_ID=
FACEBOOK_APP_SECRET=
FACEBOOK_PAGE_ID=
FACEBOOK_PAGE_ACCESS_TOKEN=
FACEBOOK_VERIFY_TOKEN=
FACEBOOK_GRAPH_VERSION=v25.0

FACEBOOK_AUTOMATION_MODE=review
FACEBOOK_AUTOMATION_TIMEZONE=Asia/Damascus
FACEBOOK_AUTOMATION_TIMES=09:00,12:00,15:00,18:00,21:00
FACEBOOK_AUTOMATION_PREPARE_MINUTES=30
FACEBOOK_AUTOMATION_GRACE_MINUTES=15
FACEBOOK_AUTOMATION_REPEAT_DAYS=30
FACEBOOK_AUTOMATION_MAX_IMAGES=4
FACEBOOK_AUTOMATION_QUEUE=facebook
FACEBOOK_AUTOMATION_FILAMENT_PANELS=admin

# OpenAI
OPENAI_API_KEY=
OPENAI_MODEL=gpt-5-mini

# Analytics Alerts (optional)
FACEBOOK_AUTOMATION_ALERT_EMAIL=admin@yourstore.com
FACEBOOK_AUTOMATION_SLACK_WEBHOOK=https://hooks.slack.com/services/...
```

Clear cache:

```bash
php artisan optimize:clear
php artisan queue:restart
```

---

## 📊 Analytics Setup

### 1. Add a Facebook Page for Analytics

Go to **Filament → Facebook Automation → Analytics Pages → Create**.

| Field | Description |
|-------|-------------|
| `page_id` | Your Facebook Page numeric ID |
| `name` | Display name |
| `access_token` | Page Access Token from Meta Developer |
| `is_active` | Enable/disable syncing |

### 2. Sync Data

```bash
# Sync all active pages
php artisan facebook-automation:analytics:sync

# Sync specific page
php artisan facebook-automation:analytics:sync --page=123456789
```

### 3. Schedule Automatic Sync

In `app/Console/Kernel.php`:

```php
$schedule->command('facebook-automation:analytics:sync')->everySixHours();
$schedule->command('facebook-automation:analytics:check-alerts')->dailyAt('09:00');
```

### 4. Export Reports

```bash
# PDF report
php artisan facebook-automation:analytics:export --page=123456 --days=30 --format=pdf

# Excel insights
php artisan facebook-automation:analytics:export --page=123456 --days=30 --format=excel

# Excel posts list
php artisan facebook-automation:analytics:export --page=123456 --days=30 --format=posts-excel
```

You can also export directly from the Filament **Analytics Pages** table using the action buttons.

---

## 🔐 Meta Permissions

The exact permissions depend on your Meta app use case and review state. The package normally requires:

```text
pages_show_list
pages_read_engagement
pages_manage_metadata
pages_manage_posts
pages_manage_engagement
pages_messaging
```

For **Analytics insights**, you also need:

```text
read_insights
```

Never commit or publish Meta tokens.

---

## 🌐 Webhook

The package registers:

```text
GET|POST /facebook-automation/webhook
```

Default callback URL:

```text
https://your-domain.test/facebook-automation/webhook
```

Use the same value from `FACEBOOK_VERIFY_TOKEN` when configuring the Meta webhook.

Subscribe the Page webhook to the `feed` field so comment events reach the package.

Signature validation uses `X-Hub-Signature-256` and `FACEBOOK_APP_SECRET`. It is enabled by default.

---

## ⚡ Queue Worker

Production:

```bash
php artisan queue:work \
  --queue=facebook,default \
  --sleep=2 \
  --tries=3 \
  --timeout=180
```

Supervisor example:

```ini
[program:facebook-automation]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/app/artisan queue:work --queue=facebook,default --sleep=2 --tries=3 --timeout=180
user=www-data
numprocs=1
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
redirect_stderr=true
stdout_logfile=/var/www/app/storage/logs/facebook-automation-worker.log
stopwaitsecs=3600
```

---

## 📅 Scheduler

The package registers these Laravel scheduled commands automatically:

```text
facebook-automation:prepare
facebook-automation:publish-due
```

Both run every minute when:

```php
'facebook-automation.schedule.register' => true
```

Example with a publish time of `10:00` and `prepare_minutes=30`:

```text
09:30  product selected and post generated
09:30  post appears in Filament for optional review
10:00  latest saved version is published automatically
10:00  Page adds the product-link comment
```

---

## 🎛️ Filament Panel

The package automatically registers itself in the configured panel IDs:

```env
FACEBOOK_AUTOMATION_FILAMENT_PANELS=admin
```

Navigation structure:

```text
Facebook Automation
├── 📊 Analytics Dashboard
├── 🌐 Analytics Pages
├── 📝 Product Posts
├── 💬 Auto Replies
├── 📜 Reply Log
└── ⚙️ Settings
```

To register manually instead, disable automatic registration:

```env
FACEBOOK_AUTOMATION_FILAMENT=false
```

Then add it to a panel provider:

```php
use Fenixthelord\FacebookAutomation\FacebookAutomationPlugin;

public function panel(\Filament\Panel $panel): \Filament\Panel
{
    return $panel->plugin(FacebookAutomationPlugin::make());
}
```

---

## 📦 Product Integration

See [README.ar.md](README.ar.md) or the original docs for detailed product integration (Option A: Config-only, Option B: Custom Provider).

---

## 🔔 Alert Configuration

Alerts are configured in `config/facebook-automation.php`:

```php
'analytics' => [
    'alerts' => [
        'enabled' => true,
        'engagement_rate_threshold' => 2.0,   // Alert if < 2%
        'reach_drop_threshold' => 30,          // Alert if drop > 30%
        'notify_email' => env('FACEBOOK_AUTOMATION_ALERT_EMAIL'),
        'notify_slack_webhook' => env('FACEBOOK_AUTOMATION_SLACK_WEBHOOK'),
    ],
],
```

When triggered, alerts are sent via:
- **Filament Database Notification** — appears in the admin panel bell icon.
- **Email** — branded HTML email with alert details.
- **Slack** — instant message to your configured webhook.

---

## 🛠️ Commands Reference

| Command | Description |
|---------|-------------|
| `facebook-automation:doctor --facebook` | Check installation health |
| `facebook-automation:prepare` | Prepare due scheduled posts |
| `facebook-automation:prepare --force --product=123` | Prepare specific product |
| `facebook-automation:publish-due` | Publish posts whose time has arrived |
| `facebook-automation:analytics:sync` | Sync analytics data from Facebook API |
| `facebook-automation:analytics:sync --page=123` | Sync specific page |
| `facebook-automation:analytics:export --page=123 --format=pdf` | Export PDF report |
| `facebook-automation:analytics:export --page=123 --format=excel` | Export Excel insights |
| `facebook-automation:analytics:check-alerts` | Check and send engagement alerts |

---

## 📊 Dashboard Widgets

| Widget | Description |
|--------|-------------|
| **Page Selector** | Dropdown to choose which Page to analyze |
| **Posts Overview** | 6 stat cards: Posts, Reach, Engagement Rate, Likes, Response Rate, Followers Growth |
| **Engagement Chart** | 30-day line chart: Reach vs Engagement |
| **Top Products** | Table of highest-performing posts with engagement rate |
| **Response Rate** | Messages received, replied, and average response time |
| **Recent Activity** | Last 5 posts with quick stats |
| **Page Comparison** | Side-by-side comparison of two Pages (7/30/90 days) |

---

## 🧪 Testing

```bash
composer install
composer check
```

The test suite uses Orchestra Testbench.

---

## 🚀 Publishing This Package

See [PUBLISHING.md](PUBLISHING.md) for complete GitHub, version tag, Packagist, and webhook instructions.

Beta tag:

```bash
git tag -a v0.2.0-beta.1 -m "Analytics Suite Release"
git push origin v0.2.0-beta.1
```

---

## 🔒 Security

- Keep all secrets in `.env`.
- Never print tokens in logs.
- Rotate any token exposed in a screenshot or commit.
- Keep webhook signature validation enabled.
- Give the Meta token only the permissions required by enabled features.

---

## 📄 Licence

MIT. See [LICENSE](LICENSE).
