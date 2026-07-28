# Laravel Facebook Automation

[English](README.md)

بكج Laravel مع لوحة Filament 5 لأتمتة نشر منتجات المتجر على صفحات Facebook وإدارة الردود التلقائية.

> الإصدار الحالي تجريبي عام. ابدأ بوضع المراجعة وعلى صفحة اختبار قبل تفعيل النشر التلقائي الكامل.

## الميزات

- اختيار منتج تلقائياً مع منع التكرار خلال مدة قابلة للتعديل.
- تجهيز المنشور قبل موعد النشر، افتراضياً بـ30 دقيقة.
- وضع مراجعة أو نشر تلقائي كامل.
- توليد صياغة تسويقية عبر OpenAI Responses API.
- قالب محلي احتياطي عند غياب OpenAI أو فشل الطلب.
- منع السعر والخصم وروابط المنتجات من الظهور في المنشور العام.
- وضع رابط المنتج في أول تعليق من الصفحة.
- إرسال السعر والتفاصيل برسالة خاصة لمن يكتب أي تعليق.
- رد عام اختياري على تعليق العميل.
- Webhook موقّع والتحقق من `X-Hub-Signature-256`.
- Queue Jobs مع إعادة المحاولة ومنع التكرار.
- لوحة Filament للمنشورات وقواعد الرد وسجل الردود والإعدادات.
- تفعيل وتعطيل كل ميزة بشكل مستقل.
- ربط مرن مع أي جدول منتجات عبر Config أو `ProductProvider` مخصص.

## المتطلبات

- PHP 8.3 أو أحدث.
- Laravel 12 أو 13.
- Filament 5.
- Meta App وصفحة Facebook.
- Queue تعمل باستمرار في الإنتاج.

## التثبيت

بعد نشر البكج على Packagist:

```bash
composer require fenixthelord/laravel-facebook-automation:^0.1@beta
```

ثم:

```bash
php artisan facebook-automation:install --migrate
```

لإنشاء ملف جاهز لربط بنية منتجات غير تقليدية:

```bash
php artisan facebook-automation:install --migrate --provider
```

ينشئ الأمر:

```text
app/Facebook/CustomProductProvider.php
```

## إعداد `.env`

```env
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

OPENAI_API_KEY=
OPENAI_MODEL=gpt-5-mini
```

ثم:

```bash
php artisan optimize:clear
php artisan queue:restart
```

## صلاحيات Meta المعتادة

```text
pages_show_list
pages_read_engagement
pages_manage_metadata
pages_manage_posts
pages_manage_engagement
pages_messaging
```

الصلاحيات الفعلية تعتمد على Use Case وحالة App Review والأصول الممنوحة للتوكن. لا تضع أي Token داخل Git أو README أو الصور.

## Webhook

المسار الافتراضي:

```text
GET|POST /facebook-automation/webhook
```

رابط Callback:

```text
https://your-domain.com/facebook-automation/webhook
```

استخدم نفس قيمة `FACEBOOK_VERIFY_TOKEN` داخل Meta، واشترك في حقل `feed` لاستقبال التعليقات.

## تشغيل Queue والجدولة

Worker دائم:

```bash
php artisan queue:work \
  --queue=facebook,default \
  --sleep=2 \
  --tries=3 \
  --timeout=180
```

Cron للـScheduler:

```cron
* * * * * cd /path/to/app && php artisan schedule:run >> storage/logs/facebook-automation-scheduler.log 2>&1
```

على استضافة مشتركة بدون Supervisor:

```cron
* * * * * flock -n /tmp/facebook-automation-queue.lock -c "cd /path/to/app && php artisan queue:work --queue=facebook,default --stop-when-empty --sleep=1 --tries=3 --timeout=180 --max-time=240 >> storage/logs/facebook-automation-queue.log 2>&1"
```

داخل cPanel لا تضع `* * * * *` في خانة Command؛ اختر Once Per Minute من حقول الجدولة ثم ضع الأمر فقط.

## آلية المواعيد

عند ضبط وقت النشر `10:00` ومدة التجهيز `30` دقيقة:

```text
09:30 اختيار المنتج وتوليد المحتوى
09:30 ظهور المنشور في Filament للمراجعة الاختيارية
10:00 نشر آخر نسخة محفوظة
10:00 نشر رابط المنتج في أول تعليق
```

في وضع `review` يبقى المنشور مسودة. في وضع `automatic` ينشر تلقائياً عند الموعد.

## لوحة Filament

تسجل البكج نفسها تلقائياً في Panel باسم `admin` افتراضياً:

```text
Facebook Automation
├── Product Posts
├── Auto Replies
├── Reply Log
└── Settings
```

لتحديد Panels:

```env
FACEBOOK_AUTOMATION_FILAMENT_PANELS=admin,backoffice
```

للتسجيل اليدوي:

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

## ربط جدول المنتجات

لا يمكن لبكج عامة معرفة أسماء جداول وحقول كل متجر. يوجد مساران.

### ربط من Config

انشر الإعدادات:

```bash
php artisan vendor:publish --tag=facebook-automation-config
```

ثم عدّل:

```php
'products' => [
    'model' => App\Models\Product::class,

    'columns' => [
        'title' => 'name',
        'sku' => 'sku',
        'short_description' => 'short_description',
        'description' => 'description',
        'price' => 'price',
        'old_price' => 'old_price',
        'quantity' => 'quantity',
        'condition' => 'condition_label',
        'stock_label' => 'stock_label',
        'featured' => 'is_featured',
        'active' => null,
        'published' => null,
        'url' => null,
    ],

    'relations' => [
        'images' => 'images',
        'category' => 'category',
    ],

    'images' => [
        'disk' => 'public',
        'path_column' => 'path',
        'url_column' => 'url',
        'primary_column' => 'is_primary',
        'sort_column' => 'sort_order',
    ],

    'url' => [
        'route_name' => 'products.show',
        'route_parameter' => 'product',
        'route_key_column' => 'slug',
    ],
],
```

### ProductProvider مخصص

شغّل:

```bash
php artisan facebook-automation:install --provider
```

ثم ضع الكلاس في Config:

```php
'products' => [
    'provider' => App\Facebook\CustomProductProvider::class,
],
```

## سياسة المحتوى

قبل كل عملية نشر تعيد البكج فحص المنشور وتطبق القواعد التالية:

- حذف السعر والسعر القديم والخصم من المنشور العام.
- حذف أي رابط من المنشور العام.
- حذف عبارات مثل «لا توجد مواصفات إضافية».
- منع طلب كلمة محددة مثل «اكتب السعر».
- إنهاء المنشور بدعوة لكتابة أي تعليق.
- إبقاء السعر والرابط داخل الرسالة الخاصة.
- نشر رابط المنتج في أول تعليق مستقل.

## أوامر مهمة

فحص الإعداد:

```bash
php artisan facebook-automation:doctor --facebook
```

تجهيز موعد مستحق:

```bash
php artisan facebook-automation:prepare
```

تجهيز منتج محدد دون نشر:

```bash
php artisan facebook-automation:prepare --force --product=123
```

تجهيز ونشر منتج محدد:

```bash
php artisan facebook-automation:prepare --force --product=123 --publish
```

إرسال المنشورات الجاهزة التي وصل موعدها:

```bash
php artisan facebook-automation:publish-due
```

## الاختبار

```bash
composer install
composer check
```

## نشر البكج

التعليمات الكاملة داخل:

```text
PUBLISHING.md
```

أول Tag مقترح:

```bash
git tag -a v0.1.0-beta.1 -m "First public beta"
git push origin v0.1.0-beta.1
```

## الترخيص

MIT.
