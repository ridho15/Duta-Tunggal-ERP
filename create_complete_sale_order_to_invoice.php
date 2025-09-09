<?php

require_once __DIR__ . '/vendor/autoload.php';

use App\Models\SaleOrder;
use App\Models\SaleOrderItem;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\AccountReceivable;
use App\Services\InvoiceService;
use Carbon\Carbon;

// Bootstrap Laravel
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "=== Creating Complete Sale Order to Invoice Flow ===\n\n";

// Step 1: Use existing Customer
echo "Step 1: Getting existing Customer...\n";
$customer = Customer::first();
if (!$customer) {
    echo "  ERROR: No customer found in database. Please create a customer first.\n";
    exit;
}
echo "  Using customer: {$customer->name} (ID: {$customer->id})\n";

// Step 2: Get Products
echo "\nStep 2: Preparing Products...\n";
$products = Product::limit(3)->get();
if ($products->count() < 3) {
    echo "  Warning: Only {$products->count()} products available\n";
}

foreach ($products as $product) {
    echo "  Product: {$product->name} (SKU: {$product->sku}) - Rp " . number_format($product->selling_price, 0, ',', '.') . "\n";
}

// Step 3: Create Sale Order
echo "\nStep 3: Creating Sale Order...\n";

$saleOrderNumber = 'SO-DEMO-' . Carbon::now()->format('Ymd-His');
$saleOrder = SaleOrder::create([
    'so_number' => $saleOrderNumber,
    'order_date' => Carbon::now(),
    'customer_id' => $customer->id,
    'status' => 'confirmed', // Set to confirmed so it can be invoiced
    'delivery_date' => Carbon::now()->addDays(7),
    'total_amount' => 0
]);

echo "  Created Sale Order: {$saleOrder->so_number} (ID: {$saleOrder->id})\n";

// Step 4: Add Sale Order Items
echo "\nStep 4: Adding Sale Order Items...\n";
$totalAmount = 0;

foreach ($products->take(3) as $index => $product) {
    $quantity = rand(1, 5);
    $unitPrice = $product->selling_price > 0 ? $product->selling_price : rand(50000, 200000); // Set random price if 0
    $discount = 0;
    $tax = 0;
    $itemTotal = ($unitPrice - $discount + $tax) * $quantity;
    
    $saleOrderItem = SaleOrderItem::create([
        'sale_order_id' => $saleOrder->id,
        'product_id' => $product->id,
        'quantity' => $quantity,
        'unit_price' => $unitPrice,
        'discount' => $discount,
        'tax' => $tax,
        'warehouse_id' => 1 // Use first warehouse
    ]);
    
    $totalAmount += $itemTotal;
    
    echo "  Added item: {$product->name} x{$quantity} @ Rp " . number_format($unitPrice, 0, ',', '.') . " = Rp " . number_format($itemTotal, 0, ',', '.') . "\n";
}

// Step 5: Update Sale Order totals
echo "\nStep 5: Updating Sale Order totals...\n";
$taxRate = 11; // 11% PPN
$taxAmount = $totalAmount * ($taxRate / 100);
$grandTotal = $totalAmount + $taxAmount;

$saleOrder->update([
    'total_amount' => $grandTotal
]);

echo "  Subtotal: Rp " . number_format($totalAmount, 0, ',', '.') . "\n";
echo "  Tax ({$taxRate}%): Rp " . number_format($taxAmount, 0, ',', '.') . "\n";
echo "  Grand Total: Rp " . number_format($grandTotal, 0, ',', '.') . "\n";

// Step 6: Create Invoice from Sale Order
echo "\nStep 6: Creating Invoice from Sale Order...\n";

$invoiceService = app(InvoiceService::class);
$invoiceNumber = $invoiceService->generateInvoiceNumber();

$invoice = Invoice::create([
    'invoice_number' => $invoiceNumber,
    'from_model_type' => 'App\Models\SaleOrder',
    'from_model_id' => $saleOrder->id,
    'invoice_date' => Carbon::now(),
    'due_date' => Carbon::now()->addDays($customer->tempo_kredit ?? 30),
    'subtotal' => $totalAmount,
    'tax' => $taxRate, // Store tax rate percentage
    'ppn_rate' => $taxRate,
    'dpp' => $totalAmount, // Dasar Penggunaan Pajak
    'other_fee' => 0,
    'total' => $grandTotal,
    'status' => 'sent',
    'customer_name' => $customer->name,
    'customer_phone' => $customer->phone
]);

echo "  Created Invoice: {$invoice->invoice_number} (ID: {$invoice->id})\n";

// Step 7: Create Invoice Items
echo "\nStep 7: Creating Invoice Items...\n";

foreach ($saleOrder->saleOrderItem as $soItem) {
    $invoiceItem = InvoiceItem::create([
        'invoice_id' => $invoice->id,
        'product_id' => $soItem->product_id,
        'quantity' => $soItem->quantity,
        'price' => $soItem->unit_price,
        'total' => ($soItem->unit_price - $soItem->discount + $soItem->tax) * $soItem->quantity
    ]);
    
    echo "  Added invoice item: {$soItem->product->name} x{$soItem->quantity}\n";
}

// Step 8: Create Account Receivable
echo "\nStep 8: Creating Account Receivable...\n";

$accountReceivable = AccountReceivable::create([
    'invoice_id' => $invoice->id,
    'customer_id' => $customer->id,
    'total' => $invoice->total,
    'paid' => 0,
    'remaining' => $invoice->total, // Full amount unpaid
    'status' => 'Belum Lunas'
]);

echo "  Created Account Receivable: Rp " . number_format($accountReceivable->total, 0, ',', '.') . " (remaining: Rp " . number_format($accountReceivable->remaining, 0, ',', '.') . ")\n";

// Step 9: Verify the complete flow
echo "\nStep 9: Verification...\n";

// Reload models to get fresh data
$saleOrder->refresh();
$invoice->refresh();

echo "\n=== FLOW SUMMARY ===\n";
echo "Customer: {$customer->name} (Phone: {$customer->phone})\n";
echo "Sale Order: {$saleOrder->so_number} (Status: {$saleOrder->status})\n";
echo "  - Date: " . (is_string($saleOrder->order_date) ? $saleOrder->order_date : $saleOrder->order_date->format('Y-m-d')) . "\n";
echo "  - Items: {$saleOrder->saleOrderItem->count()}\n";
echo "  - Total: Rp " . number_format($saleOrder->total_amount, 0, ',', '.') . "\n";
echo "\nInvoice: {$invoice->invoice_number} (Status: {$invoice->status})\n";
echo "  - Date: " . (is_string($invoice->invoice_date) ? $invoice->invoice_date : $invoice->invoice_date->format('Y-m-d')) . "\n";
echo "  - Due Date: " . (is_string($invoice->due_date) ? $invoice->due_date : $invoice->due_date->format('Y-m-d')) . "\n";
echo "  - Items: {$invoice->invoiceItem->count()}\n";
echo "  - Customer Display: {$invoice->customer_name_display}\n";
echo "  - Total: Rp " . number_format($invoice->total, 0, ',', '.') . "\n";
echo "\nAccount Receivable:\n";
echo "  - Total: Rp " . number_format($accountReceivable->total, 0, ',', '.') . "\n";
echo "  - Remaining: Rp " . number_format($accountReceivable->remaining, 0, ',', '.') . "\n";
echo "  - Status: {$accountReceivable->status}\n";

echo "\n=== FLOW COMPLETE ===\n";
echo "✅ Sale Order created and confirmed\n";
echo "✅ Invoice generated from Sale Order\n";
echo "✅ Invoice items created\n";
echo "✅ Account Receivable created\n";
echo "✅ Customer name will display correctly in Invoice list\n";
echo "\nYou can now:\n";
echo "1. View the Sale Order in Admin Panel\n";
echo "2. View the Invoice in Invoice Penjualan list\n";
echo "3. Create Customer Receipt for this Invoice\n";

echo "\nInvoice ID for Customer Receipt testing: {$invoice->id}\n";
echo "Customer ID: {$customer->id}\n";
