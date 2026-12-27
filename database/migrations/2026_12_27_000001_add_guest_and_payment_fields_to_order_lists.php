<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $userConstraint = null;

        if (DB::getDriverName() === 'mysql') {
            $userConstraint = DB::selectOne(
                "SELECT CONSTRAINT_NAME AS constraint_name
                 FROM information_schema.KEY_COLUMN_USAGE
                 WHERE TABLE_SCHEMA = DATABASE()
                   AND TABLE_NAME = 'order_lists'
                   AND COLUMN_NAME = 'user_id'
                   AND REFERENCED_TABLE_NAME = 'users'
                 LIMIT 1"
            );
        }

        Schema::table('order_lists', function (Blueprint $table) use ($userConstraint) {
            if ($userConstraint && $userConstraint->constraint_name) {
                $table->dropForeign($userConstraint->constraint_name);
            }

            $table->unsignedBigInteger('user_id')->nullable()->change();
        });

        Schema::table('order_lists', function (Blueprint $table) {
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();

            if (! Schema::hasColumn('order_lists', 'is_guest')) {
                $table->boolean('is_guest')->default(false);
            }
            if (! Schema::hasColumn('order_lists', 'customer_phone')) {
                $table->string('customer_phone', 20)->nullable();
            }
            if (! Schema::hasColumn('order_lists', 'transaction_id')) {
                $table->string('transaction_id')->nullable();
            }
            if (! Schema::hasColumn('order_lists', 'payment_status')) {
                $table->enum('payment_status', ['pending', 'verified', 'rejected'])->default('pending');
            }
            if (! Schema::hasColumn('order_lists', 'payment_method_id')) {
                $table->foreignId('payment_method_id')->nullable()->constrained('payment_methods')->nullOnDelete();
            }

            $table->index(['is_guest', 'created_at'], 'order_lists_guest_created_index');
            $table->index(['payment_status', 'created_at'], 'order_lists_payment_status_created_index');
            $table->index(['is_guest', 'status', 'created_at'], 'order_lists_guest_status_created_index');
        });
    }

    public function down(): void
    {
        Schema::table('order_lists', function (Blueprint $table) {
            $table->dropIndex('order_lists_guest_created_index');
            $table->dropIndex('order_lists_payment_status_created_index');
            $table->dropIndex('order_lists_guest_status_created_index');

            $table->dropForeign(['payment_method_id']);
            $table->dropColumn([
                'payment_method_id',
                'payment_status',
                'transaction_id',
                'customer_phone',
                'is_guest',
            ]);

            $table->dropForeign(['user_id']);
        });

        Schema::table('order_lists', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable(false)->change();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });
    }

    private function columnExists(string $table, string $column): bool
    {
        return Schema::hasColumn($table, $column);
    }
};
