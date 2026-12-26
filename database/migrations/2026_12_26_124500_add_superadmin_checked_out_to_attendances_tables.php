<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->boolean('superadmin_checked_out')->default(false)->after('status');
        });

        Schema::table('outside_attendances', function (Blueprint $table) {
            $table->boolean('superadmin_checked_out')->default(false)->after('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropColumn('superadmin_checked_out');
        });

        Schema::table('outside_attendances', function (Blueprint $table) {
            $table->dropColumn('superadmin_checked_out');
        });
    }
};
