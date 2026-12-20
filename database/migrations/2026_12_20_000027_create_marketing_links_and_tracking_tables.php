<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('marketing_links', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            $table->string('slug', 80)->unique();
            $table->string('channel', 40)->default('meta_ads')->index();
            $table->string('utm_source', 60)->index();
            $table->string('utm_medium', 60)->default('paid_social');
            $table->string('utm_campaign', 100)->index();
            $table->string('utm_content', 100)->nullable();
            $table->string('target_path', 160)->default('/');
            $table->unsignedBigInteger('budget_idr')->default(0);
            $table->string('notes', 255)->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedBigInteger('clicks_count')->default(0);
            $table->unsignedBigInteger('unique_clicks_count')->default(0);
            $table->foreignId('created_by_admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('marketing_link_clicks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('marketing_link_id')->nullable()->constrained('marketing_links')->nullOnDelete();
            $table->string('utm_source', 60)->nullable()->index();
            $table->string('utm_medium', 60)->nullable();
            $table->string('utm_campaign', 100)->nullable()->index();
            $table->string('utm_content', 100)->nullable();
            $table->string('visitor_hash', 64)->index();
            $table->boolean('is_unique_daily')->default(true)->index();
            $table->boolean('is_bot')->default(false)->index();
            $table->string('referrer', 255)->nullable();
            $table->string('landing_path', 160)->nullable();
            $table->dateTime('clicked_at')->index();

            $table->index(['marketing_link_id', 'is_bot', 'clicked_at'], 'mlc_link_bot_date_idx');
            $table->index(['is_bot', 'clicked_at'], 'mlc_bot_date_idx');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->foreignId('marketing_link_id')
                ->nullable()
                ->after('acquisition_source_other')
                ->constrained('marketing_links')
                ->nullOnDelete();
            $table->string('utm_source', 60)->nullable()->index()->after('marketing_link_id');
            $table->string('utm_medium', 60)->nullable()->after('utm_source');
            $table->string('utm_campaign', 100)->nullable()->index()->after('utm_medium');
            $table->string('utm_content', 100)->nullable()->after('utm_campaign');
            $table->dateTime('attributed_at')->nullable()->after('utm_content');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('marketing_link_id');
            $table->dropColumn([
                'utm_source',
                'utm_medium',
                'utm_campaign',
                'utm_content',
                'attributed_at',
            ]);
        });

        Schema::dropIfExists('marketing_link_clicks');
        Schema::dropIfExists('marketing_links');
    }
};
