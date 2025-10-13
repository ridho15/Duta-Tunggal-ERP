<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // DB::statement("ALTER TABLE chart_of_accounts MODIFY COLUMN type ENUM('Asset', 'Liability', 'Equity', 'Revenue', 'Expense', 'Contra Asset')");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement("ALTER TABLE chart_of_accounts MODIFY COLUMN type ENUM('Asset', 'Liability', 'Equity', 'Revenue', 'Expense')");
    }
};
