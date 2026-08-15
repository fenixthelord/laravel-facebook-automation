<?php

use Fenixthelord\FacebookAutomation\Services\DefaultProductProvider;

return [
    'enabled' => env('FACEBOOK_AUTOMATION_ENABLED', true),

    'graph' => [
        'version' => env('FACEBOOK_GRAPH_VERSION', 'v25.0'),
        'app_id' => env('FACEBOOK_APP_ID'),
        'app_secret' => env('FACEBOOK_APP_SECRET'),
        'page_id' => env('FACEBOOK_PAGE_ID'),
        'page_access_token' => env('FACEBOOK_PAGE_ACCESS_TOKEN'),
        'verify_token' => env('FACEBOOK_VERIFY_TOKEN'),
        'timeout' => (int) env('FACEBOOK_HTTP_TIMEOUT', 45),
        'retry_attempts' => (int) env('FACEBOOK_HTTP_RETRY_ATTEMPTS', 3),
        'retry_delay_ms' => (int) env('FACEBOOK_HTTP_RETRY_DELAY_MS', 250),
    ],

    'features' => [
        'automatic_posts' => env('FACEBOOK_AUTOMATION_POSTS', true),
        'ai_generation' => env('FACEBOOK_AUTOMATION_AI', true),
        'template_fallback' => env('FACEBOOK_AUTOMATION_TEMPLATE_FALLBACK', true),
        'private_replies' => env('FACEBOOK_AUTOMATION_PRIVATE_REPLIES', true),
        'public_replies' => env('FACEBOOK_AUTOMATION_PUBLIC_REPLIES', true),
        'link_comment' => env('FACEBOOK_AUTOMATION_LINK_COMMENT', true),
        'validate_webhook_signature' => env('FACEBOOK_VALIDATE_WEBHOOK_SIGNATURE', true),
        'allow_text_only_when_images_fail' => env('FACEBOOK_ALLOW_TEXT_ONLY_WHEN_IMAGES_FAIL', false),
    ],

    'queue' => [
        'connection' => env('FACEBOOK_AUTOMATION_QUEUE_CONNECTION'),
        'name' => env('FACEBOOK_AUTOMATION_QUEUE', 'facebook'),
        'tries' => (int) env('FACEBOOK_AUTOMATION_QUEUE_TRIES', 3),
    ],

    'schedule' => [
        'register' => env('FACEBOOK_AUTOMATION_REGISTER_SCHEDULE', true),
        'mode' => env('FACEBOOK_AUTOMATION_MODE', 'review'),
        'timezone' => env('FACEBOOK_AUTOMATION_TIMEZONE', env('APP_TIMEZONE', 'UTC')),
        'times' => array_values(array_filter(array_map(
            'trim',
            explode(',', env('FACEBOOK_AUTOMATION_TIMES', '09:00,12:00,15:00,18:00,21:00'))
        ))),
        'prepare_minutes' => (int) env('FACEBOOK_AUTOMATION_PREPARE_MINUTES', 30),
        'grace_minutes' => (int) env('FACEBOOK_AUTOMATION_GRACE_MINUTES', 15),
        'repeat_days' => (int) env('FACEBOOK_AUTOMATION_REPEAT_DAYS', 30),
        'include_out_of_stock' => env('FACEBOOK_AUTOMATION_INCLUDE_OUT_OF_STOCK', false),
    ],

    'content' => [
        'locale' => env('FACEBOOK_AUTOMATION_CONTENT_LOCALE', 'ar'),
        'currency' => env('FACEBOOK_AUTOMATION_CURRENCY', '$'),
        'max_images' => (int) env('FACEBOOK_AUTOMATION_MAX_IMAGES', 4),
        'keywords' => ['*'],
        'style_prompt' => env(
            'FACEBOOK_AUTOMATION_STYLE_PROMPT',
            'اكتب منشوراً تسويقياً قصيراً وطبيعياً باللهجة السورية البسيطة. ابدأ بمشكلة أو فائدة، ثم قدّم المنتج واستخدامه ومواصفاته المؤكدة فقط. لا تذكر السعر، ولا تضع أي رابط، ولا تخترع معلومات. اختم بجملة تشجع الزبون أن يكتب أي تعليق ليصله السعر والتفاصيل عالخاص.'
        ),
        'public_reply_template' => env(
            'FACEBOOK_AUTOMATION_PUBLIC_REPLY',
            '{name} أهلاً وسهلاً، بعتنالك السعر والتفاصيل عالخاص.'
        ),
        'link_comment_template' => env(
            'FACEBOOK_AUTOMATION_LINK_COMMENT_TEMPLATE',
            "كل التفاصيل والصور وطريقة الطلب موجودة هون 👇\n\n{product_url}\n\nإذا بدك السعر مباشرة، اكتب أي تعليق على المنشور وبيوصلك عالخاص."
        ),
    ],

    'openai' => [
        'api_key' => env('OPENAI_API_KEY'),
        'model' => env('OPENAI_MODEL', 'gpt-5-mini'),
        'base_url' => env('OPENAI_BASE_URL', 'https://api.openai.com/v1'),
        'timeout' => (int) env('OPENAI_TIMEOUT', 60),
        'max_output_tokens' => (int) env('OPENAI_MAX_OUTPUT_TOKENS', 1600),
    ],

    'products' => [
        'provider' => DefaultProductProvider::class,
        'model' => env('FACEBOOK_AUTOMATION_PRODUCT_MODEL', 'App\\Models\\Product'),
        'require_images' => env('FACEBOOK_AUTOMATION_REQUIRE_IMAGES', true),

        'columns' => [
            'id' => 'id',
            'title' => 'name',
            'sku' => 'sku',
            'short_description' => 'short_description',
            'description' => 'description',
            'price' => 'price',
            'old_price' => 'old_price',
            'quantity' => 'quantity',
            'condition' => 'condition_label',
            'stock_label' => 'stock_label',
            'active' => null,
            'published' => null,
            'featured' => 'is_featured',
            'url' => null,
        ],

        'active_values' => [true, 1, '1'],
        'published_values' => [true, 1, '1'],

        'scopes' => [
            'eligible' => null,
            'published' => 'published',
            'available' => 'available',
        ],

        'relations' => [
            'images' => 'images',
            'category' => 'category',
        ],

        'category' => [
            'title_column' => 'name',
            'key_column' => 'id',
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

    'filament' => [
        'enabled' => env('FACEBOOK_AUTOMATION_FILAMENT', true),
        'panel_ids' => array_values(array_filter(array_map(
            'trim',
            explode(',', env('FACEBOOK_AUTOMATION_FILAMENT_PANELS', 'admin'))
        ))),
        'navigation_group' => env('FACEBOOK_AUTOMATION_NAVIGATION_GROUP', 'Facebook Automation'),
    ],

    'routes' => [
        'prefix' => env('FACEBOOK_AUTOMATION_ROUTE_PREFIX', 'facebook-automation'),
        'middleware' => [],
    ],

    'webhook' => [
        'idempotency_ttl_seconds' => (int) env('FACEBOOK_WEBHOOK_IDEMPOTENCY_TTL', 86400),
    ],

    'analytics' => [
        'enabled' => env('FACEBOOK_AUTOMATION_ANALYTICS_ENABLED', true),

        'sync' => [
            'posts_limit' => (int) env('FACEBOOK_AUTOMATION_ANALYTICS_POSTS_LIMIT', 50),
            'insights_days' => (int) env('FACEBOOK_AUTOMATION_ANALYTICS_INSIGHTS_DAYS', 30),
            'max_pages' => (int) env('FACEBOOK_AUTOMATION_ANALYTICS_MAX_PAGES', 20),
            'schedule' => env('FACEBOOK_AUTOMATION_ANALYTICS_SCHEDULE', '0 2 * * *'),
            'page_metrics' => array_values(array_filter(array_map(
                'trim',
                explode(',', env(
                    'FACEBOOK_AUTOMATION_ANALYTICS_PAGE_METRICS',
                    'page_daily_follows_unique,page_total_media_view_unique,page_media_view,page_post_engagements,page_messages_received,page_messages_replied,page_response_rate,page_response_time'
                ))
            ))),
            'post_metrics' => array_values(array_filter(array_map(
                'trim',
                explode(',', env(
                    'FACEBOOK_AUTOMATION_ANALYTICS_POST_METRICS',
                    'post_total_media_view_unique,post_media_view,post_engagements,post_clicks'
                ))
            ))),
        ],

        'exports' => [
            'enabled' => env('FACEBOOK_AUTOMATION_EXPORTS_ENABLED', true),
            'disk' => env('FACEBOOK_AUTOMATION_EXPORTS_DISK', 'local'),
            'path' => env('FACEBOOK_AUTOMATION_EXPORTS_PATH', 'exports/facebook-automation'),
        ],

        'alerts' => [
            'enabled' => env('FACEBOOK_AUTOMATION_ALERTS_ENABLED', true),
            'schedule' => env('FACEBOOK_AUTOMATION_ALERTS_SCHEDULE', '0 9 * * *'),
            'engagement_rate_threshold' => (float) env('FACEBOOK_AUTOMATION_ENGAGEMENT_THRESHOLD', 2.0),
            'reach_drop_threshold' => (float) env('FACEBOOK_AUTOMATION_REACH_DROP_THRESHOLD', 30.0),
            'notify_email' => env('FACEBOOK_AUTOMATION_ALERT_EMAIL'),
            'notify_slack_webhook' => env('FACEBOOK_AUTOMATION_SLACK_WEBHOOK'),
        ],
    ],
];
