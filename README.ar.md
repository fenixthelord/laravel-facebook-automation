# Laravel Facebook Automation

<p align="center">
  <img src="https://img.shields.io/badge/PHP-8.3+-777BB4?style=flat&logo=php" alt="PHP 8.3+">
  <img src="https://img.shields.io/badge/Laravel-12|13-FF2D20?style=flat&logo=laravel" alt="Laravel 12|13">
  <img src="https://img.shields.io/badge/Filament-5-4F46E5?style=flat" alt="Filament 5">
  <img src="https://img.shields.io/badge/Meta_Graph_API-v25.0-0668E1?style=flat&logo=facebook" alt="Meta Graph API">
  <img src="https://img.shields.io/badge/OpenAI-Responses_API-412991?style=flat&logo=openai" alt="OpenAI">
  <img src="https://img.shields.io/badge/version-0.2.0--beta-blue" alt="Version">
</p>

[English](README.md)

بكج Laravel احترافي مع Filament 5 لأتمتة نشر المنتجات على صفحات Facebook، مزود بـ **لوحة تحليلات متكاملة** لتتبع الأداء ومقارنة الصفحات وتصدير التقارير.

يعدّ المنتجات تلقائياً، يولّد محتوى تسويقي آمن عبر OpenAI، ينشر الصور، يضع رابط المنتج في أول تعليق، يرد على الرسائل الخاصة، ويعالج Webhooks — والآن يقدم **تحليلات الأداء، التنبيهات الذكية، ومقارنة الصفحات**.

> **الحالة:** إصدار تجريبي عام. ابدأ بوضع المراجعة وعلى صفحة اختبار قبل تفعيل النشر التلقائي الكامل.

---

## ✨ الجديد في الإصدار 0.2

| الميزة | الوصف |
|--------|-------|
| 📊 **لوحة تحليلات** | لوحة Filament تفاعلية تعرض الوصول، التفاعل، معدل الرد، ونمو المتابعين. |
| 📄 **تصدير PDF و Excel** | تصدير التقارير والمنشورات بضغطة زر. |
| ⚖️ **مقارنة الصفحات** | مقارنة جانبية بين صفحتين على Facebook عبر 6 مؤشرات رئيسية. |
| 🚨 **تنبيهات التفاعل** | تنبيهات تلقائية عبر البريد، Slack، وإشعارات Filament عند انخفاض معدل التفاعل أو الوصول. |
| 📸 **تحليلات Instagram** *(قريباً في v0.3)* | مزامنة إحصائيات حساب Instagram Business مع Facebook. |

---

## 🚀 الميزات

### الأتمتة الأساسية
- **اختيار منتج تلقائي** مع منع التكرار (فترة صلاحية قابلة للتعديل).
- **تجهيز المنشور** قبل موعد النشر (افتراضياً بـ 30 دقيقة).
- **وضع المراجعة** أو النشر التلقائي الكامل.
- **توليد محتوى OpenAI** عبر Responses API.
- **قالب احتياطي** يعمل محلياً عند غياب OpenAI أو فشل الطلب.
- **سياسة المحتوى الآمن**: يحذف السعر والخصم والروابط من المنشور العام ويضعها في الرد الخاص فقط.
- **رابط المنتج** في أول تعليق من الصفحة تلقائياً.
- **Webhook موقّع** مع التحقق من `X-Hub-Signature-256`.
- **ردود Messenger الخاصة** تُرسل عند أي تعليق من العميل.
- **ردود عامة اختيارية** مع قواعد wildcard.
- **Queue Jobs** مع إعادة المحاولة ومنع التكرار.

### لوحة التحليلات
- **دعم متعدد الصفحات** — تتبع ومقارنة عدة صفحات Facebook.
- **مزامنة يومية** — الوصول، التفاعل، الرسائل، معدل الرد، نمو المتابعين.
- **جدول المنشورات الأعلى أداءً** مع حساب معدل التفاعل.
- **رسوم بيانية** لمدة 30 يوماً (الوصول مقابل التفاعل).
- **تحليل سرعة الرد** مع تنبيهات عند تجاوز الهدف.
- **جدولة المزامنة** عبر Laravel Scheduler (كل 6 ساعات).

### التقارير والتنبيهات
- **تقرير PDF** — تقرير منسق وقابل للطباعة يحتوي على الإحصائيات والتفاصيل اليومية.
- **تصدير Excel** — ورقتان: الإحصائيات اليومية + قائمة المنشورات.
- **مقارنة الصفحات** — اختر الصفحة أ والصفحة ب، وحدد الفترة (7/30/90 يوماً)، واعرف الفائز لكل مؤشر.
- **تنبيهات ذكية** — عتبات قابلة للتعديل لمعدل التفاعل وانخفاض الوصول. تُرسل عبر:
  - إشعارات Filament (الجرس)
  - البريد الإلكتروني
  - Slack webhook

### لوحة Filament
- **لوحة التحليلات** — نظرة شاملة مرئية على كل المؤشرات.
- **صفحات التحليلات** — إدارة صفحات Facebook المتصلة للمزامنة.
- **منشورات المنتجات** — مراجعة وتعديل واعتماد المنشورات المجدولة.
- **الردود التلقائية** — إدارة قواعد الرد والمحفزات.
- **سجل الردود** — مراجعة كل الردود المرسلة.
- **الإعدادات** — مفاتيح الميزات، المنطقة الزمنية، أوقات الجدولة.

---

## 📋 المتطلبات

- PHP 8.3 أو أحدث
- Laravel 12 أو 13
- Filament 5
- Queue تعمل بقاعدة بيانات في الإنتاج
- Meta App متصلة بصفحة Facebook
- للتقارير: `maatwebsite/excel` و `barryvdh/laravel-dompdf`

---

## 📦 التثبيت

```bash
composer require fenixthelord/laravel-facebook-automation:^0.2@beta
```

شغّل المثبت:

```bash
php artisan facebook-automation:install --migrate
```

لبنية منتجات غير تقليدية، انشر ملف Provider جاهز للتعديل:

```bash
php artisan facebook-automation:install --migrate --provider
```

يُكتشف مزود الخدمة تلقائياً من Laravel.

---

## ⚙️ متغيرات البيئة

أضف هذه القيم إلى `.env`:

```env
# الأساسية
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

# تنبيهات التحليلات (اختياري)
FACEBOOK_AUTOMATION_ALERT_EMAIL=admin@yourstore.com
FACEBOOK_AUTOMATION_SLACK_WEBHOOK=https://hooks.slack.com/services/...
```

امسح الكاش:

```bash
php artisan optimize:clear
php artisan queue:restart
```

---

## 📊 إعداد التحليلات

### 1. إضافة صفحة Facebook للتحليلات

انتقل إلى **Filament → Facebook Automation → صفحات التحليلات → إنشاء**.

| الحقل | الوصف |
|-------|-------|
| `page_id` | الرقم التعريفي لصفحة Facebook |
| `name` | الاسم الظاهر |
| `access_token` | Page Access Token من Meta Developer |
| `is_active` | تفعيل/تعطيل المزامنة |

### 2. مزامنة البيانات

```bash
# مزامنة كل الصفحات النشطة
php artisan facebook-automation:analytics:sync

# مزامنة صفحة محددة
php artisan facebook-automation:analytics:sync --page=123456789
```

### 3. جدولة المزامنة التلقائية

في `app/Console/Kernel.php`:

```php
$schedule->command('facebook-automation:analytics:sync')->everySixHours();
$schedule->command('facebook-automation:analytics:check-alerts')->dailyAt('09:00');
```

### 4. تصدير التقارير

```bash
# تقرير PDF
php artisan facebook-automation:analytics:export --page=123456 --days=30 --format=pdf

# Excel إحصائيات
php artisan facebook-automation:analytics:export --page=123456 --days=30 --format=excel

# Excel منشورات
php artisan facebook-automation:analytics:export --page=123456 --days=30 --format=posts-excel
```

يمكنك أيضاً التصدير مباشرةً من جدول **صفحات التحليلات** في Filament عبر أزرار الإجراءات.

---

## 🔐 صلاحيات Meta

الصلاحيات الفعلية تعتمد على Use Case وحالة App Review. البكج يحتاج عادةً:

```text
pages_show_list
pages_read_engagement
pages_manage_metadata
pages_manage_posts
pages_manage_engagement
pages_messaging
```

للتحليلات، أضف أيضاً:

```text
read_insights
```

لا تضع أي Token داخل Git أو README أو الصور.

---

## 🌐 Webhook

المسار المسجل:

```text
GET|POST /facebook-automation/webhook
```

رابط Callback الافتراضي:

```text
https://your-domain.test/facebook-automation/webhook
```

استخدم نفس قيمة `FACEBOOK_VERIFY_TOKEN` داخل إعدادات Meta.

اشترك في حقل `feed` لاستقبال أحداث التعليقات.

التحقق من التوقيع يستخدم `X-Hub-Signature-256` و `FACEBOOK_APP_SECRET`، وهو مفعّل افتراضياً.

---

## ⚡ تشغيل Queue

Worker دائم:

```bash
php artisan queue:work \
  --queue=facebook,default \
  --sleep=2 \
  --tries=3 \
  --timeout=180
```

مثال Supervisor:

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

## 📅 الجدولة

البكج يسجل هذه الأوامر تلقائياً:

```text
facebook-automation:prepare
facebook-automation:publish-due
```

تشتغل كل دقيقة عندما:

```php
'facebook-automation.schedule.register' => true
```

مثال لوقت النشر `10:00` ومدة التجهيز `30` دقيقة:

```text
09:30 اختيار المنتج وتوليد المحتوى
09:30 ظهور المنشور في Filament للمراجعة
10:00 نشر آخر نسخة محفوظة
10:00 نشر رابط المنتج في أول تعليق
```

---

## 🎛️ لوحة Filament

البكج يسجل نفسه تلقائياً في Panel باسم `admin`:

```text
Facebook Automation
├── 📊 لوحة التحليلات
├── 🌐 صفحات التحليلات
├── 📝 منشورات المنتجات
├── 💬 الردود التلقائية
├── 📜 سجل الردود
└── ⚙️ الإعدادات
```

للتسجيل اليدوي، عطّل التسجيل التلقائي:

```env
FACEBOOK_AUTOMATION_FILAMENT=false
```

ثم داخل Panel Provider:

```php
use Fenixthelord\FacebookAutomation\FacebookAutomationPlugin;

public function panel(\Filament\Panel $panel): \Filament\Panel
{
    return $panel->plugin(FacebookAutomationPlugin::make());
}
```

---

## 📦 ربط جدول المنتجات

انظر [README.md](README.md) للتفاصيل الكاملة حول ربط نموذج المنتجات (Option A: Config-only, Option B: Custom Provider).

---

## 🔔 إعداد التنبيهات

التنبيهات تُضبط في `config/facebook-automation.php`:

```php
'analytics' => [
    'alerts' => [
        'enabled' => true,
        'engagement_rate_threshold' => 2.0,   // تنبيه إذا < 2%
        'reach_drop_threshold' => 30,          // تنبيه إذا انخفاض > 30%
        'notify_email' => env('FACEBOOK_AUTOMATION_ALERT_EMAIL'),
        'notify_slack_webhook' => env('FACEBOOK_AUTOMATION_SLACK_WEBHOOK'),
    ],
],
```

عند التفعيل، تُرسل التنبيهات عبر:
- **إشعارات Filament** — تظهر في أيقونة الجرس باللوحة.
- **البريد الإلكتروني** — بريد HTML منسق بتفاصيل التنبيه.
- **Slack** — رسالة فورية إلى webhook المُضبوط.

---

## 🛠️ الأوامر

| الأمر | الوصف |
|-------|-------|
| `facebook-automation:doctor --facebook` | فحص صحة التثبيت |
| `facebook-automation:prepare` | تجهيز المنشورات المستحقة |
| `facebook-automation:prepare --force --product=123` | تجهيز منتج محدد |
| `facebook-automation:publish-due` | نشر المنشورات التي حان موعدها |
| `facebook-automation:analytics:sync` | مزامنة بيانات التحليلات من Facebook API |
| `facebook-automation:analytics:sync --page=123` | مزامنة صفحة محددة |
| `facebook-automation:analytics:export --page=123 --format=pdf` | تصدير PDF |
| `facebook-automation:analytics:export --page=123 --format=excel` | تصدير Excel |
| `facebook-automation:analytics:check-alerts` | فحص وإرسال تنبيهات التفاعل |

---

## 📊 عناصر لوحة التحليلات

| العنصر | الوصف |
|--------|-------|
| **اختيار الصفحة** | قائمة منسدلة لاختيار الصفحة المُحللة |
| **نظرة عامة** | 6 بطاقات: المنشورات، الوصول، معدل التفاعل، الإعجابات، معدل الرد، نمو المتابعين |
| **رسم بياني** | مخطط خطي لمدة 30 يوماً (الوصول مقابل التفاعل) |
| **الأعلى أداءً** | جدول المنشورات الأعلى تفاعلاً مع النسبة |
| **معدل الرد** | الرسائل المستلمة، المردود عليها، ومتوسط وقت الرد |
| **النشاط الأخير** | آخر 5 منشورات مع إحصائيات سريعة |
| **مقارنة الصفحات** | مقارنة جانبية بين صفحتين (7/30/90 يوماً) |

---

## 🧪 الاختبار

```bash
composer install
composer check
```

يستخدم Testbench.

---

## 🚀 نشر البكج

انظر [PUBLISHING.md](PUBLISHING.md) للتعليمات الكاملة.

إصدار Beta:

```bash
git tag -a v0.2.0-beta.1 -m "Analytics Suite Release"
git push origin v0.2.0-beta.1
```

---

## 🔒 الأمان

- احفظ كل الأسرار في `.env`.
- لا تطبع التوكنات في الـ Logs.
- غيّر أي توكن ظهر في صورة أو commit.
- أبقِ التحقق من توقيع الـ Webhook مفعّلاً.
- أعطِ توكن Meta الصلاحيات المطلوبة فقط.

---

## 📄 الترخيص

MIT. انظر [LICENSE](LICENSE).
