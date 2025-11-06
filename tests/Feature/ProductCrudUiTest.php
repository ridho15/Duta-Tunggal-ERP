<?php

use App\Filament\Resources\ProductResource\Pages\CreateProduct;
use App\Filament\Resources\ProductResource\Pages\EditProduct;
use App\Filament\Resources\ProductResource\Pages\ViewProduct;
use App\Models\Cabang;
use App\Models\ChartOfAccount;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Supplier;
use App\Models\UnitOfMeasure;
use App\Models\User;
use Database\Seeders\ChartOfAccountSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(ChartOfAccountSeeder::class);

    $this->user = User::factory()->create();
    $this->cabang = Cabang::factory()->create();
    $this->supplier = Supplier::factory()->create();
    $this->uom = UnitOfMeasure::factory()->create();
    $this->category = ProductCategory::factory()->create([
        'cabang_id' => $this->cabang->id,
    ]);

    app(PermissionRegistrar::class)->forgetCachedPermissions();

    $permissions = [
        'view any product',
        'view product',
        'create product',
        'update product',
        'view any cabang',
        'view cabang',
        'view any supplier',
        'view supplier',
        'view any product category',
        'view product category',
        'view any unit of measure',
        'view unit of measure',
        'view any chart of account',
        'view chart of account',
    ];

    foreach ($permissions as $permission) {
        Permission::firstOrCreate([
            'name' => $permission,
            'guard_name' => 'web',
        ]);
    }

    $this->user->givePermissionTo($permissions);

    Auth::login($this->user);
});

function productDefaultAccounts(): array
{
    return [
        'inventory_coa_id' => ChartOfAccount::where('code', '1140.10')->value('id'),
        'sales_coa_id' => ChartOfAccount::where('code', '4100.10')->value('id'),
        'sales_return_coa_id' => ChartOfAccount::where('code', '4120.10')->value('id'),
        'sales_discount_coa_id' => ChartOfAccount::where('code', '4110.10')->value('id'),
        'goods_delivery_coa_id' => ChartOfAccount::where('code', '1180.10')->value('id'),
        'cogs_coa_id' => ChartOfAccount::where('code', '5100.10')->value('id'),
        'purchase_return_coa_id' => ChartOfAccount::where('code', '5120.10')->value('id'),
        'unbilled_purchase_coa_id' => ChartOfAccount::where('code', '2190.10')->value('id'),
    ];
}

function productFormPayload(object $testCase, array $overrides = []): array
{
    return array_merge([
        'name' => 'Produk Form ' . uniqid(),
        'sku' => 'SKU-' . uniqid(),
        'cabang_id' => $testCase->cabang->id,
        'supplier_id' => $testCase->supplier->id,
        'product_category_id' => $testCase->category->id,
        'cost_price' => 15000,
        'sell_price' => 25000,
        'biaya' => 500,
        'harga_batas' => 0,
        'item_value' => 0,
        'tipe_pajak' => 'Non Pajak',
        'pajak' => 0,
        'jumlah_kelipatan_gudang_besar' => 0,
        'jumlah_jual_kategori_banyak' => 0,
        'kode_merk' => 'MRK-' . uniqid(),
        'uom_id' => $testCase->uom->id,
        'description' => 'Deskripsi produk pengujian',
        'unitConversions' => [],
        'is_manufacture' => false,
        'is_raw_material' => false,
        'is_active' => true,
    ], $overrides);
}

it('creates a product through the Filament create page', function () {
    $accounts = productDefaultAccounts();

    $formData = productFormPayload($this, [
        'name' => 'Produk Form Create',
        'sku' => 'SKU-CREATE-' . uniqid(),
    ]);

    Livewire::test(CreateProduct::class)
        ->fillForm(array_merge($formData, $accounts))
        ->call('create')
        ->assertHasNoFormErrors();

    $product = Product::where('sku', $formData['sku'])->first();

    expect($product)
        ->not->toBeNull()
        ->and($product->name)->toBe('Produk Form Create')
        ->and($product->inventory_coa_id)->toBe($accounts['inventory_coa_id'])
        ->and($product->sales_coa_id)->toBe($accounts['sales_coa_id'])
        ->and($product->cabang_id)->toBe($this->cabang->id)
        ->and($product->product_category_id)->toBe($this->category->id);
});

it('edits a product through the Filament edit page', function () {
    $initialAccounts = productDefaultAccounts();

    $existingProduct = Product::query()->create(array_merge(
        productFormPayload($this, [
            'name' => 'Produk Awal',
            'sku' => 'SKU-AWAL-' . uniqid(),
        ]),
        $initialAccounts,
    ));

    $customAccounts = [
        'inventory_coa_id' => ChartOfAccount::where('code', '1140.02')->value('id'),
        'sales_coa_id' => ChartOfAccount::where('code', '4100')->value('id'),
        'sales_return_coa_id' => ChartOfAccount::where('code', '4120')->value('id'),
        'sales_discount_coa_id' => ChartOfAccount::where('code', '4110')->value('id'),
        'goods_delivery_coa_id' => ChartOfAccount::where('code', '1180.01')->value('id'),
        'cogs_coa_id' => ChartOfAccount::where('code', '5100')->value('id'),
        'purchase_return_coa_id' => ChartOfAccount::where('code', '5120')->value('id'),
        'unbilled_purchase_coa_id' => ChartOfAccount::where('code', '2190')->value('id'),
    ];

    $updateData = productFormPayload($this, [
        'name' => 'Produk Setelah Edit',
        'sku' => 'SKU-EDIT-' . uniqid(),
        'sell_price' => 30500,
        'description' => 'Produk telah diperbarui',
        'tipe_pajak' => 'Eksklusif',
        'pajak' => 11,
    ]);

    Livewire::test(EditProduct::class, ['record' => $existingProduct->getKey()])
        ->fillForm(array_merge($updateData, $customAccounts))
        ->call('save')
        ->assertHasNoFormErrors();

    $existingProduct->refresh();

    expect($existingProduct->name)
        ->toBe('Produk Setelah Edit')
        ->and($existingProduct->sku)->toBe($updateData['sku'])
    ->and($existingProduct->sales_coa_id)->toBe($customAccounts['sales_coa_id'])
    ->and($existingProduct->inventory_coa_id)->toBe($customAccounts['inventory_coa_id'])
    ->and($existingProduct->pajak)->toBe('11.00');
});

it('displays product details on the Filament view page', function () {
    $product = Product::query()->create(array_merge(
        productFormPayload($this, [
            'name' => 'Produk View Lengkap',
            'sku' => 'SKU-VIEW-' . uniqid(),
            'description' => 'Detail produk lengkap',
        ]),
        productDefaultAccounts(),
    ));

    Livewire::test(ViewProduct::class, ['record' => $product->getKey()])
        ->assertFormExists()
        ->assertFormSet([
            'name' => $product->name,
            'sku' => $product->sku,
            'cabang_id' => $product->cabang_id,
            'product_category_id' => $product->product_category_id,
            'inventory_coa_id' => $product->inventory_coa_id,
            'sales_coa_id' => $product->sales_coa_id,
            'sales_return_coa_id' => $product->sales_return_coa_id,
        ]);
});
