<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('waitlist_signups') && !Schema::hasColumn('waitlist_signups', 'demo_date')) {
            Schema::table('waitlist_signups', fn (Blueprint $table) => $table->date('demo_date')->nullable());
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('waitlist_signups', 'demo_date')) {
            Schema::table('waitlist_signups', fn (Blueprint $table) => $table->dropColumn('demo_date'));
        }
    }
};
