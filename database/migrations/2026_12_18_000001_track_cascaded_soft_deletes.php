<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['applications', 'interviews'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->boolean('deleted_by_parent')->default(false);
            });
        }
    }

    public function down(): void
    {
        foreach (['applications', 'interviews'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropColumn('deleted_by_parent');
            });
        }
    }
};
