<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('waitlist_signups', 'preferred_demo_date')) {
            Schema::table('waitlist_signups', fn (Blueprint $t) => $t->date('preferred_demo_date')->nullable());
        }
        if (!Schema::hasColumn('waitlist_signups', 'preferred_demo_time')) {
            Schema::table('waitlist_signups', fn (Blueprint $t) => $t->string('preferred_demo_time', 5)->nullable());
        }
    }

    public function down(): void
    {
        Schema::table('waitlist_signups', fn (Blueprint $t) => $t->dropColumn(['preferred_demo_date', 'preferred_demo_time']));
    }
};
