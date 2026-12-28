<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Index the columns the list filters and default sort orders read.
     */
    public function up(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->index(['user_id', 'follow_up_date']);
            $table->index(['user_id', 'created_at']);
        });

        Schema::table('companies', function (Blueprint $table) {
            $table->index(['user_id', 'created_at']);
        });

        Schema::table('interviews', function (Blueprint $table) {
            $table->index(['completed', 'scheduled_at']);
        });
    }

    public function down(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'follow_up_date']);
            $table->dropIndex(['user_id', 'created_at']);
        });

        Schema::table('companies', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'created_at']);
        });

        Schema::table('interviews', function (Blueprint $table) {
            $table->dropIndex(['completed', 'scheduled_at']);
        });
    }
};
