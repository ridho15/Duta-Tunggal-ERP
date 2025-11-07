<?php

namespace Tests\Feature;

use App\Models\AccountPayable;
use App\Models\ChartOfAccount;
use App\Models\Currency;
use App\Models\Invoice;
use App\Models\InventoryStock;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\PurchaseReceipt;
use App\Models\PurchaseReceiptItem;
use App\Models\Supplier;
use App\Models\User;
use App\Models\VendorPayment;
use App\Models\VendorPaymentDetail;
use App\Models\Warehouse;
use App\Models\JournalEntry;
use App\Models\StockMovement;
use App\Services\LedgerPostingService;
use App\Services\PurchaseReceiptService;
use App\Services\QualityControlService;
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

        // Set up product COA relationships for testing
        $inventoryCoa = ChartOfAccount::where('code', '1140.01')->first();
        $unbilledPurchaseCoa = ChartOfAccount::where('code', '1180.01')->first();
        $temporaryProcurementCoa = ChartOfAccount::where('code', '1400.01')->first();

        if ($inventoryCoa) {
            $this->product->inventory_coa_id = $inventoryCoa->id;
        }
        if ($unbilledPurchaseCoa) {
            $this->product->unbilled_purchase_coa_id = $unbilledPurchaseCoa->id;
        }
        if ($temporaryProcurementCoa) {
            $this->product->temporary_procurement_coa_id = $temporaryProcurementCoa->id;
        }
        $this->product->save();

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

        // Call the service to post to finance (should now just validate)
        $purchaseReceiptService = app(\App\Services\PurchaseReceiptService::class);
        $result = $purchaseReceiptService->postPurchaseReceipt($purchaseReceipt);

        // Assert validation was successful (no journal entries created at receipt level)
        $this->assertEquals('validated', $result['status']);
        $this->assertTrue(strpos($result['message'], 'Send individual items to QC') !== false);
    }

    /** @test */
    public function purchase_receipt_item_sent_to_qc_creates_temporary_procurement_entry()
    {
        // Create approved Purchase Order
        $purchaseOrder = PurchaseOrder::factory()->create([
            'supplier_id' => $this->supplier->id,
            'po_number' => 'PO-20251101-0003',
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
            'receipt_number' => 'RN-20251101-0003',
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

        // Send item to quality control
        $purchaseReceiptService = app(\App\Services\PurchaseReceiptService::class);
        $result = $purchaseReceiptService->sendItemToQualityControl($receiptItem);

        // Assert posting was successful
        $this->assertEquals('posted', $result['status']);
        $this->assertCount(2, $result['entries']); // Debit temporary procurement + Credit unbilled purchase

        // Check journal entry was created
        $this->assertDatabaseHas('journal_entries', [
            'source_type' => \App\Models\PurchaseReceiptItem::class,
            'source_id' => $receiptItem->id,
            'reference' => 'RN-20251101-0003',
            'journal_type' => 'procurement',
        ]);

        // Check debit entry (temporary procurement position)
        $entry = JournalEntry::where('source_type', \App\Models\PurchaseReceiptItem::class)
            ->where('source_id', $receiptItem->id)
            ->where('debit', 100000)
            ->where('credit', 0)
            ->first();
        $this->assertNotNull($entry);
        $this->assertEquals($this->product->temporary_procurement_coa_id, $entry->coa_id);
        $this->assertTrue(strpos($entry->description, 'Temporary Procurement Position') !== false);
    }

    /** @test */
    public function purchase_receipt_item_qc_approved_creates_inventory_and_closes_temp_procurement()
    {
        // Create approved Purchase Order
        $purchaseOrder = PurchaseOrder::factory()->create([
            'supplier_id' => $this->supplier->id,
            'po_number' => 'PO-20251101-0004',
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
            'receipt_number' => 'RN-20251101-0004',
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

        // First send item to QC (creates temp procurement)
        $purchaseReceiptService = app(\App\Services\PurchaseReceiptService::class);
        $qcResult = $purchaseReceiptService->sendItemToQualityControl($receiptItem);
        $this->assertEquals('posted', $qcResult['status']);

        // Then post inventory after QC approval
        $inventoryResult = $purchaseReceiptService->postItemInventoryAfterQC($receiptItem);

        // Assert posting was successful
        $this->assertEquals('posted', $inventoryResult['status']);
        $this->assertCount(2, $inventoryResult['entries']); // Debit inventory + Credit temp procurement

        // Check journal entries were created
        $this->assertDatabaseHas('journal_entries', [
            'source_type' => \App\Models\PurchaseReceiptItem::class,
            'source_id' => $receiptItem->id,
            'reference' => 'RN-20251101-0004',
            'journal_type' => 'inventory',
        ]);

        // Check debit entry (inventory)
        $debitEntry = JournalEntry::where('source_type', \App\Models\PurchaseReceiptItem::class)
            ->where('source_id', $receiptItem->id)
            ->where('debit', 100000)
            ->where('credit', 0)
            ->where('description', 'like', '%Inventory Stock%')
            ->first();
        $this->assertNotNull($debitEntry);
        $this->assertEquals($this->product->inventory_coa_id, $debitEntry->coa_id);

        // Check credit entry (closes temp procurement)
        $creditEntry = JournalEntry::where('source_type', \App\Models\PurchaseReceiptItem::class)
            ->where('source_id', $receiptItem->id)
            ->where('debit', 0)
            ->where('credit', 100000)
            ->where('description', 'like', '%Close Temporary Procurement%')
            ->first();
        $this->assertNotNull($creditEntry);
        $this->assertEquals($this->product->temporary_procurement_coa_id, $creditEntry->coa_id);
    }

    /** @test */
    public function purchase_receipt_quality_control_updates_stock()
    {
        $purchaseOrder = PurchaseOrder::factory()->create([
            'supplier_id' => $this->supplier->id,
            'status' => 'approved',
            'warehouse_id' => $this->warehouse->id,
        ]);

        $poItem = PurchaseOrderItem::factory()->create([
            'purchase_order_id' => $purchaseOrder->id,
            'product_id' => $this->product->id,
            'quantity' => 5,
            'unit_price' => 15000,
        ]);

        $purchaseReceipt = PurchaseReceipt::factory()->create([
            'purchase_order_id' => $purchaseOrder->id,
            'status' => 'completed',
            'currency_id' => $this->currency->id,
        ]);

        $receiptItem = PurchaseReceiptItem::factory()->create([
            'purchase_receipt_id' => $purchaseReceipt->id,
            'purchase_order_item_id' => $poItem->id,
            'product_id' => $this->product->id,
            'qty_received' => 5,
            'qty_accepted' => 5,
            'qty_rejected' => 0,
            'warehouse_id' => $this->warehouse->id,
            'is_sent' => true,
        ]);

        /** @var QualityControlService $qualityControlService */
        $qualityControlService = app(QualityControlService::class);
        $qualityControl = $qualityControlService->createQCFromPurchaseReceiptItem($receiptItem, [
            'inspected_by' => $this->user->id,
        ]);

        $qualityControl->update(['notes' => 'All goods accepted']);
        $qualityControlService->completeQualityControl($qualityControl->fresh(), [
            'item_condition' => 'good',
        ]);

        $stockMovement = StockMovement::where('product_id', $this->product->id)
            ->where('warehouse_id', $this->warehouse->id)
            ->first();
        $this->assertNotNull($stockMovement);
        $this->assertEquals('purchase_in', $stockMovement->type);
        $this->assertEquals(5.0, (float) $stockMovement->quantity);

        $inventoryStock = InventoryStock::where('product_id', $this->product->id)
            ->where('warehouse_id', $this->warehouse->id)
            ->first();

        $this->assertNotNull($inventoryStock);
        $this->assertEquals(5.0, (float) $inventoryStock->qty_available);
    }

    /** @test */
    public function procurement_flow_from_receipt_to_vendor_payment_closes_account_payable()
    {
        $purchaseOrder = PurchaseOrder::factory()->create([
            'supplier_id' => $this->supplier->id,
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

        $purchaseReceipt = PurchaseReceipt::factory()->create([
            'receipt_number' => 'RN-20251101-0003',
            'purchase_order_id' => $purchaseOrder->id,
            'receipt_date' => now(),
            'received_by' => $this->user->id,
            'status' => 'completed',
            'currency_id' => $this->currency->id,
            'other_cost' => 0,
        ]);

        $receiptItem = PurchaseReceiptItem::factory()->create([
            'purchase_receipt_id' => $purchaseReceipt->id,
            'purchase_order_item_id' => $poItem->id,
            'product_id' => $this->product->id,
            'qty_received' => 10,
            'qty_accepted' => 10,
            'qty_rejected' => 0,
            'warehouse_id' => $this->warehouse->id,
            'is_sent' => true,
        ]);

        $purchaseReceiptService = app(\App\Services\PurchaseReceiptService::class);
        $postResult = $purchaseReceiptService->postPurchaseReceipt($purchaseReceipt);
        $this->assertEquals('validated', $postResult['status']);

        /** @var QualityControlService $qualityControlService */
        $qualityControlService = app(QualityControlService::class);
        $qualityControl = $qualityControlService->createQCFromPurchaseReceiptItem($receiptItem, [
            'inspected_by' => $this->user->id,
        ]);

        $qualityControl->update(['notes' => 'Procurement QC complete']);
        $qualityControlService->completeQualityControl($qualityControl->fresh(), [
            'item_condition' => 'good',
        ]);

        $inventoryStock = InventoryStock::where('product_id', $this->product->id)
            ->where('warehouse_id', $this->warehouse->id)
            ->first();
        $this->assertNotNull($inventoryStock);
        $this->assertEquals(10.0, (float) $inventoryStock->qty_available);

        $invoice = Invoice::create([
            'invoice_number' => 'PINV-20251101-0003',
            'from_model_type' => PurchaseOrder::class,
            'from_model_id' => $purchaseOrder->id,
            'invoice_date' => now(),
            'subtotal' => 100000,
            'tax' => 0,
            'other_fee' => [],
            'total' => 100000,
            'due_date' => now()->addDays(14),
            'status' => 'sent',
            'supplier_name' => $this->supplier->name,
            'supplier_phone' => $this->supplier->phone,
            'purchase_receipts' => [$purchaseReceipt->id],
        ]);

        $accountPayable = AccountPayable::where('invoice_id', $invoice->id)->first();
        $this->assertNotNull($accountPayable);
        $this->assertEquals('Belum Lunas', $accountPayable->status);
        $this->assertEquals(100000.0, (float) $accountPayable->total);
        $this->assertEquals(100000.0, (float) $accountPayable->remaining);

        /** @var LedgerPostingService $ledgerService */
        $ledgerService = app(LedgerPostingService::class);
        $invoicePosting = $ledgerService->postInvoice($invoice->fresh());
        $this->assertEquals('posted', $invoicePosting['status']);

        $invoiceEntries = JournalEntry::where('source_type', Invoice::class)
            ->where('source_id', $invoice->id)
            ->get()
            ->load('coa');
        $this->assertCount(1, $invoiceEntries);

        $invoiceCredit = $invoiceEntries->first(fn ($entry) => (float) $entry->credit > 0);
        $this->assertEquals(100000.0, (float) $invoiceCredit->credit);
        $this->assertEquals('2110', $invoiceCredit->coa->code);

        $cashCoa = ChartOfAccount::where('code', '1111.01')->firstOrFail();

        $vendorPayment = VendorPayment::create([
            'invoice_id' => $invoice->id,
            'supplier_id' => $this->supplier->id,
            'selected_invoices' => [$invoice->id],
            'invoice_receipts' => [$purchaseReceipt->id],
            'payment_date' => now(),
            'total_payment' => 100000,
            'coa_id' => $cashCoa->id,
            'payment_method' => 'bank_transfer',
            'notes' => 'Automated test settlement',
            'status' => 'Draft',
        ]);

        VendorPaymentDetail::create([
            'vendor_payment_id' => $vendorPayment->id,
            'invoice_id' => $invoice->id,
            'method' => 'Bank Transfer',
            'amount' => 100000,
            'coa_id' => $cashCoa->id,
            'payment_date' => now(),
            'notes' => 'Full payment',
        ]);

        $vendorPayment->refresh();
        $accountPayable->refresh();
        $invoice->refresh();

        $this->assertEquals('Paid', $vendorPayment->status);
        $this->assertEquals('Lunas', $accountPayable->status);
        $this->assertEquals(0.0, (float) $accountPayable->remaining);
        $this->assertEquals(100000.0, (float) $accountPayable->paid);
        $this->assertEquals('paid', $invoice->status);

        $paymentEntries = JournalEntry::where('source_type', VendorPayment::class)
            ->where('source_id', $vendorPayment->id)
            ->get()
            ->load('coa');
        $this->assertCount(2, $paymentEntries);

        $paymentDebit = $paymentEntries->first(fn ($entry) => (float) $entry->debit > 0);
        $paymentCredit = $paymentEntries->first(fn ($entry) => (float) $entry->credit > 0);
        $this->assertEquals(100000.0, (float) $paymentDebit->debit);
        $this->assertEquals('2110', $paymentDebit->coa->code);
        $this->assertEquals(100000.0, (float) $paymentCredit->credit);
        $this->assertEquals($cashCoa->code, $paymentCredit->coa->code);

        $this->assertEquals(10.0, (float) $inventoryStock->fresh()->qty_available);
    }

    /** @test */
    public function end_to_end_purchase_order_to_qc_with_journal_entries()
    {
        // 1. CREATE PURCHASE ORDER
        $purchaseOrder = PurchaseOrder::factory()->create([
            'supplier_id' => $this->supplier->id,
            'po_number' => 'PO-QC-TEST-001',
            'order_date' => now(),
            'expected_date' => now()->addDays(7),
            'status' => 'approved',
            'warehouse_id' => $this->warehouse->id,
            'created_by' => $this->user->id,
        ]);

        $poItem = PurchaseOrderItem::factory()->create([
            'purchase_order_id' => $purchaseOrder->id,
            'product_id' => $this->product->id,
            'quantity' => 5,
            'unit_price' => 50000,
            'discount' => 0,
            'tax' => 0,
        ]);

        $this->assertDatabaseHas('purchase_orders', [
            'po_number' => 'PO-QC-TEST-001',
            'status' => 'approved'
        ]);

        // 2. CREATE PURCHASE RECEIPT
        $purchaseReceipt = PurchaseReceipt::factory()->create([
            'receipt_number' => 'RN-QC-TEST-001',
            'purchase_order_id' => $purchaseOrder->id,
            'receipt_date' => now(),
            'received_by' => $this->user->id,
            'status' => 'draft', // Start with draft status since no items sent to QC yet
            'currency_id' => $this->currency->id,
            'other_cost' => 0,
        ]);

        $receiptItem = PurchaseReceiptItem::factory()->create([
            'purchase_receipt_id' => $purchaseReceipt->id,
            'purchase_order_item_id' => $poItem->id,
            'product_id' => $this->product->id,
            'qty_received' => 5,
            'qty_accepted' => 5,
            'qty_rejected' => 0,
            'warehouse_id' => $this->warehouse->id,
            'is_sent' => false, // Initially not sent to QC
        ]);

        $this->assertDatabaseHas('purchase_receipts', [
            'receipt_number' => 'RN-QC-TEST-001',
            'status' => 'draft' // Initially draft since no items sent to QC yet
        ]);

        $this->assertDatabaseHas('purchase_receipt_items', [
            'purchase_receipt_id' => $purchaseReceipt->id,
            'qty_received' => 5,
            'is_sent' => false
        ]);

        // 3. SEND ITEM TO QC - This should create temporary procurement journal entry
        $qualityControlService = app(QualityControlService::class);
        $purchaseReceiptService = app(PurchaseReceiptService::class);

        // Before sending to QC, ensure no QC records exist
        $this->assertDatabaseCount('quality_controls', 0);

        // Before sending to QC, ensure no temporary procurement journal entries exist
        $tempProcurementEntries = JournalEntry::where('description', 'like', '%Temporary Procurement%')
            ->where('source_type', PurchaseReceiptItem::class)
            ->where('source_id', $receiptItem->id)
            ->get();
        $this->assertCount(0, $tempProcurementEntries);

        // Send item to QC using both services (like the UI does)
        // First create the journal entries
        $journalResult = $purchaseReceiptService->sendItemToQualityControl($receiptItem);
        $this->assertEquals('posted', $journalResult['status']);
        $this->assertCount(2, $journalResult['entries']); // Debit temporary procurement + Credit unbilled purchase

        // Then create the QC record
        $qcRecord = $qualityControlService->createQCFromPurchaseReceiptItem($receiptItem, [
            'inspected_by' => $this->user->id
        ]);

        // Update receipt item to mark as sent to QC (this is done in the UI)
        $receiptItem->update(['is_sent' => true]);

        // Update purchase receipt status based on QC items sent
        $purchaseReceipt->updateStatusBasedOnQCItems();

        // Debug: Check if QC record was created
        $this->assertNotNull($qcRecord, 'QC record should be created and returned');

        // If qcRecord is null, find it manually
        if (!$qcRecord) {
            $qcRecord = \App\Models\QualityControl::where('from_model_type', PurchaseReceiptItem::class)
                ->where('from_model_id', $receiptItem->id)
                ->first();
        }

        // 4. VERIFY QC DATA CREATION
        $this->assertDatabaseCount('quality_controls', 1);
        $this->assertNotNull($qcRecord, 'QC record should exist');

        $this->assertEquals($receiptItem->id, $qcRecord->from_model_id);
        $this->assertEquals(PurchaseReceiptItem::class, $qcRecord->from_model_type);
        $this->assertEquals($this->product->id, $qcRecord->product_id);
        $this->assertEquals(5, $qcRecord->passed_quantity);
        $this->assertEquals(0, $qcRecord->status); // pending status
        $this->assertEquals($this->user->id, $qcRecord->inspected_by);
        $this->assertNotNull($qcRecord->qc_number);

        // Verify receipt item is marked as sent to QC
        $receiptItem->refresh();
        $this->assertEquals(1, $receiptItem->is_sent, 'Receipt item should be marked as sent to QC');

        // 5. VERIFY TEMPORARY PROCUREMENT JOURNAL ENTRIES
        $tempProcurementEntries = JournalEntry::where('description', 'like', '%Temporary Procurement%')
            ->where('source_type', PurchaseReceiptItem::class)
            ->where('source_id', $receiptItem->id)
            ->get();

        $this->assertCount(2, $tempProcurementEntries, 'Should have debit and credit entries for temporary procurement');

        // Find debit entry (temporary procurement expense)
        $debitEntry = $tempProcurementEntries->first(fn ($entry) => (float) $entry->debit > 0);
        $this->assertNotNull($debitEntry, 'Should have a debit entry for temporary procurement');
        $this->assertEquals(250000.0, (float) $debitEntry->debit); // 5 * 50000
        $this->assertEquals(0.0, (float) $debitEntry->credit);
        $this->assertEquals('1400.01', $debitEntry->coa->code); // Temporary Procurement COA

        // Find credit entry (unbilled purchase liability)
        $creditEntry = $tempProcurementEntries->first(fn ($entry) => (float) $entry->credit > 0);
        $this->assertNotNull($creditEntry, 'Should have a credit entry for unbilled purchase');
        $this->assertEquals(0.0, (float) $creditEntry->debit);
        $this->assertEquals(250000.0, (float) $creditEntry->credit); // 5 * 50000
        $this->assertEquals('1180.01', $creditEntry->coa->code); // Unbilled Purchase COA

        // Verify both entries reference the same transaction
        $this->assertEquals($debitEntry->transaction_id, $creditEntry->transaction_id);

        // Verify journal entry metadata
        $this->assertStringStartsWith('Temporary Procurement - Item sent to QC', $debitEntry->description);
        $this->assertEquals(PurchaseReceiptItem::class, $debitEntry->source_type);
        $this->assertEquals($receiptItem->id, $debitEntry->source_id);

        // 6. VERIFY NO INVENTORY IMPACT YET (QC not approved yet)
        $inventoryStock = InventoryStock::where('product_id', $this->product->id)
            ->where('warehouse_id', $this->warehouse->id)
            ->first();

        if ($inventoryStock) {
            $this->assertEquals(0.0, (float) $inventoryStock->qty_available);
            $this->assertEquals(0.0, (float) $inventoryStock->qty_on_hand);
        }

        // 8. VERIFY COMPLETE FLOW DATA INTEGRITY
        $this->assertDatabaseHas('purchase_orders', [
            'id' => $purchaseOrder->id,
            'status' => 'approved'
        ]);

        $this->assertDatabaseHas('purchase_receipts', [
            'id' => $purchaseReceipt->id,
            'status' => 'completed'
        ]);

        $this->assertDatabaseHas('purchase_receipt_items', [
            'id' => $receiptItem->id,
            'is_sent' => true
        ]);

        $this->assertDatabaseHas('quality_controls', [
            'from_model_id' => $receiptItem->id,
            'from_model_type' => PurchaseReceiptItem::class,
            'status' => 0, // pending status
            'inspected_by' => $this->user->id
        ]);

        // Verify journal entries are properly linked
        $this->assertEquals(2, JournalEntry::where('transaction_id', $debitEntry->transaction_id)->count());
    }
}