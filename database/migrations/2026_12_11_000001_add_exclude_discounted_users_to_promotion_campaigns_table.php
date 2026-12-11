<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('promotion_campaigns') && !Schema::hasColumn('promotion_campaigns', 'exclude_discounted_users')) {
            Schema::table('promotion_campaigns', function (Blueprint $table) {
                $table->boolean('exclude_discounted_users')->default(false)->after('stack_with_user_discount');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('promotion_campaigns') && Schema::hasColumn('promotion_campaigns', 'exclude_discounted_users')) {
            Schema::table('promotion_campaigns', function (Blueprint $table) {
                $table->dropColumn('exclude_discounted_users');
            });
        }
    }
};
