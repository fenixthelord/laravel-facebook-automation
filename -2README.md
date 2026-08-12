\# Laravel Facebook Automation Package — Full Audit, Fix \& Stabilization Prompt



أريد منك إجراء \*\*مراجعة تقنية شاملة وإصلاح كامل\*\* لهذا المشروع Laravel Package، وليس مجرد إصلاح سطحي للمشاكل المذكورة.



الهدف هو تجهيز الحزمة لإصدار \*\*`v0.2.0-beta.1` مستقر قدر الإمكان\*\*، مع الحفاظ على Backward Compatibility وعدم كسر الـ public API إلا إذا كان هناك خطأ واضح يستوجب ذلك.



\## المطلوب منك



ابدأ أولًا بقراءة المشروع كاملًا وفهم:



\* بنية الـ package.

\* `composer.json`.

\* `composer.lock`.

\* Service Providers.

\* Config files.

\* Models.

\* Services.

\* Jobs.

\* Commands.

\* Notifications.

\* Webhooks.

\* Analytics.

\* Database migrations.

\* Tests.

\* README.

\* CHANGELOG.

\* BUILD\_REPORT أو أي ملفات توثيق خاصة بالإصدار.



لا تفترض أن المشاكل أدناه هي المشاكل الوحيدة.



قم بعمل \*\*Audit شامل\*\* واكتشف أي:



\* Bugs.

\* Incorrect config keys.

\* Logic errors.

\* Naming inconsistencies.

\* Security issues.

\* Laravel best-practice violations.

\* Package-design issues.

\* Missing validation.

\* Incorrect Graph API handling.

\* Race conditions.

\* Duplicate processing.

\* Queue issues.

\* Database issues.

\* Broken commands.

\* Broken notifications.

\* Incorrect analytics calculations.

\* Missing test coverage.

\* Documentation/version inconsistencies.



بعد ذلك أصلح جميع المشاكل المكتشفة.



\---



\# المشاكل المعروفة التي يجب إصلاحها



\## 1. Facebook Graph API version config bug



يوجد عدم تطابق في مسار إعداد Graph API version.



الكود في:



`FacebookAnalyticsGraphService`



يقرأ:



`facebook-automation.facebook.graph\_version`



بينما إعداد المشروع الفعلي موجود تحت شيء مشابه لـ:



`facebook-automation.graph.version`



يجب:



\* تحديد الـ config key الرسمي الوحيد.

\* تعديل جميع أجزاء المشروع لاستخدام نفس المفتاح.

\* التأكد من أن:



`FACEBOOK\_GRAPH\_VERSION`



يؤثر فعليًا على جميع Facebook Graph API requests، بما فيها Analytics.



\* إضافة test يثبت أن تغيير config version يغيّر الـ endpoint المستخدم.



\---



\## 2. Analytics alerts config paths are broken



إعدادات التنبيهات موجودة تحت:



`facebook-automation.analytics.alerts`



لكن `CheckEngagementAlert` يبحث عن:



`facebook-automation.alerts.notify\_email`



و:



`facebook-automation.alerts.notify\_slack\_webhook`



يجب توحيد جميع المسارات.



يفضل اعتماد:



`facebook-automation.analytics.alerts.\*`



ثم تحديث كل الكود والتوثيق والاختبارات وفق ذلك.



أضف tests للتأكد من قراءة إعدادات:



\* Email.

\* Slack webhook.

\* Engagement threshold.

\* Reach drop threshold.

\* Enable/disable alerts.



\---



\## 3. Incorrect engagement calculation



يوجد خطأ منطقي خطير في:



`CheckEngagementAlert`



حيث متغير باسم قريب من:



`lastWeekAvgEngagement`



يحسب فعليًا:



`avg('response\_rate')`



وهذا ليس Engagement Rate للمنشورات.



يجب:



\* تحديد التعريف الصحيح لـ Engagement Rate المستخدم في المشروع.

\* استخدام بيانات المنشورات الفعلية.

\* عدم خلط Messaging Response Rate مع Post Engagement Rate.

\* إعادة تسمية المتغيرات إن لزم لتكون واضحة وصحيحة.

\* إضافة unit tests للحساب.



يفضل أن تكون صيغة Engagement Rate واضحة ومثبتة في الكود والتوثيق، مثل:



`engagements / reach \* 100`



أو الصيغة الأنسب حسب البيانات المتوفرة من Meta API.



يجب التعامل مع division by zero بأمان.



\---



\## 4. Alert thresholds are hard-coded



الإعدادات تحتوي على قيم مثل:



`engagement\_rate\_threshold = 2.0`



و:



`reach\_drop\_threshold = 30`



لكن Command الخاص بالتنبيهات يعيد تعريف قيم hard-coded.



هذا غير مقبول.



يجب:



\* إزالة القيم hard-coded من business logic.

\* جعل config هو source of truth.

\* دعم environment variables إن كانت الحزمة مصممة لذلك.

\* إضافة tests تثبت أن تغيير config يغير behavior فعليًا.



\---



\## 5. Package should not assume `App\\Models\\User`



يوجد كود في التنبيهات يفترض:



`\\App\\Models\\User`



ويرسل Notification لكل المستخدمين.



هذا تصميم غير مناسب لحزمة Laravel reusable.



يجب إعادة تصميم آلية المستلمين.



الحزمة يجب ألا تفترض وجود:



`App\\Models\\User`



ولا تفترض بنية تطبيق المستهلك.



استخدم تصميم package-friendly مثل أحد الخيارات التالية:



\* Configurable notification recipients.

\* Email addresses داخل config.

\* Callback/resolver.

\* Event يمكن للتطبيق الاستماع إليه.

\* Notification routing via Laravel `Notification::route()`.

\* Contract/interface يمكن للمستخدم تخصيصه.



اختر الحل الأبسط والأكثر قابلية لإعادة الاستخدام.



يجب ألا يتم إرسال Notifications لجميع users بشكل افتراضي.



أضف tests لهذا السلوك.



\---



\# Analytics correctness audit



راجع Analytics بالكامل وليس فقط المشاكل السابقة.



\## 6. Reach vs Impressions



يوجد استخدام لـ:



`page\_impressions`



ثم تخزينه أو التعامل معه كأنه:



`total\_reach`



وهذا غير صحيح.



Reach وImpressions metrics مختلفان.



يجب:



\* تحديد Metric الصحيح لكل field.

\* عدم تخزين impressions داخل reach.

\* إن كان المشروع يحتاج الاثنين فأضف فصلًا واضحًا بينهما.

\* حافظ على backward compatibility قدر الإمكان.



راجع أسماء database columns وDTOs وexports وواجهات Filament إن وجدت.



\---



\## 7. New likes vs follower growth



يوجد استخدام لـ:



`page\_new\_likes`



وتقديمه كـ:



Follower Growth



تحقق من Meta Graph API metric المناسبة للإصدار المستخدم.



استخدم metric يعكس Followers فعلًا إذا كانت متاحة.



إذا لم تكن متاحة أو تختلف حسب Graph API version:



\* تعامل مع ذلك بشكل واضح.

\* لا تسم metric باسم مختلف عن معناها.

\* وثق الاختلاف.



\---



\## 8. Analytics fields that are never populated



تحقق من جميع analytics fields مثل:



\* `posts\_published`

\* `clicks\_count`

\* `total\_reach`

\* `impressions`

\* `engagement\_rate`

\* `response\_rate`

\* follower metrics

\* reactions/comments/shares

\* أي metric إضافية



تأكد أن كل field:



1\. له مصدر بيانات فعلي.

2\. يتم populated أثناء sync.

3\. له type صحيح.

4\. يظهر بشكل صحيح في exports.

5\. له test.



إذا كان هناك field لا يمكن تعبئته أو غير مستخدم:



\* إما قم بتنفيذه.

\* أو أزله إذا كان آمنًا.

\* أو وثق أنه nullable/optional.



لا تترك fields توحي بأنها تعمل بينما لا يتم حسابها.



\---



\# Facebook Graph API audit



راجع كل integration مع Meta/Facebook Graph API.



تأكد من:



\* Base URL.

\* Graph API version.

\* Endpoint paths.

\* Query parameters.

\* Access token handling.

\* Pagination.

\* Rate limits.

\* HTTP failures.

\* Timeouts.

\* Retries.

\* Invalid/expired tokens.

\* Permission errors.

\* API error responses.

\* Empty responses.

\* Missing fields.

\* Deprecated metrics.

\* JSON parsing.



لا تسجل access tokens داخل logs أو exceptions.



استخدم Laravel HTTP client بشكل سليم.



إن كان retry مناسبًا، لا تعمل retry عشوائيًا للأخطاء غير القابلة لإعادة المحاولة.



\---



\# Webhook security audit



راجع webhook implementation بالكامل.



المشروع يستخدم:



`X-Hub-Signature-256`



وHMAC verification.



تأكد من:



\* استخدام raw request body الصحيح.

\* SHA-256.

\* `hash\_equals`.

\* رفض signature غير الصالحة.

\* التعامل مع missing signature.

\* عدم كشف app secret.

\* webhook verification challenge.

\* validation الصحيحة.

\* idempotency / duplicate webhook events إن كان ذلك ممكنًا.

\* عدم معالجة نفس event عدة مرات بشكل يؤدي لتكرار actions.



أضف feature tests للـ webhook تشمل:



\* Valid signature.

\* Invalid signature.

\* Missing signature.

\* Valid verification challenge.

\* Invalid verify token.

\* Malformed payload.



\---



\# Queue / Job reliability



راجع جميع Jobs.



تأكد من:



\* Retry strategy.

\* `tries`.

\* `backoff`.

\* timeouts.

\* failed jobs.

\* idempotency.

\* duplicate dispatch.

\* serialization.

\* model serialization.

\* exception handling.



لا تجعل Facebook API failures تسبب silent failure.



استخدم logging مفيد لكن بدون secrets.



إذا كانت بعض jobs قد تنفذ مرتين بسبب queue retry، اجعل عملياتها idempotent قدر الإمكان.



\---



\# Database audit



راجع migrations وModels.



تحقق من:



\* Indexes.

\* Unique constraints.

\* Foreign keys.

\* Nullable fields.

\* Decimal precision.

\* Dates/timezones.

\* JSON columns.

\* casts.

\* encrypted casts.

\* fillable/guarded.

\* duplicate records.



خصوصًا بيانات Analytics:



يجب منع تكرار نفس analytics snapshot لنفس:



\* Page.

\* Date.

\* Metric period.



إذا كان ذلك منطقيًا في تصميم المشروع.



أضف unique/index constraints المناسبة دون كسر الاستخدام الحالي.



\---



\# Access-token security



Access tokens يجب ألا تظهر plain text في:



\* logs.

\* exceptions.

\* debug output.

\* exports.

\* API resources.



إذا كان Model يستخدم Laravel encrypted cast فهذا جيد، لكن تحقق من كل الأماكن الأخرى.



اختبر عملية الحفظ والاسترجاع.



\---



\# Package architecture



هذه Laravel Package وليست Laravel Application.



لذلك لا تستخدم افتراضات مثل:



\* `App\\Models\\User`.

\* application-specific routes.

\* hard-coded app namespaces.

\* paths خاصة بتطبيق معين.

\* assumptions حول authentication implementation.



الحزمة يجب أن تكون قابلة للتثبيت داخل مشاريع Laravel مختلفة.



راجع كل namespaces والbindings والcontracts والconfig publishing.



\---



\# Configuration cleanup



اجعل ملف config مرتبًا وواضحًا.



يجب أن يكون هناك source of truth واحد لكل setting.



راجع كل calls من نوع:



`config('facebook-automation....')`



وقارنها فعليًا مع config file.



ابحث آليًا عن جميع config paths وتأكد أنها صحيحة.



لا تستخدم:



`env()`



داخل Services أو Models أو Jobs.



`env()` يجب أن يكون داخل config files فقط.



\---



\# Commands audit



راجع جميع Artisan Commands.



لكل command:



\* تحقق من input validation.

\* readable output.

\* exit codes.

\* exception handling.

\* dry failure behavior.

\* empty dataset behavior.



بالنسبة لـ Analytics commands:



تأكد من صحة الفترة الزمنية والحسابات وعدم استخدام بيانات مختلفة عن اسم المتغير.



\---



\# Filament audit



إذا كان المشروع يحتوي على Filament resources/pages/widgets:



راجع compatibility مع النسخة المقفولة في `composer.lock`.



تحقق من:



\* Filament v5 compatibility.

\* namespaces.

\* Resources.

\* Tables.

\* Forms.

\* Widgets.

\* deprecated APIs.

\* permissions.



لا تستخدم API قديمة خاصة بـ Filament v3 أو v4 إذا كان المشروع يستخدم v5.



\---



\# Laravel compatibility



المشروع الحالي يبدو أنه يستخدم Laravel 13.



راجع:



\* composer constraints.

\* package discovery.

\* service providers.

\* commands.

\* migrations.

\* HTTP client.

\* notifications.

\* queue.

\* scheduler.

\* tests.



تأكد أن الكود متوافق مع Laravel versions التي يعلن عنها `composer.json`.



إذا كان `composer.json` يدعي دعم Laravel versions أقدم، اختبر أن الكود لا يستخدم APIs غير متوفرة فيها.



إذا لم يكن ممكنًا ضمان التوافق، عدّل constraints والتوثيق بدل إعطاء compatibility مزيفة.



\---



\# Testing requirements



الوضع الحالي يحتوي على عدد قليل جدًا من الاختبارات مقارنة بحجم المشروع.



أريد توسيع test suite بشكل جدي.



استخدم PHPUnit / Pest حسب setup الحالي، ويفضل الحفاظ على نفس أسلوب المشروع.



أضف اختبارات على الأقل للأجزاء التالية:



\## Config



\* Correct graph version.

\* Alerts settings.

\* thresholds.

\* disabled alerts.



\## Webhooks



\* Signature verification.

\* Verification challenge.

\* invalid requests.

\* duplicate processing.



\## Graph API



استخدم:



`Http::fake()`



لا تستخدم Facebook API الحقيقي أثناء tests.



اختبر:



\* Success.

\* 400.

\* 401.

\* 403.

\* 429.

\* 500.

\* malformed JSON.

\* empty data.

\* pagination.



\## Analytics



اختبر:



\* reach.

\* impressions.

\* engagement.

\* response rate.

\* follower growth.

\* zero division.

\* missing metrics.

\* aggregation.

\* date ranges.



\## Alerts



اختبر:



\* Engagement below threshold.

\* Reach drop.

\* No alert when metrics healthy.

\* notifications disabled.

\* email recipient.

\* Slack recipient.



\## Jobs



اختبر:



\* dispatch.

\* success.

\* failure.

\* retry-safe behavior.



\## Models



اختبر:



\* casts.

\* encrypted token.

\* relationships.

\* scopes.



\## Commands



اختبر exit status والمخرجات والنتائج.



\---



\# Version consistency



يوجد تضارب حالي بين ملفات المشروع.



مثلًا:



README يشير إلى:



`v0.2.0 beta`



بينما BUILD\_REPORT يشير إلى:



`v0.1.0-beta.2`



وCHANGELOG يحتوي على إصدار مثل:



`v0.1.0-beta.3`



أريد توحيد النسخة المستهدفة إلى:



`v0.2.0-beta.1`



إذا لم يكن هناك سبب تقني يمنع ذلك.



حدّث:



\* README.md

\* README Arabic إن وجد.

\* CHANGELOG.md

\* BUILD\_REPORT.md

\* composer metadata إن كان يحتوي version.

\* documentation.

\* install examples.



لا تضف `"version"` داخل `composer.json` إذا كان المشروع يعتمد على Git tags وPackagist، إلا إذا كانت موجودة أصلًا وهناك سبب للحفاظ عليها.



\---



\# CHANGELOG



أضف section واضح:



`v0.2.0-beta.1`



واشرح بشكل مختصر:



\* Analytics fixes.

\* Correct Graph config.

\* Alert system fixes.

\* Notification recipient redesign.

\* Reach/impressions correction.

\* Improved tests.

\* Security/reliability improvements.

\* Documentation cleanup.



\---



\# Documentation



بعد تعديل الكود، راجع README بالكامل.



تأكد أن أمثلة:



\* Installation.

\* Config publishing.

\* Environment variables.

\* Facebook credentials.

\* Webhook.

\* Queue.

\* Scheduler.

\* Analytics.

\* Alerts.

\* Filament.

\* Commands.



تطابق الكود الفعلي 100%.



لا تترك documentation لأشياء غير موجودة.



ولا تترك feature موجودة بدون توثيق أساسي.



\---



\# Code quality



طبق:



\* PSR-12.

\* Laravel conventions.

\* meaningful naming.

\* strict and clear types حيث يناسب.

\* dependency injection بدل static coupling عندما يكون مفيدًا.

\* small focused methods.

\* no duplicated business logic.



لا تقم بإعادة كتابة المشروع بالكامل بلا داعٍ.



قم بعمل refactoring فقط عندما يحل مشكلة حقيقية أو يحسن maintainability بوضوح.



\---



\# Backward compatibility



حاول ألا تكسر public APIs الموجودة.



إذا كان تغيير breaking ضروريًا:



1\. حاول أولًا توفير compatibility layer.

2\. استخدم deprecated alias إذا كان ذلك منطقيًا.

3\. وثق التغيير في CHANGELOG.



خصوصًا config keys القديمة:



إذا كان المستخدمون قد يعتمدون عليها بالفعل، يمكن مؤقتًا دعم fallback من القديم إلى الجديد مع توثيق أن القديم deprecated.



\---



\# Static verification



بعد الإصلاح:



شغل كل الأدوات الموجودة في المشروع مثل:



`composer validate`



والـ test suite.



وشغل syntax check لجميع PHP files.



إذا كان المشروع يستخدم:



\* PHPStan / Larastan.

\* Pint.

\* PHP CS Fixer.

\* Rector.



شغل الموجود فقط، ولا تضف أدوات ثقيلة بلا داعٍ.



\---



\# ممنوع



لا تقم بـ:



\* حذف features لمجرد أن إصلاحها أصعب.

\* تجاهل failing tests.

\* تغيير behavior بدون توثيق.

\* تخزين secrets.

\* استخدام real Facebook API أثناء الاختبارات.

\* hard-code access tokens.

\* hard-code recipients.

\* hard-code Graph API version.

\* hard-code analytics thresholds.

\* افتراض وجود `App\\Models\\User`.

\* إخفاء exceptions المهمة بـ empty `catch`.

\* ادعاء أن شيء تم اختباره إذا لم يتم تشغيله فعليًا.



\---



\# طريقة التنفيذ



نفّذ العمل، لا تكتفِ بإعطائي تقريرًا أو اقتراحات.



رتب عملك بهذا الشكل:



1\. Audit repository.

2\. Identify confirmed issues.

3\. Fix configuration inconsistencies.

4\. Fix Analytics logic.

5\. Fix alert/notification architecture.

6\. Audit Graph API integration.

7\. Harden webhooks.

8\. Improve Jobs reliability.

9\. Fix database/model issues.

10\. Add/expand tests.

11\. Run tests and static checks.

12\. Fix all failures الناتجة عن التعديلات.

13\. Update documentation.

14\. Update CHANGELOG/version references.

15\. Give final report.



إذا ظهر test failure موجود أصلًا قبل تعديلاتك، حدده بوضوح، لكن حاول إصلاحه إذا كان داخل نطاق المشروع.



\---



\# التقرير النهائي المطلوب



في النهاية أعطني تقريرًا بهذه الصيغة:



\## 1. Problems Found



قائمة بكل المشاكل التي وجدتها، بما فيها المشاكل التي لم أذكرها في هذا البرومبت.



لكل مشكلة اذكر:



\* File.

\* Problem.

\* Impact.

\* Fix.



\## 2. Files Changed



قائمة الملفات التي تم تعديلها مع سبب مختصر.



\## 3. Analytics Fixes



اشرح كيف أصبحت metrics تُحسب بعد التصحيح.



\## 4. Security Improvements



كل تحسين أمني تم.



\## 5. Tests Added



اذكر الاختبارات الجديدة وما الذي تغطيه.



\## 6. Test Results



أعطني النتائج الفعلية مثل:



\* Total tests.

\* Passed.

\* Failed.

\* Assertions.



ولا تقل "all tests pass" إلا إذا قمت فعلًا بتشغيلها.



\## 7. Commands Executed



اذكر أوامر validation/testing المهمة التي شغلتها.



\## 8. Remaining Issues



أي مشكلة لم تستطع حلها وسبب ذلك.



إذا لم يبق شيء، قل بوضوح:



`No known blocking issues remain.`



\## 9. Release Readiness



حدد واحدة فقط:



\* `NOT READY`

\* `READY FOR BETA`

\* `READY FOR RELEASE`



مع توضيح مختصر لسبب الحكم.



\---



\# Definition of Done



لا تعتبر المهمة مكتملة إلا عندما:



\* لا توجد PHP syntax errors.

\* Config keys متناسقة.

\* Analytics calculations صحيحة منطقيًا.

\* Reach وImpressions غير مختلطين.

\* Alerts تستخدم config فعليًا.

\* لا يوجد افتراض `App\\Models\\User`.

\* Graph API version موحد.

\* Tokens لا تتسرب.

\* Tests المهمة موجودة.

\* جميع tests التي يمكن تشغيلها ناجحة.

\* Documentation مطابقة للكود.

\* Version references موحدة.

\* CHANGELOG محدث.

\* لا توجد known critical bugs لم يتم توثيقها.



تعامل مع المشروع كما لو أنك ستنشره بنفسك على Packagist وسيستخدمه مطورون آخرون في production.



