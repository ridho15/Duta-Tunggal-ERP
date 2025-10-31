<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CashBankAccountsSeeder extends Seeder
{
    public function run()
    {
        // basic sample account; adjust coa_id to an existing ChartOfAccount id in your DB
        DB::table('cash_bank_accounts')->insert([
            'name' => 'Kas Kecil - Kantor Pusat',
            'bank_name' => 'N/A',
            'account_number' => null,
            'coa_id' => null,
            'notes' => 'Contoh rekening kas kecil untuk development',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
