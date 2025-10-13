<?php

namespace Database\Seeders;

use App\Models\CashBankTransfer;
use App\Models\ChartOfAccount;
use App\Services\CashBankService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CashBankDemoSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            // 1) Ensure two bank accounts exist and active
            $bankA = ChartOfAccount::firstOrCreate(
                ['code' => '1112.01'],
                ['name' => 'Bank A', 'type' => 'Asset', 'is_active' => true]
            );
            $bankB = ChartOfAccount::firstOrCreate(
                ['code' => '1112.02'],
                ['name' => 'Bank B', 'type' => 'Asset', 'is_active' => true]
            );

            // 2) Create a transfer today from A to B with biaya lainnya
            $transfer = CashBankTransfer::create([
                'number' => app(CashBankService::class)->generateTransferNumber(),
                'date' => now()->toDateString(),
                'from_coa_id' => $bankA->id,
                'to_coa_id' => $bankB->id,
                'amount' => 1500000,
                'other_costs' => 5000,
                'description' => 'Seed transfer A ke B',
                'reference' => 'SEED-TRF',
                'status' => 'draft',
            ]);

            // 3) Post to journal entries
            app(CashBankService::class)->postTransfer($transfer);

            // 4) Create a second transfer in the same period to have more data
            $transfer2 = CashBankTransfer::create([
                'number' => app(CashBankService::class)->generateTransferNumber(),
                'date' => now()->toDateString(),
                'from_coa_id' => $bankB->id,
                'to_coa_id' => $bankA->id,
                'amount' => 700000,
                'other_costs' => 0,
                'description' => 'Seed transfer B ke A',
                'reference' => 'SEED-TRF-2',
                'status' => 'draft',
            ]);
            app(CashBankService::class)->postTransfer($transfer2);

            // Done: now journal_entries contain DR/CR for both bank accounts in today date
        });
    }
}
