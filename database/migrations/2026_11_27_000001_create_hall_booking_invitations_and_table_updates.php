<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dining_tables', function (Blueprint $table) {
            if (! Schema::hasColumn('dining_tables', 'hall_id')) {
                $table->foreignId('hall_id')->nullable()->after('id')->constrained()->nullOnDelete();
            }
        });

        Schema::create('table_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dining_table_id')->constrained('dining_tables')->cascadeOnDelete();
            $table->string('path');
            $table->string('alt_text')->nullable();
            $table->integer('order')->default(0);
            $table->timestamps();
        });

        Schema::create('booking_invitations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->string('invitee_name');
            $table->string('invitee_email')->nullable();
            $table->string('invitee_phone')->nullable();
            $table->string('channel')->default('email'); // email, whatsapp, sms
            $table->string('token')->unique();
            $table->string('code'); // access code
            $table->string('qr_code_path')->nullable();
            $table->string('status')->default('pending'); // pending, accepted, suspended, cancelled
            $table->timestamp('attendance_confirmed_at')->nullable();
            $table->timestamp('suspended_at')->nullable();
            $table->timestamps();
        });

        Schema::create('booking_invitation_food_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_invitation_id')->constrained('booking_invitations')->cascadeOnDelete();
            $table->foreignId('menu_item_id')->constrained('menu_items');
            $table->integer('quantity')->default(1);
            $table->unsignedBigInteger('unit_price');
            $table->foreignId('invoice_id')->nullable()->constrained('invoices')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_invitation_food_items');
        Schema::dropIfExists('booking_invitations');
        Schema::dropIfExists('table_images');
        Schema::table('dining_tables', function (Blueprint $table) {
            if (Schema::hasColumn('dining_tables', 'hall_id')) {
                $table->dropForeign(['hall_id']);
                $table->dropColumn('hall_id');
            }
        });
    }
};
