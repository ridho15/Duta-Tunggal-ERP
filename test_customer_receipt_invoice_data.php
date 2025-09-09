<?php

require_once __DIR__ . '/vendor/autoload.php';

use App\Models\Invoice;
use App\Models\Customer;

// Bootstrap Laravel
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "=== Testing Customer Receipt Invoice Data ===\n\n";

// Get customer ID 22 (Customer Testing 1)
$customerId = 22;
$customer = Customer::find($customerId);

if (!$customer) {
    echo "Customer ID $customerId not found!\n";
    exit;
}

echo "Customer: {$customer->name}\n";
echo "Customer Phone: {$customer->phone}\n\n";

// Query invoices that are from SaleOrder for this customer
$invoicesQuery = Invoice::where('invoices.from_model_type', 'App\Models\SaleOrder')
    ->join('sale_orders', function($join) use ($customerId) {
        $join->on('invoices.from_model_id', '=', 'sale_orders.id')
             ->where('sale_orders.customer_id', '=', $customerId)
             ->whereIn('sale_orders.status', ['confirmed', 'received', 'completed'])
             ->whereNull('sale_orders.deleted_at');
    })
    ->whereHas('accountReceivable', function ($query) {
        $query->where('remaining', '>', 0);
    })
    ->select('invoices.*')
    ->distinct();

echo "SQL Query:\n";
echo $invoicesQuery->toSql() . "\n\n";

echo "Query Bindings:\n";
print_r($invoicesQuery->getBindings());
echo "\n";

$invoices = $invoicesQuery->get()->load(['accountReceivable']);

echo "Found " . $invoices->count() . " invoices\n\n";

foreach ($invoices as $invoice) {
    echo "Invoice: {$invoice->invoice_number}\n";
    echo "  Customer Name Display: " . $invoice->customer_name_display . "\n";
    echo "  Customer Phone Display: " . $invoice->customer_phone_display . "\n";
    echo "  Total: Rp " . number_format($invoice->total, 0, ',', '.') . "\n";
    echo "  Account Receivable Remaining: " . ($invoice->accountReceivable ? $invoice->accountReceivable->remaining : 'N/A') . "\n";
    echo "\n";
}

// Simulate the mapping process like in CustomerReceiptResource
echo "=== Mapped Data (like sent to view) ===\n\n";

$mappedInvoices = $invoices->map(function ($invoice) {
    $accountReceivable = $invoice->accountReceivable;
    $remaining = $accountReceivable ? $accountReceivable->remaining : $invoice->total;
    
    return [
        'id' => $invoice->id,
        'invoice_number' => $invoice->invoice_number,
        'customer_name' => $invoice->customer_name_display,
        'total' => $invoice->total,
        'remaining' => $remaining,
        'receipt' => '',
        'balance' => '',
        'payment_balance' => '',
        'adjustment_description' => '',
    ];
});

foreach ($mappedInvoices as $invoice) {
    echo "Invoice: {$invoice['invoice_number']}\n";
    echo "  Customer: {$invoice['customer_name']}\n";
    echo "  Total: Rp " . number_format($invoice['total'], 0, ',', '.') . "\n";
    echo "  Remaining: Rp " . number_format($invoice['remaining'], 0, ',', '.') . "\n";
    echo "\n";
}

echo "=== Test Complete ===\n";
