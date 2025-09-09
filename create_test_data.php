<?php

use App\Models\Invoice;
use App\Models\AccountReceivable;
use App\Models\AccountPayable;

// Create sales invoice
$invoice1 = Invoice::create([
    'invoice_number' => 'INV-TEST-001',
    'from_model_type' => 'App\\Models\\SaleOrder',
    'from_model_id' => 1,
    'invoice_date' => now()->subDays(10),
    'subtotal' => 5000000,
    'tax' => 0,
    'other_fee' => 0,
    'total' => 5000000,
    'status' => 'sent'
]);

// Create purchase invoice
$invoice2 = Invoice::create([
    'invoice_number' => 'PINV-TEST-001',
    'from_model_type' => 'App\\Models\\PurchaseOrder',
    'from_model_id' => 1,
    'invoice_date' => now()->subDays(5),
    'subtotal' => 8000000,
    'tax' => 0,
    'other_fee' => 0,
    'total' => 8000000,
    'status' => 'sent'
]);

// Create account receivable
$ar = AccountReceivable::create([
    'invoice_id' => $invoice1->id,
    'customer_id' => 1,
    'invoice_number' => 'INV-TEST-001',
    'original_amount' => 5000000,
    'remaining_amount' => 3500000,
    'status' => 'partial'
]);

// Create account payable
$ap = AccountPayable::create([
    'invoice_id' => $invoice2->id,
    'supplier_id' => 1,
    'invoice_number' => 'PINV-TEST-001',
    'original_amount' => 8000000,
    'remaining_amount' => 6400000,
    'status' => 'partial'
]);

echo "Test data created successfully!\n";
echo "Invoice for Customer Receipt: INV-TEST-001 (Rp 5.000.000, remaining: Rp 3.500.000)\n";
echo "Invoice for Vendor Payment: PINV-TEST-001 (Rp 8.000.000, remaining: Rp 6.400.000)\n";
