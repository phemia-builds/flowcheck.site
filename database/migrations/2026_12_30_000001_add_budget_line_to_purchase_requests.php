<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('purchase_requests', 'budget_line_id')) {
            Schema::table('purchase_requests', fn (Blueprint $table) => $table->uuid('budget_line_id')->nullable());
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('purchase_requests', 'budget_line_id')) {
            Schema::table('purchase_requests', fn (Blueprint $table) => $table->dropColumn('budget_line_id'));
        }
    }
};
