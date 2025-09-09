#!/usr/bin/env php
<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\CustomerReceipt;

echo "Current CustomerReceipt count: " . CustomerReceipt::count() . "\n";

$latest = CustomerReceipt::latest()->first();
if ($latest) {
    echo "Latest CustomerReceipt:\n";
    echo "  ID: {$latest->id}\n";
    echo "  Customer ID: {$latest->customer_id}\n";
    echo "  Total Payment: {$latest->total_payment}\n";
    echo "  Selected Invoices: " . json_encode($latest->selected_invoices) . "\n";
    echo "  Invoice Receipts: " . json_encode($latest->invoice_receipts) . "\n";
    echo "  Created: {$latest->created_at}\n";
    
    // Get items with explicit query to avoid relation issues
    $items = \App\Models\CustomerReceiptItem::where('customer_receipt_id', $latest->id)->get();
    echo "  Receipt Items: " . $items->count() . "\n";
    foreach ($items as $item) {
        echo "    - Invoice {$item->invoice_id}: Amount {$item->amount}\n";
    }
}
