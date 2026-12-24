<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->index(['role', 'is_seen', 'id'], 'notifications_role_seen_id_index');
            $table->index(['user_id', 'role', 'is_seen', 'created_at'], 'notifications_user_role_seen_created_index');
        });

        Schema::table('order_lists', function (Blueprint $table) {
            $table->index(['user_id', 'created_at'], 'order_lists_user_created_index');
            $table->index(['status', 'created_at'], 'order_lists_status_created_index');
            $table->index(['sim_package_id', 'status'], 'order_lists_package_status_index');
            $table->index(['package_type', 'status', 'created_at'], 'order_lists_package_status_created_index');
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->index(['user_id', 'id'], 'transactions_user_id_index');
            $table->index(['user_id', 'created_at'], 'transactions_user_created_index');
        });

        Schema::table('sim_packages', function (Blueprint $table) {
            $table->index(['status', 'package_type', 'operator', 'type', 'price'], 'sim_packages_catalog_index');
        });

        Schema::table('gaming_packages', function (Blueprint $table) {
            $table->index(['status', 'price'], 'gaming_packages_status_price_index');
        });
    }

    public function down(): void
    {
        Schema::table('gaming_packages', function (Blueprint $table) {
            $table->dropIndex('gaming_packages_status_price_index');
        });

        Schema::table('sim_packages', function (Blueprint $table) {
            $table->dropIndex('sim_packages_catalog_index');
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->dropIndex('transactions_user_id_index');
            $table->dropIndex('transactions_user_created_index');
        });

        Schema::table('order_lists', function (Blueprint $table) {
            $table->dropIndex('order_lists_user_created_index');
            $table->dropIndex('order_lists_status_created_index');
            $table->dropIndex('order_lists_package_status_index');
            $table->dropIndex('order_lists_package_status_created_index');
        });

        Schema::table('notifications', function (Blueprint $table) {
            $table->dropIndex('notifications_role_seen_id_index');
            $table->dropIndex('notifications_user_role_seen_created_index');
        });
    }
};
