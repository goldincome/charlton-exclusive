<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('dining_tables', 'slug')) {
            Schema::table('dining_tables', function (Blueprint $table) {
                $table->string('slug')->nullable()->after('number')->unique();
            });
        }

        $usedSlugs = [];

        DB::table('dining_tables')->orderBy('id')->get(['id', 'number', 'slug'])->each(function (object $table) use (&$usedSlugs): void {
            $baseSlug = Str::slug((string) ($table->slug ?: $table->number)) ?: 'table-'.$table->id;
            $slug = $baseSlug;
            $suffix = 2;

            while (in_array($slug, $usedSlugs, true)) {
                $slug = $baseSlug.'-'.$suffix;
                $suffix++;
            }

            $usedSlugs[] = $slug;

            if ($slug !== $table->slug) {
                DB::table('dining_tables')->where('id', $table->id)->update(['slug' => $slug]);
            }
        });

        Schema::table('dining_tables', function (Blueprint $table) {
            $table->string('slug')->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('dining_tables', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->dropColumn('slug');
        });
    }
};
