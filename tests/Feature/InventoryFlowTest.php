<?php

use App\Models\Cabang;
use App\Models\ChartOfAccount;
use App\Models\InventoryStock;
use App\Models\JournalEntry;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\PurchaseReceipt;
use App\Models\PurchaseReceiptItem;
use App\Models\Rak;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\UnitOfMeasure;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\Currency;
use App\Services\PurchaseReceiptService;
use Illuminate\Support\Carbon;

\Tests\TestCase::disableBaseSeeding();

afterAll(fn () => \Tests\TestCase::enableBaseSeeding());

it('covers the inventory management flow through finance posting', function () {
    $branch = Cabang::factory()->create();
    $warehouse = Warehouse::factory()->create(['cabang_id' => $branch->id]);
    $rak = Rak::factory()->create(['warehouse_id' => $warehouse->id]);
    $uom = UnitOfMeasure::factory()->create(['name' => 'Piece', 'abbreviation' => 'pcs']);
    $currency = Currency::factory()->create(['code' => 'IDR', 'to_rupiah' => 1]);

    $inventoryCoa = ChartOfAccount::factory()->create([
        'code' => '1140.55',
        'name' => 'Inventory - Test Flow',
        'type' => 'Asset',
    ]);

    $unbilledCoa = ChartOfAccount::factory()->create([
        'code' => '2190.55',
        'name' => 'Unbilled Purchases - Test Flow',
        'type' => 'Liability',
    ]);

    $category = ProductCategory::factory()->create(['cabang_id' => $branch->id]);
    $supplier = Supplier::factory()->create();

    $product = Product::factory()->create([
        'cabang_id' => $branch->id,
        'supplier_id' => $supplier->id,
        'product_category_id' => $category->id,
        'uom_id' => $uom->id,
        'cost_price' => 50,
        'inventory_coa_id' => $inventoryCoa->id,
        'unbilled_purchase_coa_id' => $unbilledCoa->id,
        'is_raw_material' => false,
        'is_manufacture' => false,
        'is_active' => true,
    ]);

    $user = User::factory()->create(['cabang_id' => $branch->id]);

    $orderDate = Carbon::now();

    $purchaseOrder = PurchaseOrder::create([
        'supplier_id' => $supplier->id,
        'po_number' => 'PO-TEST-INV',
        'order_date' => $orderDate,
        'status' => 'approved',
        'expected_date' => $orderDate->copy()->addDays(7),
        'total_amount' => 500,
        'is_asset' => false,
        'warehouse_id' => $warehouse->id,
        'tempo_hutang' => 30,
        'note' => null,
        'created_by' => $user->id,
    ]);

    $purchaseOrderItem = PurchaseOrderItem::create([
        'purchase_order_id' => $purchaseOrder->id,
        'product_id' => $product->id,
        'quantity' => 10,
        'unit_price' => 50,
        'discount' => 0,
        'tax' => 0,
        'tipe_pajak' => 'Non Pajak',
        'currency_id' => $currency->id,
    ]);

    $purchaseReceipt = PurchaseReceipt::create([
        'receipt_number' => 'RN-INV-FLOW',
        'purchase_order_id' => $purchaseOrder->id,
        'receipt_date' => $orderDate->copy()->addDay(),
        'received_by' => $user->id,
        'notes' => null,
        'currency_id' => $currency->id,
        'other_cost' => 0,
        'status' => 'completed',
    ]);

    PurchaseReceiptItem::create([
        'purchase_receipt_id' => $purchaseReceipt->id,
        'purchase_order_item_id' => $purchaseOrderItem->id,
        'product_id' => $product->id,
        'qty_received' => 10,
        'qty_accepted' => 10,
        'warehouse_id' => $warehouse->id,
        'is_sent' => false,
        'rak_id' => $rak->id,
    ]);

    $movementValue = 500;

    StockMovement::create([
        'product_id' => $product->id,
        'warehouse_id' => $warehouse->id,
        'rak_id' => $rak->id,
        'quantity' => 10,
        'value' => $movementValue,
        'type' => 'purchase_in',
        'date' => Carbon::now(),
        'meta' => [
            'source' => 'purchase_receipt',
            'purchase_receipt_id' => $purchaseReceipt->id,
        ],
        'from_model_type' => PurchaseReceipt::class,
        'from_model_id' => $purchaseReceipt->id,
    ]);

    $inventorySnapshot = InventoryStock::where('product_id', $product->id)
        ->where('warehouse_id', $warehouse->id)
        ->first();

    expect($inventorySnapshot)->not()->toBeNull();
    expect((float) $inventorySnapshot->qty_available)->toBe(10.0);

    $service = app(PurchaseReceiptService::class);
    $result = $service->postPurchaseReceipt($purchaseReceipt->fresh('purchaseReceiptItem.purchaseOrderItem.product'));

    expect($result['status'])->toBe('posted');

    $entries = JournalEntry::where('source_type', PurchaseReceipt::class)
        ->where('source_id', $purchaseReceipt->id)
        ->get();

    expect($entries)->toHaveCount(2);
    expect((float) $entries->sum('debit'))->toBe(500.0);
    expect((float) $entries->sum('credit'))->toBe(500.0);

    $inventoryEntry = $entries->firstWhere('coa_id', $inventoryCoa->id);
    $unbilledEntry = $entries->firstWhere('coa_id', $unbilledCoa->id);

    expect($inventoryEntry)->not()->toBeNull();
    expect((float) $inventoryEntry->debit)->toBe(500.0);
    expect((float) $inventoryEntry->credit)->toBe(0.0);

    expect($unbilledEntry)->not()->toBeNull();
    expect((float) $unbilledEntry->credit)->toBe(500.0);
    expect((float) $unbilledEntry->debit)->toBe(0.0);
});
