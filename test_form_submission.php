#!/usr/bin/env php
<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\CustomerReceipt;
use App\Models\Customer;
use App\Models\Invoice;
use Illuminate\Support\Facades\DB;

echo "=== TESTING FORM SUBMISSION DEBUGGING ===\n";

// Monitor database for new CustomerReceipt creation
echo "Current CustomerReceipt count: " . CustomerReceipt::count() . "\n";

// Get customer data
$customer = Customer::find(22);
if (!$customer) {
    echo "Customer 22 not found!\n";
    exit(1);
}

echo "Customer: {$customer->name} (ID: {$customer->id})\n";

// Get available invoices
$invoices = DB::table('invoices')
    ->join('sale_orders', function($join) {
        $join->on('invoices.from_model_id', '=', 'sale_orders.id')
             ->where('sale_orders.customer_id', 22)
             ->whereIn('sale_orders.status', ['confirmed', 'received', 'completed'])
             ->whereNull('sale_orders.deleted_at');
    })
    ->where('invoices.from_model_type', 'App\\Models\\SaleOrder')
    ->whereExists(function($query) {
        $query->select(DB::raw(1))
              ->from('account_receivables')
              ->whereRaw('invoices.id = account_receivables.invoice_id')
              ->where('remaining', '>', 0)
              ->whereNull('account_receivables.deleted_at');
    })
    ->whereNull('invoices.deleted_at')
    ->select('invoices.*')
    ->distinct()
    ->get();

echo "Available invoices: " . $invoices->count() . "\n";
foreach ($invoices as $invoice) {
    echo "  - Invoice {$invoice->id}: {$invoice->invoice_number}\n";
}

echo "\n=== WAITING FOR FORM SUBMISSION ===\n";
echo "Please submit the form in the browser, then press ENTER to check results...\n";
$handle = fopen("php://stdin", "r");
$line = fgets($handle);
fclose($handle);

// Check for new records
$newCount = CustomerReceipt::count();
echo "New CustomerReceipt count: $newCount\n";

if ($newCount > 0) {
    $latest = CustomerReceipt::latest()->first();
    echo "Latest CustomerReceipt:\n";
    echo "  ID: {$latest->id}\n";
    echo "  Receipt Number: {$latest->receipt_number}\n";
    echo "  Customer ID: {$latest->customer_id}\n";
    echo "  Total Payment: {$latest->total_payment}\n";
    echo "  Selected Invoices: " . json_encode($latest->selected_invoices) . "\n";
    echo "  Invoice Receipts: " . json_encode($latest->invoice_receipts) . "\n";
    echo "  Created: {$latest->created_at}\n";
    
    // Check receipt items
    $items = $latest->customerReceiptItems ?? collect();
    echo "  Receipt Items: " . $items->count() . "\n";
    foreach ($items as $item) {
        echo "    - Invoice {$item->invoice_id}: Amount {$item->amount}\n";
    }
}

echo "\n=== CHECKING LOGS ===\n";
$logFile = 'storage/logs/laravel.log';
if (file_exists($logFile)) {
    $logContent = file_get_contents($logFile);
    $lines = explode("\n", $logContent);
    $recentLines = array_slice($lines, -20); // Get last 20 lines
    
    foreach ($recentLines as $line) {
        if (!empty(trim($line))) {
            echo $line . "\n";
        }
    }
}
