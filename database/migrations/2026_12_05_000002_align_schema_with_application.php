<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Brings the schema in line with what the application code and views use,
 * and adds the fields needed for the Zambian market:
 *  - SI 68 of 2025 local-content tracking on vendors
 *  - logistics as an industry, site/project on requisitions
 *  - BOQ categories, tender bid amounts/status
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('organisations', function (Blueprint $table) {
            $table->string('industry', 40)->default('other')->change();
        });

        // Each column is added only if missing, so this also runs safely on
        // databases created from an older SQL export.
        $add = function (string $table, string $column, callable $define): void {
            if (!Schema::hasColumn($table, $column)) {
                Schema::table($table, fn (Blueprint $t) => $define($t));
            }
        };

        // citizen_owned (>50% Zambian), citizen_empowered (25-50%), local (registered in ZM), foreign
        $add('vendors', 'pacra_number', fn ($t) => $t->string('pacra_number')->nullable());
        $add('vendors', 'ownership_category', fn ($t) => $t->string('ownership_category', 30)->default('local'));
        $add('vendors', 'citizen_ownership_pct', fn ($t) => $t->decimal('citizen_ownership_pct', 5, 2)->default(0));
        $add('vendors', 'supplier_category', fn ($t) => $t->string('supplier_category', 20)->default('core')); // core | non_core
        $add('vendors', 'province', fn ($t) => $t->string('province')->nullable());
        $add('vendors', 'ncc_grade', fn ($t) => $t->string('ncc_grade')->nullable());
        $add('purchase_requests', 'site', fn ($t) => $t->string('site')->nullable());
        $add('boq_items', 'category', fn ($t) => $t->string('category')->default('General'));
        $add('tender_submissions', 'bid_amount', fn ($t) => $t->decimal('bid_amount', 15, 2)->nullable());
        $add('tender_submissions', 'status', fn ($t) => $t->string('status', 20)->default('submitted'));

        if (!Schema::hasTable('waitlist_signups')) {
            Schema::create('waitlist_signups', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('email');
                $table->string('phone')->nullable();
                $table->string('company');
                $table->string('role')->nullable();
                $table->string('sector', 40)->nullable();
                $table->string('company_size', 40)->nullable();
                $table->text('pain_point')->nullable();
                $table->string('source', 60)->nullable();
                $table->boolean('wants_demo')->default(false);
                $table->timestamps();
                $table->index('email');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('waitlist_signups');
        Schema::table('tender_submissions', fn (Blueprint $t) => $t->dropColumn(['bid_amount', 'status']));
        Schema::table('boq_items', fn (Blueprint $t) => $t->dropColumn('category'));
        Schema::table('purchase_requests', fn (Blueprint $t) => $t->dropColumn('site'));
        Schema::table('vendors', fn (Blueprint $t) => $t->dropColumn([
            'pacra_number', 'ownership_category', 'citizen_ownership_pct', 'supplier_category', 'province', 'ncc_grade',
        ]));
    }
};
