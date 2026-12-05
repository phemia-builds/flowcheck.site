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

        Schema::table('vendors', function (Blueprint $table) {
            $table->string('pacra_number')->nullable()->after('tax_pin');
            // citizen_owned (>50% Zambian), citizen_empowered (25-50%), local (registered in ZM), foreign
            $table->string('ownership_category', 30)->default('local')->after('pacra_number');
            $table->decimal('citizen_ownership_pct', 5, 2)->default(0)->after('ownership_category');
            $table->string('supplier_category', 20)->default('core')->after('citizen_ownership_pct'); // core | non_core
            $table->string('province')->nullable()->after('address');
            $table->string('ncc_grade')->nullable()->after('zppa_reg_class');
        });

        Schema::table('purchase_requests', function (Blueprint $table) {
            $table->string('site')->nullable()->after('department_id');
        });

        Schema::table('boq_items', function (Blueprint $table) {
            $table->string('category')->default('General')->after('boq_id');
        });

        Schema::table('tender_submissions', function (Blueprint $table) {
            $table->decimal('bid_amount', 15, 2)->nullable()->after('submitted_at');
            $table->string('status', 20)->default('submitted')->after('is_awarded');
        });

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
