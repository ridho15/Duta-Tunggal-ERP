<?php

require_once __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';

echo "=== CUSTOMER RECEIPT CREATE & SAVE PROCESS ANALYSIS ===\n";

// Test 1: Check existing customer receipts
$customerReceipts = App\Models\CustomerReceipt::with(['customerReceiptItem', 'customer'])->take(3)->get();

echo "\n1. EXISTING CUSTOMER RECEIPTS:\n";
foreach ($customerReceipts as $receipt) {
    echo "Receipt ID: {$receipt->id}\n";
    echo "Customer: {$receipt->customer->name}\n";
    echo "Total Payment: Rp " . number_format($receipt->total_payment, 0, ',', '.') . "\n";
    echo "Status: {$receipt->status}\n";
    echo "Items Count: " . $receipt->customerReceiptItem->count() . "\n";
    
    // Check invoice_receipts structure
    echo "Invoice Receipts Data: " . json_encode($receipt->invoice_receipts) . "\n";
    echo "Selected Invoices: " . json_encode($receipt->selected_invoices) . "\n";
    
    echo "Receipt Items:\n";
    foreach ($receipt->customerReceiptItem as $item) {
        echo "- Invoice ID: {$item->invoice_id}, Amount: " . number_format($item->amount, 0) . "\n";
    }
    echo "---\n";
}

// Test 2: Check create process data flow
echo "\n2. CREATE PROCESS ANALYSIS:\n";

$customer = App\Models\Customer::first();
echo "Test Customer: {$customer->name} (ID: {$customer->id})\n";

// Find available invoices
$saleOrders = App\Models\SaleOrder::where('customer_id', $customer->id)->take(2)->get();
$availableInvoices = [];

foreach ($saleOrders as $saleOrder) {
    $invoice = App\Models\Invoice::where('from_model_type', 'App\Models\SaleOrder')
                                ->where('from_model_id', $saleOrder->id)
                                ->first();
    if ($invoice) {
        $availableInvoices[] = $invoice;
        echo "Available Invoice: {$invoice->invoice_number} - Total: " . number_format($invoice->total, 0) . "\n";
        
        // Check account receivable
        $ar = App\Models\AccountReceivable::where('invoice_id', $invoice->id)->first();
        if ($ar) {
            echo "  AR Status: Total: " . number_format($ar->total, 0) . ", Paid: " . number_format($ar->paid, 0) . ", Remaining: " . number_format($ar->remaining, 0) . "\n";
        }
    }
}

// Test 3: Simulate create process
if (!empty($availableInvoices)) {
    echo "\n3. SIMULATING CREATE PROCESS:\n";
    $testInvoice = $availableInvoices[0];
    
    // Simulate form data
    $formData = [
        'customer_id' => $customer->id,
        'invoice_id' => $testInvoice->id,
        'selected_invoices' => [$testInvoice->id],
        'invoice_receipts' => [
            $testInvoice->id => 50000
        ],
        'total_payment' => 50000,
        'payment_date' => now(),
        'payment_method' => 'Cash',
        'status' => 'Draft',
        'notes' => 'Test simulation'
    ];
    
    echo "Form Data Structure:\n";
    echo "- Customer ID: {$formData['customer_id']}\n";
    echo "- Invoice ID: {$formData['invoice_id']}\n";
    echo "- Selected Invoices: " . json_encode($formData['selected_invoices']) . "\n";
    echo "- Invoice Receipts: " . json_encode($formData['invoice_receipts']) . "\n";
    echo "- Total Payment: " . number_format($formData['total_payment'], 0) . "\n";
    
    // Check if this would create properly
    echo "\nWould create CustomerReceiptItem for:\n";
    foreach ($formData['invoice_receipts'] as $invoiceId => $amount) {
        echo "- Invoice {$invoiceId}: Rp " . number_format($amount, 0) . "\n";
    }
}

// Test 4: Check update process issues
echo "\n4. UPDATE PROCESS ANALYSIS:\n";

$existingReceipt = App\Models\CustomerReceipt::with('customerReceiptItem')->first();
if ($existingReceipt) {
    echo "Existing Receipt ID: {$existingReceipt->id}\n";
    echo "Current Items: " . $existingReceipt->customerReceiptItem->count() . "\n";
    echo "Current Total: " . number_format($existingReceipt->total_payment, 0) . "\n";
    echo "Current Status: {$existingReceipt->status}\n";
    
    echo "\nUpdate Process would:\n";
    echo "1. Delete existing items (" . $existingReceipt->customerReceiptItem->count() . " items)\n";
    echo "2. Recreate items based on invoice_receipts data\n";
    echo "3. Observer would update Account Receivables\n";
    
    // Check for potential issues
    if (empty($existingReceipt->invoice_receipts)) {
        echo "⚠️  ISSUE: No invoice_receipts data - fallback to selected_invoices + total_payment\n";
    }
    
    if (empty($existingReceipt->selected_invoices)) {
        echo "⚠️  ISSUE: No selected_invoices data\n";
    }
}

echo "\n=== ANALYSIS COMPLETE ===\n";
