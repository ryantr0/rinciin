<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('daily_sales', 'order_group_key')) {
            Schema::table('daily_sales', function (Blueprint $table): void {
                $table->string('order_group_key', 64)->nullable()->after('order_number')->index();
            });
        }

        if (! Schema::hasColumn('daily_refunds', 'order_group_key')) {
            Schema::table('daily_refunds', function (Blueprint $table): void {
                $table->string('order_group_key', 64)->nullable()->after('order_number')->index();
            });
        }

        $this->backfillTable('daily_sales');
        $this->backfillTable('daily_refunds');
    }

    public function down(): void
    {
        if (Schema::hasColumn('daily_sales', 'order_group_key')) {
            Schema::table('daily_sales', function (Blueprint $table): void {
                $table->dropIndex(['order_group_key']);
                $table->dropColumn('order_group_key');
            });
        }

        if (Schema::hasColumn('daily_refunds', 'order_group_key')) {
            Schema::table('daily_refunds', function (Blueprint $table): void {
                $table->dropIndex(['order_group_key']);
                $table->dropColumn('order_group_key');
            });
        }
    }

    private function backfillTable(string $table): void
    {
        $rows = DB::table($table)
            ->whereNull('deleted_at')
            ->whereNull('order_group_key')
            ->orderBy('id')
            ->get();

        if ($rows->isEmpty()) {
            return;
        }

        $assignedIds = [];

        // 1. Kelompokkan batch transaksi yang disimpan bersamaan dalam 1 detik yang sama
        $byCreatedBatch = $rows->groupBy(function ($row): string {
            return implode('|', [
                (string) ($row->business_profile_id ?? 0),
                substr((string) ($row->sale_date ?? ''), 0, 10),
                (string) ($row->created_at ?? ''),
            ]);
        });

        foreach ($byCreatedBatch as $batch) {
            if ($batch->count() < 2) {
                continue;
            }

            $distinctNonEmptyOrders = $batch
                ->map(fn ($r): string => mb_strtolower(trim((string) ($r->order_number ?? ''))))
                ->filter(fn (string $v): bool => $v !== '')
                ->unique()
                ->values();

            // Jika batch berisi 2+ order_number berbeda yang sama-sama terisi, jangan satukan lintas order
            if ($distinctNonEmptyOrders->count() > 1) {
                continue;
            }

            $groupKey = (string) Str::ulid();
            $editedRows = $batch->filter(fn ($r): bool => (string) $r->updated_at > (string) $r->created_at);
            $latestEdited = $editedRows->sortByDesc('updated_at')->first();

            foreach ($batch as $row) {
                $update = ['order_group_key' => $groupKey];

                // Pulihkan sibling yang tertinggal saat 1 item pernah diedit (order_number/platform/sale_time)
                if ($latestEdited !== null && (string) $row->updated_at === (string) $row->created_at) {
                    $rowOrder = trim((string) ($row->order_number ?? ''));
                    $canonOrder = trim((string) ($latestEdited->order_number ?? ''));

                    if ($rowOrder === '' && $canonOrder !== '') {
                        $update['order_number'] = $canonOrder;
                    }

                    if (! empty($latestEdited->platform_code) && $row->platform_code !== $latestEdited->platform_code) {
                        $update['platform_code'] = $latestEdited->platform_code;
                    }

                    if (empty($row->sale_time) && ! empty($latestEdited->sale_time)) {
                        $update['sale_time'] = $latestEdited->sale_time;
                    }

                    if ($table === 'daily_refunds'
                        && property_exists($latestEdited, 'customer_name')
                        && ! empty($latestEdited->customer_name)
                        && $row->customer_name !== $latestEdited->customer_name
                    ) {
                        $update['customer_name'] = $latestEdited->customer_name;
                    }
                }

                DB::table($table)->where('id', $row->id)->update($update);
                $assignedIds[$row->id] = true;
            }
        }

        // 2. Sisa baris dengan order_number yang sama pada toko, platform & tanggal yang sama -> satu order_group_key
        $remaining = $rows->filter(fn ($r): bool => ! isset($assignedIds[$r->id]));
        $byOrder = $remaining->groupBy(function ($row): string {
            $order = mb_strtolower(trim((string) ($row->order_number ?? '')));
            if ($order === '') {
                return 'single-'.$row->id;
            }

            return implode('|', [
                'order',
                (string) ($row->business_profile_id ?? 0),
                (string) ($row->platform_code ?? 'offline'),
                substr((string) ($row->sale_date ?? ''), 0, 10),
                $order,
            ]);
        });

        foreach ($byOrder as $group) {
            $groupKey = (string) Str::ulid();
            $ids = $group->pluck('id')->all();
            DB::table($table)->whereIn('id', $ids)->update(['order_group_key' => $groupKey]);
        }
    }
};
