<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            // Empty = the default interval (FILTER_INTERVAL_MONTHS, 8).
            $table->unsignedTinyInteger('interval_months')->nullable()->after('last_filter_change_at');
            // One-off date for the next change that replaces the months; cleared on the next change.
            $table->date('next_change_override_at')->nullable()->after('interval_months');
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn(['interval_months', 'next_change_override_at']);
        });
    }
};
