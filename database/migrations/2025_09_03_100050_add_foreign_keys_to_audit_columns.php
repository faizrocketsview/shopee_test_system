<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Helper to check if a foreign key exists
        $hasForeignKey = function (string $tableName, string $constraintName): bool {
            $databaseName = DB::getDatabaseName();
            $result = DB::select(
                'SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = ? AND TABLE_NAME = ? AND CONSTRAINT_NAME = ? AND CONSTRAINT_TYPE = "FOREIGN KEY"',
                [$databaseName, $tableName, $constraintName]
            );
            return !empty($result);
        };

        // Helper to add FK if columns exist and FK not present
        $addAuditFks = function (string $tableName) use ($hasForeignKey) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName, $hasForeignKey) {
                foreach (['created_by', 'updated_by', 'deleted_by'] as $col) {
                    if (Schema::hasColumn($tableName, $col)) {
                        $indexName = $tableName.'_'.$col.'_foreign';
                        if (!$hasForeignKey($tableName, $indexName)) {
                            $table->foreign($col, $indexName)->references('id')->on('users')->nullOnDelete();
                        }
                    }
                }
            });
        };

        $addAuditFks('product_categories');
        $addAuditFks('products');
        $addAuditFks('orders');
        $addAuditFks('order_items');

        // Self-referencing audit FKs on users table
        Schema::table('users', function (Blueprint $table) use ($hasForeignKey) {
            foreach (['created_by', 'updated_by', 'deleted_by'] as $col) {
                if (Schema::hasColumn('users', $col)) {
                    $indexName = 'users_'.$col.'_foreign';
                    if (!$hasForeignKey('users', $indexName)) {
                        $table->foreign($col, $indexName)->references('id')->on('users')->nullOnDelete();
                    }
                }
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $dropAuditFks = function (string $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                foreach (['created_by', 'updated_by', 'deleted_by'] as $col) {
                    $indexName = $tableName.'_'.$col.'_foreign';
                    if (method_exists($table, 'dropForeign')) {
                        try {
                            $table->dropForeign($indexName);
                        } catch (Throwable $e) {
                            // Ignore if FK missing
                        }
                    }
                }
            });
        };

        $dropAuditFks('product_categories');
        $dropAuditFks('products');
        $dropAuditFks('orders');
        $dropAuditFks('order_items');

        Schema::table('users', function (Blueprint $table) {
            foreach (['created_by', 'updated_by', 'deleted_by'] as $col) {
                $indexName = 'users_'.$col.'_foreign';
                try {
                    $table->dropForeign($indexName);
                } catch (Throwable $e) {
                    // Ignore if FK missing
                }
            }
        });
    }
};


