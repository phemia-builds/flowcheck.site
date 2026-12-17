<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Public-site visits. No raw IP addresses are stored: visitor_hash is a
        // daily-salted hash, so a person is only recognisable within one day.
        if (!Schema::hasTable('site_visits')) Schema::create('site_visits', function (Blueprint $table) {
            $table->id();
            $table->char('visitor_hash', 64);
            $table->string('path', 255);
            $table->string('referrer_host', 120)->nullable();
            $table->string('utm_source', 60)->nullable();
            $table->string('device', 10);
            $table->string('browser', 30)->nullable();
            $table->string('country', 2)->nullable();
            $table->uuid('user_id')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index('created_at');
            $table->index(['visitor_hash', 'created_at']);
        });

        if (!Schema::hasColumn('users', 'last_login_at')) {
            Schema::table('users', function (Blueprint $table) {
                $table->timestamp('last_login_at')->nullable()->after('remember_token');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('site_visits');
        if (Schema::hasColumn('users', 'last_login_at')) {
            Schema::table('users', fn (Blueprint $table) => $table->dropColumn('last_login_at'));
        }
    }
};
