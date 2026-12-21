<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('halls', function (Blueprint $table) {
            if (! Schema::hasColumn('halls', 'allows_table_bookings')) {
                $table->boolean('allows_table_bookings')->default(false)->after('active');
            }
        });
    }

    public function down(): void
    {
        Schema::table('halls', function (Blueprint $table) {
            if (Schema::hasColumn('halls', 'allows_table_bookings')) {
                $table->dropColumn('allows_table_bookings');
            }
        });
    }
};
