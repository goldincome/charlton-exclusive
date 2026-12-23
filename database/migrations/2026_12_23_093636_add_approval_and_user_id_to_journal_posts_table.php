<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('journal_posts', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('is_approved')->default(false);
            $table->boolean('is_active')->default(true);
            $table->string('seo_keywords')->nullable();
            $table->string('geo_region')->nullable();
            $table->string('geo_placename')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('journal_posts', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropColumn(['user_id', 'is_approved', 'is_active', 'seo_keywords', 'geo_region', 'geo_placename']);
        });
    }
};
