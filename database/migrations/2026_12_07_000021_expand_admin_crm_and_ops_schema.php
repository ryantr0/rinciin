<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admins', function (Blueprint $table): void {
            $table->string('appearance_mode', 10)->default('light')->after('role');
            $table->string('theme_color', 20)->default('shopeefood')->after('appearance_mode');
            $table->boolean('is_active')->default(true)->after('theme_color');
            $table->dateTime('blocked_at')->nullable()->after('is_active');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dateTime('last_login_at')->nullable()->index()->after('pro_expires_at');
            $table->dateTime('last_active_at')->nullable()->index()->after('last_login_at');
            $table->dateTime('blocked_at')->nullable()->index()->after('last_active_at');
            $table->string('blocked_reason', 255)->nullable()->after('blocked_at');
            $table->foreignId('blocked_by_admin_id')->nullable()->after('blocked_reason')->constrained('admins')->nullOnDelete();
            $table->boolean('is_partner')->default(false)->after('blocked_by_admin_id');
            $table->string('partner_note', 160)->nullable()->after('is_partner');
        });

        Schema::create('customer_tags', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 60)->unique();
            $table->string('slug', 60)->unique();
            $table->string('color_hex', 20)->default('#EA580C');
            $table->string('description', 160)->nullable();
            $table->timestamps();
        });

        Schema::create('customer_tag_assignments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('customer_tag_id')->constrained('customer_tags')->cascadeOnDelete();
            $table->foreignId('assigned_by_admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['user_id', 'customer_tag_id'], 'cust_tag_assign_unique');
        });

        Schema::create('customer_notes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->text('note');
            $table->boolean('is_pinned')->default(false);
            $table->timestamps();

            $table->index(['user_id', 'is_pinned', 'id'], 'cust_notes_user_pin_idx');
        });

        Schema::create('whatsapp_message_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('whatsapp_number', 20)->index();
            $table->string('message_type', 40)->default('notification')->index();
            $table->string('message_preview', 300);
            $table->string('status', 20)->default('sent')->index();
            $table->string('gateway_message_id', 100)->nullable();
            $table->unsignedInteger('delivery_latency_ms')->nullable();
            $table->string('error_message', 255)->nullable();
            $table->foreignId('sent_by_admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('admin_wa_broadcasts', function (Blueprint $table): void {
            $table->id();
            $table->string('title', 140);
            $table->string('audience_segment', 40)->index();
            $table->text('message_template');
            $table->unsignedInteger('recipient_count')->default(0);
            $table->unsignedInteger('sent_count')->default(0);
            $table->unsignedInteger('failed_count')->default(0);
            $table->string('status', 24)->default('completed');
            $table->foreignId('sent_by_admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->dateTime('started_at')->nullable();
            $table->dateTime('completed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('in_app_announcements', function (Blueprint $table): void {
            $table->id();
            $table->string('title', 140);
            $table->string('body', 350);
            $table->string('tone', 20)->default('info');
            $table->string('target_plan', 20)->default('all');
            $table->string('cta_label', 60)->nullable();
            $table->string('cta_url', 255)->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();
            $table->foreignId('created_by_admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('promo_codes', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('label', 120);
            $table->string('discount_type', 24)->default('fixed_idr');
            $table->unsignedInteger('discount_value')->default(0);
            $table->unsignedInteger('max_uses')->nullable();
            $table->unsignedInteger('used_count')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('expires_at')->nullable();
            $table->foreignId('created_by_admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('subscriptions', function (Blueprint $table): void {
            $table->foreignId('promo_code_id')->nullable()->after('plan_code')->constrained('promo_codes')->nullOnDelete();
            $table->unsignedInteger('discount_idr')->default(0)->after('amount_idr');
        });

        Schema::create('status_incidents', function (Blueprint $table): void {
            $table->id();
            $table->string('component_key', 40)->index();
            $table->string('title', 160);
            $table->string('status', 24)->default('investigating');
            $table->string('impact', 24)->default('minor');
            $table->json('updates_json')->nullable();
            $table->dateTime('resolved_at')->nullable();
            $table->foreignId('created_by_admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamps();
        });

        // Seed tag CRM bawaan untuk segmentasi cepat customer
        $now = now();
        $defaultTags = [
            ['name' => 'VIP', 'slug' => 'vip', 'color_hex' => '#EA580C', 'description' => 'Merchant aktif prioritas & loyal'],
            ['name' => 'High Intent', 'slug' => 'high-intent', 'color_hex' => '#0284C7', 'description' => 'Potensi kuat upgrade Pro dalam waktu dekat'],
            ['name' => 'Butuh Follow-Up', 'slug' => 'butuh-follow-up', 'color_hex' => '#D97706', 'description' => 'Perlu dibantu tim support lewat WhatsApp'],
            ['name' => 'Alarm Boncos', 'slug' => 'alarm-boncos', 'color_hex' => '#DC2626', 'description' => 'Memiliki menu dengan HPP melebihi harga jual'],
            ['name' => 'Multi-Cabang', 'slug' => 'multi-cabang', 'color_hex' => '#15803D', 'description' => 'Pemilik lebih dari 1 profil usaha'],
            ['name' => 'Rekanan Komunitas', 'slug' => 'rekanan-komunitas', 'color_hex' => '#52525B', 'description' => 'Akun partner atau komunitas UMKM'],
        ];

        foreach ($defaultTags as $tag) {
            DB::table('customer_tags')->insertOrIgnore($tag + [
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('status_incidents');

        Schema::table('subscriptions', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('promo_code_id');
            $table->dropColumn('discount_idr');
        });

        Schema::dropIfExists('promo_codes');
        Schema::dropIfExists('in_app_announcements');
        Schema::dropIfExists('admin_wa_broadcasts');
        Schema::dropIfExists('whatsapp_message_logs');
        Schema::dropIfExists('customer_notes');
        Schema::dropIfExists('customer_tag_assignments');
        Schema::dropIfExists('customer_tags');

        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('blocked_by_admin_id');
            $table->dropColumn([
                'last_login_at',
                'last_active_at',
                'blocked_at',
                'blocked_reason',
                'is_partner',
                'partner_note',
            ]);
        });

        Schema::table('admins', function (Blueprint $table): void {
            $table->dropColumn(['appearance_mode', 'theme_color', 'is_active', 'blocked_at']);
        });
    }
};
