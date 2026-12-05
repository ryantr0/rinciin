<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('acquisition_source', 40)->nullable()->index()->after('anonymized_at');
            $table->string('acquisition_source_other', 150)->nullable()->after('acquisition_source');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex(['acquisition_source']);
            $table->dropColumn(['acquisition_source', 'acquisition_source_other']);
        });
    }
};
