<?php

require __DIR__ . '/bootstrap/app.php';

$app = \Illuminate\Foundation\Application::getInstance();
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Invoice;
use App\Models\Customer;

// Test untuk Customer Testing 1
$customerId = 22;

echo "Testing invoice query for Customer ID: $customerId\n";

// Check if customer exists
$customer = Customer::find($customerId);
if (!$customer) {
    echo "Customer not found!\n";
    exit;
}
echo "Customer found: {$customer->name}\n";

// Test invoice query
$invoices = Invoice::where('from_model_type', 'App\Models\SaleOrder')
    ->whereHas('fromModel', function($query) use ($customerId) {
        $query->where('customer_id', $customerId)
              ->where('transaction_type', 'penjualan');
    })
    ->whereHas('accountReceivable', function ($query) {
        $query->where('remaining', '>', 0);
    })
    ->with(['accountReceivable', 'fromModel'])
    ->get();

echo "Found " . $invoices->count() . " invoices for customer $customerId\n";

foreach($invoices as $invoice) {
    echo "Invoice: {$invoice->invoice_number} - Total: {$invoice->total} - Remaining: {$invoice->accountReceivable->remaining}\n";
    echo "  From Model: " . get_class($invoice->fromModel) . " ID: {$invoice->fromModel->id}\n";
}

if ($invoices->isEmpty()) {
    echo "\nDebugging - checking individual parts:\n";
    
    // Check invoices from SaleOrder
    $invoicesFromSO = Invoice::where('from_model_type', 'App\Models\SaleOrder')->get();
    echo "Total invoices from SaleOrder: " . $invoicesFromSO->count() . "\n";
    
    // Check invoices with account receivable remaining > 0
    $invoicesWithRemaining = Invoice::whereHas('accountReceivable', function ($query) {
        $query->where('remaining', '>', 0);
    })->get();
    echo "Total invoices with remaining > 0: " . $invoicesWithRemaining->count() . "\n";
    
    // Check sale orders for this customer
    $saleOrders = \App\Models\SaleOrder::where('customer_id', $customerId)
                      ->where('transaction_type', 'penjualan')
                      ->get();
    echo "Sale orders for customer: " . $saleOrders->count() . "\n";
    
    if ($saleOrders->isNotEmpty()) {
        foreach($saleOrders as $so) {
            echo "  SO ID: {$so->id} - Type: {$so->transaction_type}\n";
            
            // Check if this SO has invoice
            $invoiceFromThisSO = Invoice::where('from_model_type', 'App\Models\SaleOrder')
                                      ->where('from_model_id', $so->id)
                                      ->first();
            if ($invoiceFromThisSO) {
                echo "    Invoice: {$invoiceFromThisSO->invoice_number}\n";
                $ar = $invoiceFromThisSO->accountReceivable;
                if ($ar) {
                    echo "    Account Receivable - Remaining: {$ar->remaining}\n";
                } else {
                    echo "    No Account Receivable found\n";
                }
            } else {
                echo "    No invoice found for this SO\n";
            }
        }
    }
}
