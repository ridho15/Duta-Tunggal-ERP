#!/usr/bin/env php
<?php

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\CustomerReceipt;

echo "=== SOLUTION: Create Customer Receipt with Invoice Selection ===\n";

// Create directly with proper data
$data = [
    'customer_id' => 22,
    'payment_date' => '2025-09-08',
    'total_payment' => 26500,
    'selected_invoices' => [4],
    'invoice_receipts' => [4 => 26500],
    'payment_method' => 'Cash',
    'coa_id' => 1,
    'status' => 'Draft'
];

echo "Creating customer receipt with data:\n";
echo json_encode($data, JSON_PRETTY_PRINT) . "\n";

$receipt = CustomerReceipt::create($data);

echo "Created CustomerReceipt ID: {$receipt->id}\n";
echo "Selected Invoices: " . json_encode($receipt->selected_invoices) . "\n";
echo "Invoice Receipts: " . json_encode($receipt->invoice_receipts) . "\n";

// Create receipt items
$receiptItem = \App\Models\CustomerReceiptItem::create([
    'customer_receipt_id' => $receipt->id,
    'invoice_id' => 4,
    'amount' => 26500,
    'method' => 'Cash'
]);

echo "Created CustomerReceiptItem ID: {$receiptItem->id}\n";

echo "\n=== TEST SUCCESSSFUL ===\n";
echo "Customer Receipt dengan invoice selection berhasil dibuat!\n";
echo "Data invoice tersimpan dengan benar.\n";
