# Laravel Facebook Automation

الإصدار المستهدف: `v0.2.0-beta.1`

حزمة Laravel لأتمتة Facebook Page مع Filament 5 وQueues وWebhooks موقعة وOpenAI اختياري وAnalytics وتنبيهات وتصدير PDF/Excel.

هذه نسخة Beta، لذلك يجب اختبارها على Page غير حرجة قبل تفعيل النشر التلقائي.

[English documentation](README.md)

## المتطلبات

- PHP `^8.3`
- Laravel `^12.0|^13.0`
- Filament `^5.0`
- Meta App وصلاحيات Page اللازمة للميزات المفعلة
- Queue worker
- Laravel Scheduler عند تفعيل الجدولة

## التثبيت

```bash
composer require fenixthelord/laravel-facebook-automation:^0.2@beta
php artisan facebook-automation:install --migrate
```

## الإعدادات

`config/facebook-automation.php` هو مصدر الإعدادات الوحيد، و`env()` مستخدم داخل config فقط.

```env
FACEBOOK_APP_ID=
FACEBOOK_APP_SECRET=
FACEBOOK_PAGE_ID=
FACEBOOK_PAGE_ACCESS_TOKEN=
FACEBOOK_VERIFY_TOKEN=
FACEBOOK_GRAPH_VERSION=v25.0
FACEBOOK_AUTOMATION_REGISTER_SCHEDULE=true
FACEBOOK_AUTOMATION_TIMEZONE=UTC
```

لا تحفظ Meta tokens أو App Secret أو OpenAI key أو Slack webhook داخل Git.

## ربط المنتجات

الـ Product model قابل للتغيير عبر `facebook-automation.products` أو عبر implementation لـ `Contracts\ProductProvider`.

الحزمة لا تفترض وجود `App\Models\User`.

## Webhook

المسار الافتراضي:

```text
GET|POST /facebook-automation/webhook
```

GET يتحقق من verify token. POST يتحقق افتراضيًا من `X-Hub-Signature-256` بواسطة HMAC SHA-256 فوق raw request body قبل تحليل JSON.

```env
FACEBOOK_VALIDATE_WEBHOOK_SIGNATURE=true
FACEBOOK_WEBHOOK_IDEMPOTENCY_TTL=86400
```

Signature المفقودة أو الخاطئة ترفض. JSON المشوه يرفض. تكرار comment event يمنع بمفتاح cache ذري، والـ queued job نفسه unique كطبقة حماية إضافية.

## Queue

```bash
php artisan queue:work --queue=facebook,default --sleep=2 --tries=3 --timeout=180
```

Jobs الأساسية تحتوي `tries` و`backoff` و`timeout` وuniqueness. كما يتم فحص remote IDs المخزنة قبل إعادة بعض العمليات الخارجية.

لا يمكن ضمان exactly-once بصورة مطلقة إذا نجح remote write ثم انهار worker قبل حفظ remote ID محليًا.

## Scheduler

عند تفعيل `FACEBOOK_AUTOMATION_REGISTER_SCHEDULE` تسجل الحزمة:

- `facebook-automation:prepare` كل دقيقة؛
- `facebook-automation:publish-due` كل دقيقة؛
- `facebook-automation:analytics:sync` حسب `FACEBOOK_AUTOMATION_ANALYTICS_SCHEDULE`؛
- `facebook-automation:check-alerts` حسب `FACEBOOK_AUTOMATION_ALERTS_SCHEDULE`.

كلها تستخدم `FACEBOOK_AUTOMATION_TIMEZONE`.

## Analytics

أنشئ Analytics Page داخل Filament وأدخل Page ID والاسم وPage Access Token و`is_active`. الـ token يستخدم encrypted Eloquent cast قبل التخزين.

```bash
php artisan facebook-automation:analytics:sync
php artisan facebook-automation:analytics:sync --page=123456789
```

فشل API الحقيقي لا يتحول إلى بيانات فارغة ناجحة. يكمل command الصفحات الأخرى ويعيد failure exit code إذا فشلت أي صفحة.

## تعريف Metrics

الحزمة تفصل المقاييس الحالية عن المقاييس القديمة:

| الحقل | المعنى |
|---|---|
| Media Viewers | الجمهور unique الحالي عندما يتوفر: `page_total_media_view_unique` / `post_total_media_view_unique`. |
| Media Views | عدد المشاهدات الحالي: `page_media_view` / `post_media_view`. |
| Legacy Reach | Reach تاريخي فقط ولا يملأ من Views أو Impressions. |
| Legacy Impressions | Impressions تاريخية فقط. |
| Calculated Engagement | reactions + comments + shares + clicks. |
| Post Engagement Rate | `Calculated Engagement / unique post audience * 100`. يستخدم Media Viewers أولًا ثم Legacy Reach كـ fallback. |
| Meta Engagement | قيمة Meta منفصلة عن الحساب الداخلي. |
| New Followers | `page_daily_follows_unique` عند توفرها. |
| Messaging Response Rate | خاص بالرسائل فقط ولا يستخدم كـ Engagement. |

Missing metric تبقى `null` ولا تتحول بصمت إلى صفر. أما الصفر الذي تعيده Meta فعليًا فيبقى صفرًا.

`Audience Volume` في الـ Dashboard هو مجموع قيم الجمهور unique اليومية المتزامنة، وليس عدد أشخاص unique موحدًا عبر كامل الفترة.

## Graph API

كل الطلبات تستخدم فقط:

```php
config('facebook-automation.graph.version')
```

التنفيذ يحتوي:

- قائمة Metrics قابلة للضبط؛
- Page Insight request لكل metric حتى لا تسقط metric غير مدعومة بقية البيانات؛
- retry محدود لأخطاء connection و429 و5xx محددة؛
- عدم retry لأخطاء auth/permissions؛
- `Retry-After` ضمن حد أقصى؛
- pagination محدودة مع cycle detection؛
- قبول next URL فقط من HTTPS `graph.facebook.com`؛
- كشف malformed JSON؛
- exceptions حقيقية بدل `[]` عند فشل API؛
- redaction للأسرار في logs والأخطاء المخزنة.

## التنبيهات

```env
FACEBOOK_AUTOMATION_ALERTS_ENABLED=true
FACEBOOK_AUTOMATION_ALERTS_SCHEDULE=0 9 * * *
FACEBOOK_AUTOMATION_ENGAGEMENT_THRESHOLD=2.0
FACEBOOK_AUTOMATION_REACH_DROP_THRESHOLD=30
FACEBOOK_AUTOMATION_ALERT_EMAIL=
FACEBOOK_AUTOMATION_SLACK_WEBHOOK=
```

Engagement alert يحسب آخر 7 أيام مكتملة من المنشورات بنفس صيغة الـ Dashboard. Audience-drop يقارن آخر 7 أيام مكتملة مع الأيام السبعة المكتملة التي قبلها مباشرة، بدون تداخل.

البريد يستخدم Laravel on-demand Notification ولا يقرأ Users التطبيق. Slack اختياري وفشله لا يمنع البريد.

## Exports

```bash
php artisan facebook-automation:analytics:export --page=123456 --days=30 --format=pdf
php artisan facebook-automation:analytics:export --page=123456 --days=30 --format=excel
php artisan facebook-automation:analytics:export --page=123456 --days=30 --format=posts-excel
```

يمكن تعطيل exports من config، وعندها يرفض command العملية ويختفي action من Filament.

## Filament 5

Plugin الحزمة يكتشف Resources وPages وWidgets. Resource الخاص بـ Analytics يستخدم `Filament\Schemas\Schema` و`Filament\Actions`. مسار Analytics Dashboard هو `/facebook-analytics` داخل panel ولا يستبدل root dashboard.

## الأوامر

| الأمر | الوظيفة |
|---|---|
| `facebook-automation:doctor --facebook` | فحص الإعدادات واختبار Meta اختياريًا |
| `facebook-automation:prepare` | تجهيز المنشورات |
| `facebook-automation:publish-due` | Queue للمنشورات المستحقة |
| `facebook-automation:analytics:sync` | مزامنة Analytics |
| `facebook-automation:analytics:export` | تصدير التقارير |
| `facebook-automation:check-alerts` | فحص التنبيهات |

## CI والتحقق

Workflow لا يعمل على كل push. يعمل عند فتح/تحديث Pull Request أو يدويًا، حتى لا يهدر GitHub Actions أثناء مرحلة التدقيق.

المصفوفة النهائية:

- PHP 8.3 + Laravel 12
- PHP 8.3 + Laravel 13
- PHP 8.4 + Laravel 12
- PHP 8.4 + Laravel 13

وتشغل Composer validation وPHP lint وpackage guards وPint وPHPUnit.

## الأمان

- Analytics token مشفر في DB.
- Webhook HMAC يتحقق قبل معالجة JSON.
- الأخطاء المخزنة وlogs الخاصة بالحزمة تمر عبر redactor للأسرار.
- raw analytics data تنظف قبل التخزين.
- `.env` والـ archive artifacts ممنوعة من release.

راجع `SECURITY.md`.

## حدود Beta

- توفر Meta metrics يتغير حسب permissions وPage/API capabilities؛ بعض المقاييس الاختيارية قد تكون غير متاحة.
- automated tests تستخدم HTTP fakes ولا تعمل live requests إلى Meta أو OpenAI.
- لا يوجد ضمان رياضي exactly-once لكل حالات انهيار العملية مع APIs الخارجية.

## النشر

راجع `PUBLISHING.md`. لا تنشئ tag `v0.2.0-beta.1` قبل نجاح CI والتحقق النهائي.
