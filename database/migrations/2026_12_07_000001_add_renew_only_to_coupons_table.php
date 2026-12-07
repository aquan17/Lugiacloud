<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('coupons') && !Schema::hasColumn('coupons', 'renew_only')) {
            Schema::table('coupons', function (Blueprint $table) {
                $table->boolean('renew_only')->default(false)->after('apply_on_renew');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('coupons') && Schema::hasColumn('coupons', 'renew_only')) {
            Schema::table('coupons', function (Blueprint $table) {
                $table->dropColumn('renew_only');
            });
        }
    }
};
