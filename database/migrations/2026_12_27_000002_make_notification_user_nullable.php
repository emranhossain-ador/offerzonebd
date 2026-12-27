<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            $constraint = DB::selectOne(
                "SELECT CONSTRAINT_NAME AS constraint_name
                 FROM information_schema.KEY_COLUMN_USAGE
                 WHERE TABLE_SCHEMA = DATABASE()
                   AND TABLE_NAME = 'notifications'
                   AND COLUMN_NAME = 'user_id'
                   AND REFERENCED_TABLE_NAME = 'users'
                 LIMIT 1"
            );

            if ($constraint?->constraint_name) {
                Schema::table('notifications', function (Blueprint $table) use ($constraint) {
                    $table->dropForeign($constraint->constraint_name);
                });
            }

            Schema::table('notifications', function (Blueprint $table) {
                $table->unsignedBigInteger('user_id')->nullable()->change();
            });

            Schema::table('notifications', function (Blueprint $table) {
                $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
            });
        } else {
            Schema::table('notifications', function (Blueprint $table) {
                $table->foreignId('user_id')->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        if (DB::table('notifications')->whereNull('user_id')->exists()) {
            throw new RuntimeException('Cannot roll back: notifications contains guest/admin records with a null user_id.');
        }

        if (DB::getDriverName() === 'mysql') {
            Schema::table('notifications', function (Blueprint $table) {
                $table->dropForeign(['user_id']);
            });

            Schema::table('notifications', function (Blueprint $table) {
                $table->unsignedBigInteger('user_id')->nullable(false)->change();
            });

            Schema::table('notifications', function (Blueprint $table) {
                $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            });
        } else {
            Schema::table('notifications', function (Blueprint $table) {
                $table->foreignId('user_id')->nullable(false)->change();
            });
        }
    }
};
