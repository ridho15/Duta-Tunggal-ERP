<?php

namespace Tests\Unit;

use App\Models\ChartOfAccount;
use App\Models\JournalEntry;
use App\Models\Product;
use App\Models\InventoryStock;
use App\Services\BalanceSheetService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryFinanceImpactTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function inventory_stock_does_not_directly_affect_balance_sheet_without_journal_entries()
    {
        // Seed master data
        $this->seed([
            \Database\Seeders\ChartOfAccountSeeder::class,
            \Database\Seeders\ProductSeeder::class,
            \Database\Seeders\InventoryStockSeeder::class,
        ]);

        // Get balance sheet before any transactions
        $balanceSheetService = app(BalanceSheetService::class);
        $balanceSheet = $balanceSheetService->generate();

        // Assert balance sheet is zero (no transactions)
        $this->assertEquals(0, $balanceSheet['total_assets']);
        $this->assertEquals(0, $balanceSheet['total_liabilities']);
        $this->assertEquals(0, $balanceSheet['total_equity']);
        $this->assertTrue($balanceSheet['is_balanced']);

        // Verify inventory stocks exist but don't affect balance sheet
        $inventoryCount = InventoryStock::count();
        $this->assertGreaterThan(0, $inventoryCount, 'Inventory stocks should exist');

        $productCount = Product::count();
        $this->assertGreaterThan(0, $productCount, 'Products should exist');
    }

    /** @test */
    public function inventory_opening_balance_affects_balance_sheet_when_journal_entries_created()
    {
        // Seed master data
        $this->seed([
            \Database\Seeders\ChartOfAccountSeeder::class,
            \Database\Seeders\ProductSeeder::class,
            \Database\Seeders\InventoryStockSeeder::class,
        ]);

        // Find inventory COA (Persediaan)
        $inventoryCoa = ChartOfAccount::where('code', '1140')->first();
        $this->assertNotNull($inventoryCoa, 'Inventory COA should exist');

        // Find cash COA
        $cashCoa = ChartOfAccount::where('code', '1111')->first();
        $this->assertNotNull($cashCoa, 'Cash COA should exist');

        // Calculate total inventory value (assume cost_price from products)
        $totalInventoryValue = Product::sum('cost_price') * 10; // Assume 10 units each

        // Create journal entries for opening inventory balance
        $inventoryEntry = JournalEntry::create([
            'coa_id' => $inventoryCoa->id,
            'date' => now()->format('Y-m-d'),
            'reference' => 'INV-OPEN-001',
            'description' => 'Opening Inventory Balance',
            'debit' => $totalInventoryValue,
            'credit' => 0,
            'journal_type' => 'opening_balance',
            'source_type' => 'manual',
            'source_id' => 1,
        ]);

        $cashEntry = JournalEntry::create([
            'coa_id' => $cashCoa->id,
            'date' => now()->format('Y-m-d'),
            'reference' => 'INV-OPEN-001',
            'description' => 'Opening Inventory Balance - Cash Reduction',
            'debit' => 0,
            'credit' => $totalInventoryValue,
            'journal_type' => 'opening_balance',
            'source_type' => 'manual',
            'source_id' => 1,
        ]);

        // Debug: Check if entries were created
        $this->assertNotNull($inventoryEntry, 'Inventory journal entry should be created');
        $this->assertNotNull($cashEntry, 'Cash journal entry should be created');
        $this->assertEquals(2, JournalEntry::count(), 'Should have 2 journal entries');

        // Get balance sheet after journal entries
        $balanceSheetService = app(BalanceSheetService::class);
        $balanceSheet = $balanceSheetService->generate();

        // Assert inventory affects balance sheet
        $this->assertGreaterThan(0, $balanceSheet['total_assets'], 'Assets should increase with inventory');
        $this->assertEquals(0, $balanceSheet['total_liabilities'], 'No liabilities created');
        $this->assertLessThan(0, $balanceSheet['total_equity'], 'Equity should decrease due to cash reduction');
        $this->assertTrue($balanceSheet['is_balanced'], 'Balance sheet should still be balanced');

        // Verify inventory appears in current assets
        $currentAssets = collect($balanceSheet['current_assets']['accounts']);
        $inventoryAccount = $currentAssets->firstWhere('kode', $inventoryCoa->code);
        $this->assertNotNull($inventoryAccount, 'Inventory should appear in current assets');
        $this->assertEquals($totalInventoryValue, $inventoryAccount->balance, 'Inventory balance should match journal entry');
    }

    /** @test */
    public function purchase_transaction_affects_inventory_and_balance_sheet()
    {
        // Seed master data
        $this->seed([
            \Database\Seeders\ChartOfAccountSeeder::class,
            \Database\Seeders\ProductSeeder::class,
            \Database\Seeders\InventoryStockSeeder::class,
        ]);

        // Find relevant COAs
        $inventoryCoa = ChartOfAccount::where('code', '1140')->first();
        $cashCoa = ChartOfAccount::where('code', '1111')->first();
        $accountsPayableCoa = ChartOfAccount::where('code', '2110')->first();

        $this->assertNotNull($inventoryCoa);
        $this->assertNotNull($cashCoa);
        $this->assertNotNull($accountsPayableCoa);

        $purchaseAmount = 5000000;

        // Create purchase journal entries (inventory increase, accounts payable increase)
        JournalEntry::create([
            'coa_id' => $inventoryCoa->id,
            'date' => now()->format('Y-m-d'),
            'reference' => 'PO-001',
            'description' => 'Purchase Order - Inventory Increase',
            'debit' => $purchaseAmount,
            'credit' => 0,
            'journal_type' => 'purchase',
            'source_type' => 'purchase_order',
            'source_id' => 1,
        ]);

        JournalEntry::create([
            'coa_id' => $accountsPayableCoa->id,
            'date' => now()->format('Y-m-d'),
            'reference' => 'PO-001',
            'description' => 'Purchase Order - Accounts Payable Increase',
            'debit' => 0,
            'credit' => $purchaseAmount,
            'journal_type' => 'purchase',
            'source_type' => 'purchase_order',
            'source_id' => 1,
        ]);

        // Get balance sheet
        $balanceSheetService = app(BalanceSheetService::class);
        $balanceSheet = $balanceSheetService->generate();

        // Assert purchase affects balance sheet
        $this->assertEquals($purchaseAmount, $balanceSheet['total_assets'], 'Assets should equal purchase amount');
        $this->assertEquals($purchaseAmount, $balanceSheet['total_liabilities'], 'Liabilities should equal purchase amount');
        $this->assertEquals(0, $balanceSheet['total_equity'], 'Equity unchanged');
        $this->assertTrue($balanceSheet['is_balanced']);

        // Verify inventory and accounts payable in balance sheet
        $currentAssets = collect($balanceSheet['current_assets']['accounts']);
        $inventoryAccount = $currentAssets->firstWhere('kode', $inventoryCoa->code);
        $this->assertEquals($purchaseAmount, $inventoryAccount->balance);

        $currentLiabilities = collect($balanceSheet['current_liabilities']['accounts']);
        $payableAccount = $currentLiabilities->firstWhere('kode', $accountsPayableCoa->code);
        $this->assertEquals($purchaseAmount, $payableAccount->balance);
    }

    /** @test */
    public function sales_transaction_reduces_inventory_and_affects_balance_sheet()
    {
        // First create opening inventory
        $this->inventory_opening_balance_affects_balance_sheet_when_journal_entries_created();

        // Find COAs
        $inventoryCoa = ChartOfAccount::where('code', '1140')->first();
        $cashCoa = ChartOfAccount::where('code', '1111')->first();
        $salesRevenueCoa = ChartOfAccount::where('code', '4110')->first();

        $this->assertNotNull($salesRevenueCoa);

        $salesAmount = 1000000;
        $cogsAmount = 800000; // Cost of goods sold

        // Create sales journal entries
        // 1. Cash increase
        JournalEntry::create([
            'coa_id' => $cashCoa->id,
            'date' => now()->format('Y-m-d'),
            'reference' => 'INV-001',
            'description' => 'Sales Revenue',
            'debit' => $salesAmount,
            'credit' => 0,
            'journal_type' => 'sales',
            'source_type' => 'invoice',
            'source_id' => 1,
        ]);

        // 2. Sales revenue increase
        JournalEntry::create([
            'coa_id' => $salesRevenueCoa->id,
            'date' => now()->format('Y-m-d'),
            'reference' => 'INV-001',
            'description' => 'Sales Revenue',
            'debit' => 0,
            'credit' => $salesAmount,
            'journal_type' => 'sales',
            'source_type' => 'invoice',
            'source_id' => 1,
        ]);

        // 3. Inventory reduction (COGS)
        JournalEntry::create([
            'coa_id' => $inventoryCoa->id,
            'date' => now()->format('Y-m-d'),
            'reference' => 'INV-001',
            'description' => 'Cost of Goods Sold',
            'debit' => 0,
            'credit' => $cogsAmount,
            'journal_type' => 'sales',
            'source_type' => 'invoice',
            'source_id' => 1,
        ]);

        // Get balance sheet after sales
        $balanceSheetService = app(BalanceSheetService::class);
        $balanceSheet = $balanceSheetService->generate();

        // Assert sales affects balance sheet
        $this->assertGreaterThan(0, $balanceSheet['total_assets'], 'Assets should still be positive');
        $this->assertEquals(0, $balanceSheet['total_liabilities'], 'No liabilities');
        $this->assertGreaterThan(0, $balanceSheet['total_equity'], 'Equity should increase from profit');
        $this->assertTrue($balanceSheet['is_balanced']);

        // Verify inventory reduced
        $currentAssets = collect($balanceSheet['current_assets']['accounts']);
        $inventoryAccount = $currentAssets->firstWhere('kode', $inventoryCoa->code);
        $this->assertLessThan(0, $inventoryAccount->balance, 'Inventory should be reduced (credit balance)');
    }
}