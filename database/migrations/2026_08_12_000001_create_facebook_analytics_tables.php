<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('facebook_analytics_pages', function (Blueprint $table): void {
            $table->id();
            $table->string('page_id', 64)->unique();
            $table->string('name');
            $table->string('category')->nullable();
            $table->unsignedBigInteger('followers_count')->nullable();
            $table->text('access_token');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('is_active');
        });

        Schema::create('facebook_analytics_posts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('page_id')->constrained('facebook_analytics_pages')->cascadeOnDelete();
            $table->string('post_id', 128)->unique();
            $table->string('product_id', 64)->nullable()->index();
            $table->text('content')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamp('synced_at')->nullable();

            $table->unsignedBigInteger('reactions_count')->nullable()->comment('All reactions reported by Meta');
            $table->unsignedBigInteger('likes_count')->default(0)->comment('Like reactions only when separately available');
            $table->unsignedBigInteger('love_count')->default(0);
            $table->unsignedBigInteger('wow_count')->default(0);
            $table->unsignedBigInteger('haha_count')->default(0);
            $table->unsignedBigInteger('sad_count')->default(0);
            $table->unsignedBigInteger('angry_count')->default(0);
            $table->unsignedBigInteger('comments_count')->default(0);
            $table->unsignedBigInteger('shares_count')->default(0);

            $table->unsignedBigInteger('media_viewers_count')->nullable()->comment('Current unique Media Viewers metric');
            $table->unsignedBigInteger('media_views_count')->nullable()->comment('Current Media Views metric');
            $table->unsignedBigInteger('reach_count')->nullable()->comment('Legacy unique reach; retained for historical compatibility');
            $table->unsignedBigInteger('impressions_count')->nullable()->comment('Legacy impressions; retained for historical compatibility');
            $table->unsignedBigInteger('clicks_count')->nullable();
            $table->unsignedBigInteger('meta_engagements_count')->nullable()->comment('Meta-reported post engagement metric when available');

            $table->json('media')->nullable();
            $table->json('raw_data')->nullable();
            $table->timestamps();

            $table->index(['page_id', 'published_at']);
            $table->index(['page_id', 'synced_at']);
        });

        Schema::create('facebook_analytics_insights', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('page_id')->constrained('facebook_analytics_pages')->cascadeOnDelete();
            $table->date('date');

            $table->unsignedBigInteger('new_followers')->nullable()->comment('New followers metric when available');
            $table->unsignedBigInteger('posts_published')->default(0);
            $table->unsignedBigInteger('total_media_viewers')->nullable()->comment('Current daily unique Media Viewers metric');
            $table->unsignedBigInteger('total_media_views')->nullable()->comment('Current daily Media Views metric');
            $table->unsignedBigInteger('total_reach')->nullable()->comment('Legacy daily reach retained for historical compatibility');
            $table->unsignedBigInteger('total_impressions')->nullable()->comment('Legacy daily impressions retained for historical compatibility');
            $table->unsignedBigInteger('total_engagement')->nullable()->comment('Meta-reported page/post engagement metric when available');
            $table->unsignedBigInteger('messages_received')->nullable();
            $table->unsignedBigInteger('messages_replied')->nullable();
            $table->decimal('response_rate', 5, 2)->nullable()->comment('Messaging response rate; never used as post engagement rate');
            $table->decimal('avg_response_time', 8, 2)->nullable()->comment('Average messaging response time in minutes');
            $table->json('breakdown')->nullable();
            $table->timestamps();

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
