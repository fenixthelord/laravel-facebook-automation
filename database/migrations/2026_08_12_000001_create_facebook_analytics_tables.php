<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('facebook_analytics_pages', function (Blueprint $table) {
            $table->id();
            $table->string('page_id', 64)->unique();
            $table->string('name');
            $table->string('category')->nullable();
            $table->unsignedBigInteger('followers_count')->default(0);
            $table->text('access_token'); // NOT nullable — a page without token is useless
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('is_active');
        });

        Schema::create('facebook_analytics_posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('page_id')->constrained('facebook_analytics_pages')->cascadeOnDelete();
            $table->string('post_id', 128)->unique();
            $table->string('product_id', 64)->nullable()->index();
            $table->text('content')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamp('synced_at')->nullable();

            // Engagement metrics
            $table->unsignedBigInteger('likes_count')->default(0);
            $table->unsignedBigInteger('love_count')->default(0);
            $table->unsignedBigInteger('wow_count')->default(0);
            $table->unsignedBigInteger('haha_count')->default(0);
            $table->unsignedBigInteger('sad_count')->default(0);
            $table->unsignedBigInteger('angry_count')->default(0);
            $table->unsignedBigInteger('comments_count')->default(0);
            $table->unsignedBigInteger('shares_count')->default(0);

            // Reach & Impressions (FIXED: separated)
            $table->unsignedBigInteger('reach_count')->default(0)->comment('Unique people who saw the post');
            $table->unsignedBigInteger('impressions_count')->default(0)->comment('Total times the post was displayed');
            $table->unsignedBigInteger('clicks_count')->default(0);

            $table->json('media')->nullable();
            $table->json('raw_data')->nullable();
            $table->timestamps();

            $table->index(['page_id', 'published_at']);
            $table->index(['page_id', 'synced_at']);
        });

        Schema::create('facebook_analytics_insights', function (Blueprint $table) {
            $table->id();
            $table->foreignId('page_id')->constrained('facebook_analytics_pages')->cascadeOnDelete();
            $table->date('date');

            // Follower metrics (FIXED: using page_new_likes as proxy, documented)
            $table->unsignedBigInteger('new_followers')->default(0)->comment('page_new_likes metric from Graph API');

            // Post metrics
            $table->unsignedBigInteger('posts_published')->default(0)->comment('Count of posts published on this date');

            // Reach & Impressions (FIXED: separated)
            $table->unsignedBigInteger('total_reach')->default(0)->comment('page_impressions_unique or page_posts_impressions_unique');
            $table->unsignedBigInteger('total_impressions')->default(0)->comment('page_impressions or page_posts_impressions');

            // Engagement
            $table->unsignedBigInteger('total_engagement')->default(0)->comment('page_post_engagements or page_consumptions');

            // Messaging
            $table->unsignedBigInteger('messages_received')->default(0);
            $table->unsignedBigInteger('messages_replied')->default(0);
            $table->decimal('response_rate', 5, 2)->default(0)->comment('Percentage of messages replied');
            $table->decimal('avg_response_time', 8, 2)->default(0)->comment('Average response time in minutes');

            $table->json('breakdown')->nullable();
            $table->timestamps();

            // Prevent duplicate snapshots
            $table->unique(['page_id', 'date'], 'fb_analytics_insights_page_date_unique');
            $table->index(['page_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('facebook_analytics_insights');
        Schema::dropIfExists('facebook_analytics_posts');
        Schema::dropIfExists('facebook_analytics_pages');
    }
};
