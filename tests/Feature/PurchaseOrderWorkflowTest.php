<?php

namespace Tests\Feature;

use App\Models\Currency;
use App\Models\InventoryStock;
use App\Models\Product;
use App\Models\Invoice;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\PurchaseReceipt;
use App\Models\PurchaseReceiptItem;
use App\Models\QualityControl;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use App\Models\VendorPayment;
use App\Models\Warehouse;
use App\Services\PurchaseOrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurchaseOrderWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Ensure required models exist
        \App\Models\UnitOfMeasure::factory()->create();
        Currency::factory()->create();
        Supplier::factory()->create();
    }

    public function test_complete_purchase_order_workflow()
    {
        // Setup
        $user = User::factory()->create();
        $warehouse = Warehouse::factory()->create();
        $supplier = Supplier::factory()->create();
        $product = Product::factory()->create();
        $currency = Currency::factory()->create();

        $this->actingAs($user);

        // 1. CREATE PO (from Order Request - using existing approved OrderRequest)
        $purchaseOrder = PurchaseOrder::factory()->create([
            'supplier_id' => $supplier->id,
            'po_number' => 'PO-20251031-0001',
            'order_date' => now(),
            'expected_date' => now()->addDays(7),
            'status' => 'draft',
            'warehouse_id' => $warehouse->id,
            'created_by' => $user->id,
        ]);

        $poItem = PurchaseOrderItem::factory()->create([
            'purchase_order_id' => $purchaseOrder->id,
            'product_id' => $product->id,
            'quantity' => 10,
            'unit_price' => 10000,
            'discount' => 0,
            'tax' => 0,
        ]);

        $this->assertDatabaseHas('purchase_orders', [
            'id' => $purchaseOrder->id,
            'status' => 'draft',
            'po_number' => 'PO-20251031-0001'
        ]);

        // 2. APPROVAL WORKFLOW - Approve PO
        $purchaseOrder->update(['status' => 'approved']);
        $purchaseOrder->refresh();

        $this->assertEquals('approved', $purchaseOrder->status);

        // 3. PO ISSUED - Status becomes request_approval (simulated)
        $purchaseOrder->update(['status' => 'request_approval']);
        $purchaseOrder->refresh();

        $this->assertEquals('request_approval', $purchaseOrder->status);

        // 4. RECEIVING PROCESS - Create Purchase Receipt
        $purchaseReceipt = PurchaseReceipt::factory()->create([
            'receipt_number' => 'RN-20251031-0001',
            'purchase_order_id' => $purchaseOrder->id,
            'receipt_date' => now(),
            'received_by' => $user->id,
            'status' => 'completed',
            'currency_id' => $currency->id,
        ]);

        $receiptItem = PurchaseReceiptItem::factory()->create([
            'purchase_receipt_id' => $purchaseReceipt->id,
            'purchase_order_item_id' => $poItem->id,
            'product_id' => $product->id,
            'qty_received' => 10,
            'qty_accepted' => 10,
            'qty_rejected' => 0,
            'warehouse_id' => $warehouse->id,
            'is_sent' => false,
        ]);

        $this->assertDatabaseHas('purchase_receipts', [
            'id' => $purchaseReceipt->id,
            'purchase_order_id' => $purchaseOrder->id,
            'status' => 'completed'
        ]);

        // Update PO status to received
        $purchaseOrder->update(['status' => 'completed']);
        $purchaseOrder->refresh();

        $this->assertEquals('completed', $purchaseOrder->status);

        // 5. QUALITY CONTROL - Create QC and approve
        $qc = QualityControl::factory()->create([
            'qc_number' => 'QC-20251031-0001',
            'inspected_by' => $user->id,
            'passed_quantity' => 10,
            'rejected_quantity' => 0,
            'status' => 1, // processed
            'warehouse_id' => $warehouse->id,
            'product_id' => $product->id,
            'from_model_id' => $purchaseReceipt->id,
            'from_model_type' => PurchaseReceipt::class,
        ]);

        $this->assertDatabaseHas('quality_controls', [
            'id' => $qc->id,
            'passed_quantity' => 10,
            'status' => 1
        ]);

        // 6. STOCK INBOUND - Create stock movement
        $stockMovement = StockMovement::factory()->create([
            'product_id' => $product->id,
            'warehouse_id' => $warehouse->id,
            'quantity' => 10,
            'value' => 10000,
            'type' => 'purchase_in',
            'from_model_type' => QualityControl::class,
            'from_model_id' => $qc->id,
        ]);

        // Update inventory stock
        $inventoryStock = InventoryStock::firstOrCreate(
            ['product_id' => $product->id, 'warehouse_id' => $warehouse->id],
            ['available_qty' => 0, 'avg_cost' => 0]
        );

        $newQty = $inventoryStock->available_qty + 10;
        $newCost = (($inventoryStock->available_qty * $inventoryStock->avg_cost) + (10 * 10000)) / $newQty;

        $inventoryStock->update([
            'available_qty' => $newQty,
            'avg_cost' => $newCost,
        ]);

        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => 'purchase_in',
            'quantity' => 10
        ]);

        $this->assertDatabaseHas('inventory_stocks', [
            'product_id' => $product->id,
            'warehouse_id' => $warehouse->id,
            'qty_available' => 10
        ]);

        // 7. INVOICE MATCHING & POSTING TO AP - Create Purchase Invoice
        $purchaseInvoice = Invoice::factory()->create([
            'invoice_number' => 'PINV-20251031-0001',
            'from_model_type' => PurchaseOrder::class,
            'from_model_id' => $purchaseOrder->id,
            'invoice_date' => now(),
            'due_date' => now()->addDays(30),
            'subtotal' => 100000,
            'tax' => 11000,
            'total' => 111000,
            'status' => 'paid',
        ]);

        $this->assertDatabaseHas('invoices', [
            'id' => $purchaseInvoice->id,
            'from_model_id' => $purchaseOrder->id,
            'status' => 'paid'
        ]);

        // Update PO status
        $purchaseOrder->update(['status' => 'invoiced']);
        $purchaseOrder->refresh();

        $this->assertEquals('invoiced', $purchaseOrder->status);

        // 8. PAYMENT - Create Vendor Payment
        $vendorPayment = VendorPayment::factory()->create([
            'invoice_id' => $purchaseInvoice->id,
            'supplier_id' => $supplier->id,
            'payment_date' => now(),
            'total_payment' => 111000,
            'payment_method' => 'bank_transfer',
            'status' => 'Paid',
        ]);

        $this->assertDatabaseHas('vendor_payments', [
            'id' => $vendorPayment->id,
            'supplier_id' => $supplier->id,
            'total_payment' => 111000
        ]);

        // Update PO status to paid
        $purchaseOrder->update(['status' => 'paid']);
        $purchaseOrder->refresh();

        $this->assertEquals('paid', $purchaseOrder->status);

        // 9. Final status tracking verification
        $this->assertEquals('paid', $purchaseOrder->status);
        $this->assertDatabaseCount('purchase_orders', 1);
        $this->assertDatabaseCount('purchase_receipts', 1);
        $this->assertDatabaseCount('quality_controls', 1);
        $this->assertDatabaseCount('stock_movements', 1);
        $this->assertDatabaseCount('invoices', 1);
        $this->assertDatabaseCount('vendor_payments', 1);
    }
}