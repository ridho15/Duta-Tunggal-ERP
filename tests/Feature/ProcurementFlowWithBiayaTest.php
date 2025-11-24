<?php

namespace Tests\Feature;

use App\Models\AccountPayable;
use App\Models\ChartOfAccount;
use App\Models\Currency;
use App\Models\InventoryStock;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\JournalEntry;
use App\Models\OrderRequest;
use App\Models\OrderRequestItem;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderBiaya;
use App\Models\PurchaseOrderItem;
use App\Models\PurchaseReceipt;
use App\Models\PurchaseReceiptBiaya;
use App\Models\PurchaseReceiptItem;
use App\Models\QualityControl;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use App\Models\VendorPayment;
use App\Models\VendorPaymentDetail;
use App\Models\Warehouse;
use App\Services\ProductService;
use App\Services\PurchaseOrderService;
use App\Services\PurchaseReceiptService;
use App\Services\QualityControlService;
use Database\Seeders\ChartOfAccountSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProcurementFlowWithBiayaTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Supplier $supplier;
    protected Warehouse $warehouse;
    protected Product $product;
    protected ChartOfAccount $inventoryCoa;
    protected ChartOfAccount $unbilledPurchaseCoa;
    protected ChartOfAccount $temporaryProcurementCoa;
    protected ChartOfAccount $cashCoa;
    protected ChartOfAccount $apCoa;
    protected ChartOfAccount $ppnMasukanCoa;
    protected ChartOfAccount $biayaTransportCoa;
    protected Currency $currency;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ChartOfAccountSeeder::class);

        $this->user = User::factory()->create();
        $this->supplier = Supplier::factory()->create();
        $this->warehouse = Warehouse::factory()->create();
        $this->product = Product::factory()->create([
            'inventory_coa_id' => ChartOfAccount::where('code', '110101')->first()?->id ?? ChartOfAccount::first()?->id ?? 1,
            'unbilled_purchase_coa_id' => ChartOfAccount::where('code', '210101')->first()?->id ?? ChartOfAccount::skip(1)->first()?->id ?? 2,
            'temporary_procurement_coa_id' => ChartOfAccount::where('code', '210102')->first()?->id ?? ChartOfAccount::skip(2)->first()?->id ?? 3,
        ]);

        // Get or create COA accounts
        $this->inventoryCoa = ChartOfAccount::where('code', '110101')->first() ?? ChartOfAccount::first();
        $this->unbilledPurchaseCoa = ChartOfAccount::where('code', '210101')->first() ?? ChartOfAccount::skip(1)->first();
        $this->temporaryProcurementCoa = ChartOfAccount::where('code', '210102')->first() ?? ChartOfAccount::skip(2)->first();
        $this->cashCoa = ChartOfAccount::where('code', '110201')->first() ?? ChartOfAccount::skip(3)->first();
        $this->apCoa = ChartOfAccount::where('code', '210201')->first() ?? ChartOfAccount::skip(4)->first();
        $this->ppnMasukanCoa = ChartOfAccount::where('code', '117101')->first() ?? ChartOfAccount::skip(5)->first();
        $this->biayaTransportCoa = ChartOfAccount::where('code', '610101')->first() ?? ChartOfAccount::skip(6)->first();
        $this->currency = Currency::factory()->create([
            'name' => 'Rupiah',
            'code' => 'IDR',
            'symbol' => 'Rp',
            'to_rupiah' => 1,
        ]);
    }

    public function test_complete_procurement_flow_with_biaya_lainnya()
    {
        // ==========================================
        // STEP 1: CREATE ORDER REQUEST
        // ==========================================
        $orderRequest = OrderRequest::factory()->create([
            'request_number' => 'OR-20251115-0001',
            'request_date' => now(),
            'status' => 'approved',
            'warehouse_id' => $this->warehouse->id,
            'created_by' => $this->user->id,
        ]);

        $orderRequestItem = OrderRequestItem::factory()->create([
            'order_request_id' => $orderRequest->id,
            'product_id' => $this->product->id,
            'quantity' => 10,
            'note' => 'Complete procurement flow test with biaya lainnya',
        ]);

        $this->assertDatabaseHas('order_requests', [
            'id' => $orderRequest->id,
            'status' => 'approved',
            'request_number' => 'OR-20251115-0001'
        ]);

        $this->assertDatabaseHas('order_request_items', [
            'order_request_id' => $orderRequest->id,
            'product_id' => $this->product->id,
            'quantity' => 10,
        ]);

        // ==========================================
        // STEP 2: CREATE PURCHASE ORDER WITH BIAYA LAINNYA
        // ==========================================
        $purchaseOrder = PurchaseOrder::factory()->create([
            'supplier_id' => $this->supplier->id,
            'po_number' => 'PO-20251115-0001',
            'order_date' => now(),
            'expected_date' => now()->addDays(7),
            'status' => 'approved',
            'warehouse_id' => $this->warehouse->id,
            'created_by' => $this->user->id,
            'approved_by' => $this->user->id,
        ]);

        $purchaseOrderItem = PurchaseOrderItem::factory()->create([
            'purchase_order_id' => $purchaseOrder->id,
            'product_id' => $this->product->id,
            'quantity' => 10,
            'unit_price' => 10000,
            'discount' => 0,
            'tax' => 0,
            'tipe_pajak' => 'Eklusif',
            'refer_item_model_id' => $orderRequestItem->id,
            'refer_item_model_type' => OrderRequestItem::class,
            'currency_id' => $this->currency->id,
        ]);

        // Create biaya lainnya for purchase order
        $biayaTransport = PurchaseOrderBiaya::create([
            'purchase_order_id' => $purchaseOrder->id,
            'currency_id' => $this->currency->id,
            'coa_id' => $this->biayaTransportCoa->id,
            'nama_biaya' => 'Biaya Transport',
            'total' => 50000,
            'untuk_pembelian' => 1,
            'masuk_invoice' => 1,
        ]);

        $biayaAdmin = PurchaseOrderBiaya::create([
            'purchase_order_id' => $purchaseOrder->id,
            'currency_id' => $this->currency->id,
            'coa_id' => $this->biayaTransportCoa->id,
            'nama_biaya' => 'Biaya Admin',
            'total' => 25000,
            'untuk_pembelian' => 1,
            'masuk_invoice' => 1,
        ]);

        $this->assertDatabaseHas('purchase_orders', [
            'id' => $purchaseOrder->id,
            'status' => 'approved',
            'po_number' => 'PO-20251115-0001',
        ]);

        $this->assertDatabaseHas('purchase_order_items', [
            'purchase_order_id' => $purchaseOrder->id,
            'product_id' => $this->product->id,
            'quantity' => 10,
            'unit_price' => 10000,
        ]);

        // Verify biaya lainnya created
        $this->assertDatabaseHas('purchase_order_biayas', [
            'purchase_order_id' => $purchaseOrder->id,
            'nama_biaya' => 'Biaya Transport',
            'total' => 50000,
        ]);

        $this->assertDatabaseHas('purchase_order_biayas', [
            'purchase_order_id' => $purchaseOrder->id,
            'nama_biaya' => 'Biaya Admin',
            'total' => 25000,
        ]);

        // ==========================================
        // STEP 3: CREATE PRE-RECEIPT QC
        // ==========================================
        $qualityControlService = app(QualityControlService::class);

        foreach ($purchaseOrder->purchaseOrderItem as $poItem) {
            $qc = $qualityControlService->createQCFromPurchaseOrderItem($poItem, [
                'inspected_by' => $this->user->id,
                'passed_quantity' => $poItem->quantity,
                'rejected_quantity' => 0,
            ]);

            $this->assertNotNull($qc);
            $this->assertEquals(QualityControl::class, $qc::class);
        }

        // Verify QC created for PO item
        $poItemQc = $purchaseOrderItem->qualityControl;
        $this->assertNotNull($poItemQc);
        $this->assertEquals(0, $poItemQc->status); // Not completed yet

        // ==========================================
        // STEP 4: COMPLETE PRE-RECEIPT QC
        // ==========================================
        // Add debug logging
        \Illuminate\Support\Facades\Log::info('About to complete QC with ID: ' . $poItemQc->id);
        \Illuminate\Support\Facades\Log::info('QC from_model_type: ' . $poItemQc->from_model_type);
        \Illuminate\Support\Facades\Log::info('QC from_model_id: ' . $poItemQc->from_model_id);
        
        $qualityControlService->completeQualityControl($poItemQc, []);

        $poItemQc->refresh();
        $this->assertEquals(1, $poItemQc->status); // Completed
        $this->assertNotNull($poItemQc->date_send_stock);

        // ==========================================
        // STEP 5: VERIFY RECEIPT CREATED AUTOMATICALLY FROM COMPLETED QC
        // ==========================================
        // Receipt should be created automatically when QC is completed
        $purchaseReceipt = PurchaseReceipt::where('purchase_order_id', $purchaseOrder->id)->first();
        
        // Debug: Check if receipt was created
        if (!$purchaseReceipt) {
            dd('Purchase receipt not created for PO ID: ' . $purchaseOrder->id);
        }

        $receiptItem = $purchaseReceipt->purchaseReceiptItem->first();
        $this->assertNotNull($receiptItem);
        $this->assertEquals(PurchaseReceiptItem::class, $receiptItem::class);

        // Verify Purchase Receipt Item
        $this->assertEquals($purchaseOrderItem->id, $receiptItem->purchase_order_item_id);
        $this->assertEquals(10, $receiptItem->qty_received);
        $this->assertEquals(10, $receiptItem->qty_accepted);
        $this->assertEquals(0, $receiptItem->qty_rejected);
        $this->assertEquals(1, $receiptItem->is_sent); // Marked as sent from QC creation

        // ==========================================
        // STEP 6: VERIFY BIAYA LAINNYA COPIED FROM PO TO RECEIPT
        // ==========================================
        // Biaya lainnya should be copied automatically from PO to Receipt
        $this->assertDatabaseHas('purchase_receipt_biayas', [
            'purchase_receipt_id' => $purchaseReceipt->id,
            'nama_biaya' => 'Biaya Transport',
            'total' => 50000,
            'purchase_order_biaya_id' => $biayaTransport->id,
        ]);

        $this->assertDatabaseHas('purchase_receipt_biayas', [
            'purchase_receipt_id' => $purchaseReceipt->id,
            'nama_biaya' => 'Biaya Admin',
            'total' => 25000,
            'purchase_order_biaya_id' => $biayaAdmin->id,
        ]);

        // Verify count of biaya copied
        $receiptBiayas = PurchaseReceiptBiaya::where('purchase_receipt_id', $purchaseReceipt->id)->get();
        $this->assertCount(2, $receiptBiayas);

        // ==========================================
        // STEP 7: VERIFY AUTOMATIC STOCK MOVEMENT
        // ==========================================
        // Stock movement should be created automatically when receipt is created from completed QC
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $this->product->id,
            'warehouse_id' => $this->warehouse->id,
            'quantity' => 10,
            'type' => 'purchase_in',
            'value' => 100000,
        ]);

        $stockMovement = StockMovement::where('product_id', $this->product->id)
            ->where('warehouse_id', $this->warehouse->id)
            ->where('quantity', 10)
            ->where('type', 'purchase_in')
            ->first();

        $this->assertNotNull($stockMovement);
        $this->assertEquals('Stock inbound from QC-approved receipt: ' . $purchaseReceipt->receipt_number, $stockMovement->notes);

        // Verify inventory stock was updated automatically
        $inventoryStock = InventoryStock::where('product_id', $this->product->id)
            ->where('warehouse_id', $this->warehouse->id)
            ->first();

        $this->assertNotNull($inventoryStock);
        $this->assertGreaterThanOrEqual(10, $inventoryStock->qty_available);

        // ==========================================
        // STEP 8: VERIFY AUTOMATIC INVOICE CREATION WITH BIAYA
        // ==========================================
        // Invoice should be created automatically after stock movement
        $invoice = Invoice::where('from_model_type', PurchaseReceipt::class)
            ->where('from_model_id', $purchaseReceipt->id)
            ->first();

        // Debug: Check if invoice exists and its status
        if (!$invoice) {
            dd('Invoice not created for purchase receipt ID: ' . $purchaseReceipt->id);
        }

        $this->assertEquals('paid', $invoice->status, 'Invoice status should be paid but was ' . $invoice->status);
        $this->assertEquals($this->supplier->name, $invoice->supplier_name);

        // Verify invoice subtotal includes biaya (100000 + 75000 = 175000)
        $this->assertEquals(175000, $invoice->subtotal, 'Invoice subtotal should include biaya but was ' . $invoice->subtotal);

        $this->assertNotNull($invoice);
        $this->assertStringStartsWith('INV-', $invoice->invoice_number);

        // Invoice should include product cost + biaya lainnya
        $expectedSubtotal = 100000 + 50000 + 25000; // 100000 (product) + 50000 (transport) + 25000 (admin) = 175000
        $this->assertEquals($expectedSubtotal, $invoice->subtotal);

        // Verify invoice has biaya in other_fee field
        $this->assertNotEmpty($invoice->other_fee);
        $this->assertCount(2, $invoice->other_fee); // Should have 2 biaya items

        // Check biaya details in other_fee
        $biayaNames = collect($invoice->other_fee)->pluck('name')->toArray();
        $this->assertContains('Biaya Transport', $biayaNames);
        $this->assertContains('Biaya Admin', $biayaNames);

        $biayaAmounts = collect($invoice->other_fee)->pluck('amount')->toArray();
        $this->assertContains(50000, $biayaAmounts); // Transport cost
        $this->assertContains(25000, $biayaAmounts); // Admin cost

        // Verify invoice items only contain the product (not biaya)
        $invoiceItems = InvoiceItem::where('invoice_id', $invoice->id)->get();
        $this->assertCount(1, $invoiceItems); // Should have only product item

        // Check that the product item exists
        $productItem = $invoiceItems->first();
        $this->assertEquals($this->product->id, $productItem->product_id);
        $this->assertEquals(10, $productItem->quantity);
        $this->assertEquals(10000, $productItem->price); // 100000 / 10

        // ==========================================
        // STEP 9: VERIFY ACCOUNT PAYABLE CREATION
        // ==========================================
        // Account payable should be created automatically with invoice and marked as paid
        $this->assertDatabaseHas('account_payables', [
            'invoice_id' => $invoice->id,
            'supplier_id' => $this->supplier->id,
            'status' => 'Lunas', // Should be paid since invoice is paid
            'paid' => $invoice->total,
            'remaining' => 0,
        ]);

        $accountPayable = AccountPayable::where('invoice_id', $invoice->id)->first();
        $this->assertNotNull($accountPayable);

        // Account payable total should match invoice total (with proper PPN calculation)
        $this->assertEquals($invoice->total, $accountPayable->total);
        $this->assertEquals($invoice->total, $accountPayable->paid); // Should be fully paid
        $this->assertEquals(0, $accountPayable->remaining);

        // ==========================================
        // STEP 10A: VERIFY NO PPN JOURNAL YET (Deferred until purchase invoice)
        // ==========================================
        $ppnMasukanCoa = ChartOfAccount::where('code', '1170.06')->first();
        if ($ppnMasukanCoa) {
            $ppnJournalExists = JournalEntry::where('source_type', Invoice::class)
                ->where('source_id', $invoice->id)
                ->where('coa_id', $ppnMasukanCoa->id)
                ->exists();
            $this->assertFalse($ppnJournalExists, 'PPN Masukan journal should not be created at receipt stage');
        }

        // ==========================================
        // STEP 10: COMPLETE VERIFICATION
        // ==========================================

        // Verify PO status can be updated to completed
        $purchaseOrder->update(['status' => 'completed']);
        $this->assertEquals('completed', $purchaseOrder->fresh()->status);

        // Verify all components are properly linked
        $this->assertEquals($purchaseOrder->id, $purchaseReceipt->purchase_order_id);
        $this->assertEquals($purchaseReceipt->id, $receiptItem->purchase_receipt_id);
        $this->assertEquals($invoice->id, $accountPayable->invoice_id);

        // Verify QC completion
        $this->assertEquals(1, $poItemQc->status);

        // Verify stock movement metadata contains expected fields
        $expectedMeta = [
            'source' => 'purchase_receipt_from_qc',
            'purchase_receipt_id' => $purchaseReceipt->id,
            'purchase_receipt_item_id' => $receiptItem->id,
        ];
        
        foreach ($expectedMeta as $key => $value) {
            $this->assertEquals($value, $stockMovement->meta[$key]);
        }

        echo "✅ Complete procurement flow with biaya lainnya test passed!\n";
        echo "📦 Order Request: {$orderRequest->request_number}\n";
        echo "📋 Purchase Order: {$purchaseOrder->po_number}\n";
        echo "🔍 Quality Control: {$poItemQc->qc_number}\n";
        echo "📥 Purchase Receipt: {$purchaseReceipt->receipt_number}\n";
        echo "📊 Invoice: {$invoice->invoice_number}\n";
        echo "💰 Account Payable: {$accountPayable->total} IDR\n";
        echo "📈 Stock Movement: {$stockMovement->quantity} units\n";
        echo "📋 Biaya Items Copied: {$receiptBiayas->count()} items\n";
    }
}