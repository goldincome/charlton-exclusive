<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Dining was created before the cart/access columns existed, so it inherited
     * the members-only/slot defaults. Dining tables and their menu are public
     * facing, so align the section with the bookable-item mapper defaults.
     */
    public function up(): void
    {
        if (! Schema::hasTable('sections') || ! Schema::hasColumn('sections', 'access_type')) {
            return;
        }

        DB::table('sections')
            ->where('slug', 'dining')
            ->update(['type' => 'cart', 'access_type' => 'open']);
    }

    public function down(): void
    {
        if (! Schema::hasTable('sections') || ! Schema::hasColumn('sections', 'access_type')) {
            return;
        }

        DB::table('sections')
            ->where('slug', 'dining')
            ->update(['type' => 'slot', 'access_type' => 'members_only']);
    }
};
