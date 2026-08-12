<?php
// Add this section to your existing config/facebook-automation.php
// Place it before the closing ]; of the main array

    /*
    |--------------------------------------------------------------------------
    | Analytics & Reporting
    |--------------------------------------------------------------------------
    |
    | Configure the built-in analytics dashboard, exports, and alerts.
    |
    */
    'analytics' => [
        'enabled' => env('FACEBOOK_AUTOMATION_ANALYTICS_ENABLED', true),

        'exports' => [
            'enabled' => env('FACEBOOK_AUTOMATION_EXPORTS_ENABLED', true),
            'disk' => env('FACEBOOK_AUTOMATION_EXPORT_DISK', 'local'),
            'path' => env('FACEBOOK_AUTOMATION_EXPORT_PATH', 'exports/facebook-automation'),
        ],

        'alerts' => [
            'enabled' => env('FACEBOOK_AUTOMATION_ALERTS_ENABLED', true),
            'engagement_rate_threshold' => (float) env('FACEBOOK_AUTOMATION_ALERT_ENGAGEMENT_THRESHOLD', 2.0),
            'reach_drop_threshold' => (float) env('FACEBOOK_AUTOMATION_ALERT_REACH_DROP_THRESHOLD', 30.0),
            'notify_email' => env('FACEBOOK_AUTOMATION_ALERT_EMAIL'),
            'notify_slack_webhook' => env('FACEBOOK_AUTOMATION_ALERT_SLACK_WEBHOOK'),
            'notify_users' => env('FACEBOOK_AUTOMATION_ALERT_NOTIFY_USERS', false),
            'user_model' => env('FACEBOOK_AUTOMATION_ALERT_USER_MODEL', 'App\Models\User'),
        ],

        'sync' => [
            'schedule' => env('FACEBOOK_AUTOMATION_ANALYTICS_SYNC_SCHEDULE', '0 */6 * * *'),
            'posts_limit' => (int) env('FACEBOOK_AUTOMATION_ANALYTICS_POSTS_LIMIT', 50),
            'insights_days' => (int) env('FACEBOOK_AUTOMATION_ANALYTICS_INSIGHTS_DAYS', 30),
        ],
    ],
