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
        Schema::table('customers', function (Blueprint $table) {
            $table->string('sms_language', 2)->default('el')->after('sms_enabled');
            $table->boolean('use_custom_message')->default(false)->after('sms_language');
            $table->text('custom_message')->nullable()->after('use_custom_message');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn(['sms_language', 'use_custom_message', 'custom_message']);
        });
    }
};
