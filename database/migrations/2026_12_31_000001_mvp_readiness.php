<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/** Password resets, Smart Invoice Mark IDs and the "requester" role for ordinary staff. */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('password_reset_tokens')) {
            Schema::create('password_reset_tokens', function (Blueprint $table) {
                $table->string('email')->primary();
                $table->string('token');
                $table->timestamp('created_at')->nullable();
            });
        }

        if (!Schema::hasColumn('invoices', 'smart_invoice_mark_id')) {
            Schema::table('invoices', fn (Blueprint $table) => $table->string('smart_invoice_mark_id', 100)->nullable());
        }

        // Only on databases that already have roles; fresh installs get it from the seeder.
        if (DB::table('permissions')->exists()) {
            app(PermissionRegistrar::class)->forgetCachedPermissions();
            $role = Role::firstOrCreate(['name' => 'requester', 'guard_name' => 'web']);
            $role->syncPermissions(DB::table('permissions')->whereIn('name', [
                'create_purchase_requests', 'view_purchase_requests',
                'update_purchase_requests', 'submit_purchase_requests',
            ])->pluck('name')->all());
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('password_reset_tokens');
        if (Schema::hasColumn('invoices', 'smart_invoice_mark_id')) {
            Schema::table('invoices', fn (Blueprint $table) => $table->dropColumn('smart_invoice_mark_id'));
        }
    }
};
