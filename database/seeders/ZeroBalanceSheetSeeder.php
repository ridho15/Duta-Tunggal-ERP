<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class ZeroBalanceSheetSeeder extends Seeder
{
    /**
     * Run the database seeds to create a zero balance sheet.
     * This seeder only seeds master data without any financial transactions.
     */
    public function run(): void
    {
        $this->command->info('Seeding master data for zero balance sheet...');

        $this->call([
            // Core System Setup
            PermissionSeeder::class,
            RoleSeeder::class,
            UserSeeder::class,

            // Master Data
            CurrencySeeder::class,
            UnitOfMeasureSeeder::class,
            CabangSeeder::class,
            ChartOfAccountSeeder::class,
            MasterDataSeeder::class,

            // Business Entities (without transactions)
            ProductCategorySeeder::class,
            CustomerSeeder::class,
            SupplierSeeder::class,
            DriverSeeder::class,
            VehicleSeeder::class,
            ProductSeeder::class,
            BillOfMaterialSeeder::class,

            // Inventory & Warehouse (without movements)
            WarehouseSeeder::class,
            RakSeeder::class,
            InventoryStockSeeder::class,
        ]);

        $this->command->info('Zero balance sheet seeding completed. No financial transactions created.');
    }
}