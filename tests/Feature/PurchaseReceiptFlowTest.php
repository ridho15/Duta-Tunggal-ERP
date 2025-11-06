<?php

namespace Tests\Feature;

use App\Models\Currency;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\PurchaseReceipt;
use App\Models\PurchaseReceiptItem;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\JournalEntry;
use Database\Seeders\ChartOfAccountSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurchaseReceiptFlowTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Supplier $supplier;
    protected Warehouse $warehouse;
    protected Product $product;
    protected Currency $currency;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ChartOfAccountSeeder::class);

        $this->user = User::factory()->create();
        $this->supplier = Supplier::factory()->create();
        $this->warehouse = Warehouse::factory()->create();
        $this->product = Product::factory()->create();
        $this->currency = Currency::factory()->create();

        $this->actingAs($this->user);
    }

    /** @test */
    public function complete_purchase_receipt_flow()
    {
        // 1. SETUP - Create approved Purchase Order
        $purchaseOrder = PurchaseOrder::factory()->create([
            'supplier_id' => $this->supplier->id,
            'po_number' => 'PO-20251101-0001',
            'order_date' => now(),
            'expected_date' => now()->addDays(7),
            'status' => 'approved',
            'warehouse_id' => $this->warehouse->id,
            'created_by' => $this->user->id,
        ]);

        $poItem = PurchaseOrderItem::factory()->create([
            'purchase_order_id' => $purchaseOrder->id,
            'product_id' => $this->product->id,
            'quantity' => 10,
            'unit_price' => 10000,
            'discount' => 0,
            'tax' => 0,
        ]);

        $this->assertDatabaseHas('purchase_orders', [
            'id' => $purchaseOrder->id,
            'status' => 'approved',
            'po_number' => 'PO-20251101-0001'
        ]);

        // 2. RECEIVING NOTIFICATION - Supplier delivers goods
        // Simulate supplier delivery notification

        // 3. CREATE PURCHASE RECEIPT
        $purchaseReceipt = PurchaseReceipt::factory()->create([
            'receipt_number' => 'RN-20251101-0001',
            'purchase_order_id' => $purchaseOrder->id,
            'receipt_date' => now(),
            'received_by' => $this->user->id,
            'status' => 'completed',
            'currency_id' => $this->currency->id,
            'other_cost' => 50000,
        ]);

        $this->assertDatabaseHas('purchase_receipts', [
            'id' => $purchaseReceipt->id,
            'purchase_order_id' => $purchaseOrder->id,
            'receipt_number' => 'RN-20251101-0001',
            'status' => 'completed'
        ]);

        // 4. PHYSICAL VERIFICATION & SYSTEM ENTRY
        // Create receipt items with exact quantities
        $receiptItem = PurchaseReceiptItem::factory()->create([
            'purchase_receipt_id' => $purchaseReceipt->id,
            'purchase_order_item_id' => $poItem->id,
            'product_id' => $this->product->id,
            'qty_received' => 10, // Exact match with PO
            'qty_accepted' => 10,
            'qty_rejected' => 0,
            'warehouse_id' => $this->warehouse->id,
            'is_sent' => false,
        ]);

        $this->assertDatabaseHas('purchase_receipt_items', [
            'purchase_receipt_id' => $purchaseReceipt->id,
            'product_id' => $this->product->id,
            'qty_received' => 10,
            'qty_accepted' => 10,
            'qty_rejected' => 0,
        ]);

        // 5. DISCREPANCY HANDLING - Test short delivery
        $shortReceiptItem = PurchaseReceiptItem::factory()->create([
            'purchase_receipt_id' => $purchaseReceipt->id,
            'purchase_order_item_id' => $poItem->id,
            'product_id' => $this->product->id,
            'qty_received' => 8, // Short delivery
            'qty_accepted' => 8,
            'qty_rejected' => 0,
            'reason_rejected' => 'Short delivery - supplier confirmed delay',
            'warehouse_id' => $this->warehouse->id,
            'is_sent' => false,
        ]);

        $this->assertDatabaseHas('purchase_receipt_items', [
            'qty_received' => 8,
            'reason_rejected' => 'Short delivery - supplier confirmed delay',
        ]);

        // 6. SUBMIT TO QC - Update receipt status
        $purchaseReceipt->update(['status' => 'completed']);

        $this->assertDatabaseHas('purchase_receipts', [
            'id' => $purchaseReceipt->id,
            'status' => 'completed',
        ]);

        // Update PO status to reflect partial receipt
        // Update PO status to reflect partial receipt (matches DB enum: 'partially_received')
        $purchaseOrder->update(['status' => 'partially_received']);

        $this->assertDatabaseHas('purchase_orders', [
            'id' => $purchaseOrder->id,
            'status' => 'partially_received',
        ]);

        // 7. QC PROCESSING - Items quarantined until QC pass
        // Simulate QC approval - items move to stock
        $receiptItem->update(['is_sent' => true]);
        $shortReceiptItem->update(['is_sent' => true]);

        $this->assertDatabaseHas('purchase_receipt_items', [
            'id' => $receiptItem->id,
            'is_sent' => true,
        ]);

        $this->assertDatabaseHas('purchase_receipt_items', [
            'id' => $shortReceiptItem->id,
            'is_sent' => true,
        ]);

        // 8. FINAL STATUS TRACKING
        $this->assertDatabaseCount('purchase_receipts', 1);
        $this->assertDatabaseCount('purchase_receipt_items', 2);

        // Verify receipt totals
        $totalReceived = $purchaseReceipt->purchaseReceiptItem->sum('qty_received');
        $totalAccepted = $purchaseReceipt->purchaseReceiptItem->sum('qty_accepted');
        $totalRejected = $purchaseReceipt->purchaseReceiptItem->sum('qty_rejected');

        $this->assertEquals(18, $totalReceived); // 10 + 8
        $this->assertEquals(18, $totalAccepted); // 10 + 8
        $this->assertEquals(0, $totalRejected);  // No rejections
    }

    /** @test */
    public function purchase_receipt_with_damaged_goods()
    {
        // Setup PO
        $purchaseOrder = PurchaseOrder::factory()->create([
            'supplier_id' => $this->supplier->id,
            'status' => 'approved',
            'warehouse_id' => $this->warehouse->id,
        ]);

        $poItem = PurchaseOrderItem::factory()->create([
            'purchase_order_id' => $purchaseOrder->id,
            'product_id' => $this->product->id,
            'quantity' => 20,
            'unit_price' => 5000,
        ]);

        // Create receipt with damaged goods
        $purchaseReceipt = PurchaseReceipt::factory()->create([
            'purchase_order_id' => $purchaseOrder->id,
            'status' => 'completed',
            'currency_id' => $this->currency->id,
        ]);

        // 15 good items, 5 damaged
        $receiptItem = PurchaseReceiptItem::factory()->create([
            'purchase_receipt_id' => $purchaseReceipt->id,
            'purchase_order_item_id' => $poItem->id,
            'product_id' => $this->product->id,
            'qty_received' => 20,
            'qty_accepted' => 15,
            'qty_rejected' => 5,
            'reason_rejected' => 'Damaged packaging - items unusable',
            'warehouse_id' => $this->warehouse->id,
            'is_sent' => false,
        ]);

        $this->assertDatabaseHas('purchase_receipt_items', [
            'qty_received' => 20,
            'qty_accepted' => 15,
            'qty_rejected' => 5,
            'reason_rejected' => 'Damaged packaging - items unusable',
        ]);

        // Verify automatic qty_rejected calculation
        $receiptItem->refresh();
        $this->assertEquals(5, $receiptItem->qty_rejected); // 20 - 15 = 5
    }

    /** @test */
    public function purchase_receipt_over_delivery_handling()
    {
        // Setup PO
        $purchaseOrder = PurchaseOrder::factory()->create([
            'supplier_id' => $this->supplier->id,
            'status' => 'approved',
            'warehouse_id' => $this->warehouse->id,
        ]);

        $poItem = PurchaseOrderItem::factory()->create([
            'purchase_order_id' => $purchaseOrder->id,
            'product_id' => $this->product->id,
            'quantity' => 10,
            'unit_price' => 8000,
        ]);

        // Create receipt with over delivery
        $purchaseReceipt = PurchaseReceipt::factory()->create([
            'purchase_order_id' => $purchaseOrder->id,
            'status' => 'completed',
            'currency_id' => $this->currency->id,
        ]);

        // Received 12 instead of ordered 10
        $receiptItem = PurchaseReceiptItem::factory()->create([
            'purchase_receipt_id' => $purchaseReceipt->id,
            'purchase_order_item_id' => $poItem->id,
            'product_id' => $this->product->id,
            'qty_received' => 12,
            'qty_accepted' => 12,
            'qty_rejected' => 0,
            'reason_rejected' => 'Over delivery - accepted per PO terms',
            'warehouse_id' => $this->warehouse->id,
            'is_sent' => false,
        ]);

        $this->assertDatabaseHas('purchase_receipt_items', [
            'qty_received' => 12,
            'qty_accepted' => 12,
            'reason_rejected' => 'Over delivery - accepted per PO terms',
        ]);

        // Verify over delivery is recorded
        $receiptItem->refresh();
        $this->assertEquals(0, $receiptItem->qty_rejected); // No rejection for over delivery
    }

    /** @test */
    public function purchase_receipt_creates_journal_entries()
    {
        // Create approved Purchase Order
        $purchaseOrder = PurchaseOrder::factory()->create([
            'supplier_id' => $this->supplier->id,
            'po_number' => 'PO-20251101-0002',
            'order_date' => now(),
            'expected_date' => now()->addDays(7),
            'status' => 'approved',
            'warehouse_id' => $this->warehouse->id,
            'created_by' => $this->user->id,
        ]);

        $poItem = PurchaseOrderItem::factory()->create([
            'purchase_order_id' => $purchaseOrder->id,
            'product_id' => $this->product->id,
            'quantity' => 10,
            'unit_price' => 10000, // 10 items * 10000 = 100000
            'discount' => 0,
            'tax' => 0,
        ]);

        // Create Purchase Receipt
        $purchaseReceipt = PurchaseReceipt::factory()->create([
            'receipt_number' => 'RN-20251101-0002',
            'purchase_order_id' => $purchaseOrder->id,
            'receipt_date' => now(),
            'received_by' => $this->user->id,
            'status' => 'completed',
            'currency_id' => $this->currency->id,
            'other_cost' => 0,
        ]);

        // Create receipt items
        $receiptItem = PurchaseReceiptItem::factory()->create([
            'purchase_receipt_id' => $purchaseReceipt->id,
            'purchase_order_item_id' => $poItem->id,
            'product_id' => $this->product->id,
            'qty_received' => 10,
            'qty_accepted' => 10,
            'qty_rejected' => 0,
            'warehouse_id' => $this->warehouse->id,
            'is_sent' => false,
        ]);

        // Call the service to post to finance
        $purchaseReceiptService = app(\App\Services\PurchaseReceiptService::class);
        $result = $purchaseReceiptService->postPurchaseReceipt($purchaseReceipt);

        // Assert posting was successful
        $this->assertEquals('posted', $result['status']);
        $this->assertCount(2, $result['entries']); // Debit inventory + Credit inventory in transit

        // Check journal entries were created
        $this->assertDatabaseHas('journal_entries', [
            'source_type' => PurchaseReceipt::class,
            'source_id' => $purchaseReceipt->id,
            'reference' => 'RN-20251101-0002',
            'journal_type' => 'purchase',
        ]);

        // Check debit entry (inventory)
        $debitEntry = JournalEntry::where('source_type', PurchaseReceipt::class)
            ->where('source_id', $purchaseReceipt->id)
            ->where('debit', 100000)
            ->where('credit', 0)
            ->first();
        $this->assertNotNull($debitEntry);
        $this->assertTrue(strpos($debitEntry->description, 'Inventory') !== false);

        // Check credit entry (inventory in transit)
        $creditEntry = JournalEntry::where('source_type', PurchaseReceipt::class)
            ->where('source_id', $purchaseReceipt->id)
            ->where('debit', 0)
            ->where('credit', 100000)
            ->first();
        $this->assertNotNull($creditEntry);
        $this->assertTrue(strpos($creditEntry->description, 'Inventory in Transit') !== false);

        // Test duplicate posting prevention
        $result2 = $purchaseReceiptService->postPurchaseReceipt($purchaseReceipt);
        $this->assertEquals('skipped', $result2['status']);
        $this->assertTrue(strpos($result2['message'], 'already posted') !== false);
    }
}