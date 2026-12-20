<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('custom_campaign_submissions', 'admin_note')) {
            Schema::table('custom_campaign_submissions', function (Blueprint $table): void {
                $table->string('admin_note', 255)->nullable()->after('review_status');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('custom_campaign_submissions', 'admin_note')) {
            Schema::table('custom_campaign_submissions', function (Blueprint $table): void {
                $table->dropColumn('admin_note');
            });
        }
    }
};
