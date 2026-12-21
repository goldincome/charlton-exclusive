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
        if (! Schema::hasColumn('menu_items', 'slug')) {
            Schema::table('menu_items', function (Blueprint $table) {
                $table->string('slug')->nullable()->after('name')->unique();
            });
        }

        $usedSlugs = [];

        DB::table('menu_items')->orderBy('id')->get(['id', 'name', 'slug'])->each(function (object $item) use (&$usedSlugs): void {
            $baseSlug = Str::slug((string) ($item->slug ?: $item->name)) ?: 'menu-item-'.$item->id;
            $slug = $baseSlug;
            $suffix = 2;

            while (in_array($slug, $usedSlugs, true)) {
                $slug = $baseSlug.'-'.$suffix;
                $suffix++;
            }

            $usedSlugs[] = $slug;

            if ($slug !== $item->slug) {
                DB::table('menu_items')->where('id', $item->id)->update(['slug' => $slug]);
            }
        });

        Schema::table('menu_items', function (Blueprint $table) {
            $table->string('slug')->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('menu_items', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->dropColumn('slug');
        });
    }
};
