<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\Cabang;
use App\Models\ProductCategory;
use App\Models\UnitOfMeasure;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create 50 products using updateOrCreate to handle duplicates
        for ($i = 1; $i <= 50; $i++) {
            $this->createOrUpdateProduct($i);
        }

        $this->command->info('50 products created/updated successfully!');
    }

    private function createOrUpdateProduct($index)
    {
        $cabang = Cabang::inRandomOrder()->first() ?? Cabang::factory()->create();
        $category = ProductCategory::where('cabang_id', $cabang->id)->inRandomOrder()->first()
            ?? ProductCategory::factory()->create(['cabang_id' => $cabang->id]);

        $sku = 'SKU-' . str_pad($index, 3, '0', STR_PAD_LEFT);

        Product::updateOrCreate(
            ['sku' => $sku], // Find by SKU
            [
                'name' => 'Produk ' . fake()->word . ' ' . $index,
                'cabang_id' => $cabang->id,
                'product_category_id' => $category->id,
                'uom_id' => UnitOfMeasure::inRandomOrder()->first()->id ?? UnitOfMeasure::factory()->create()->id,
                'cost_price' => fake()->randomFloat(2, 5000, 100000),
                'sell_price' => fake()->randomFloat(2, 10000, 200000),
                'biaya' => fake()->randomFloat(2, 1000, 5000),
                'harga_batas' => fake()->randomFloat(2, 0, 20),
                'item_value' => fake()->randomFloat(2, 5000, 50000),
                'tipe_pajak' => fake()->randomElement(['Non Pajak', 'Inklusif', 'Eksklusif']),
                'pajak' => fake()->randomFloat(2, 0, 10),
                'jumlah_kelipatan_gudang_besar' => fake()->numberBetween(1, 50),
                'jumlah_jual_kategori_banyak' => fake()->numberBetween(1, 100),
                'kode_merk' => 'MRK-' . str_pad($index, 3, '0', STR_PAD_LEFT),
            ]
        );
    }
}
