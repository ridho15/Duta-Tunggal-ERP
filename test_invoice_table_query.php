<?php

require_once __DIR__ . '/vendor/autoload.php';

use App\Models\Invoice;
use Illuminate\Database\Eloquent\Builder;

// Bootstrap Laravel
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "=== Testing Invoice Table Query with Eager Loading ===\n\n";

// Simulate the exact query used in InvoiceResource table
$query = Invoice::query()->with(['fromModel']);

// Get some invoices to test
$invoices = $query->limit(5)->get();

echo "Found " . $invoices->count() . " invoices\n\n";

foreach ($invoices as $invoice) {
    echo "Invoice: {$invoice->invoice_number}\n";
    echo "  from_model_type: {$invoice->from_model_type}\n";
    echo "  customer_name (field): " . ($invoice->customer_name ?? 'NULL') . "\n";
    echo "  customer_name_display (accessor): {$invoice->customer_name_display}\n";
    
    // Check if relationships are loaded
    if ($invoice->relationLoaded('fromModel')) {
        echo "  fromModel loaded: YES\n";
        if ($invoice->fromModel) {
            if ($invoice->from_model_type == 'App\\Models\\SaleOrder' && $invoice->fromModel->relationLoaded('customer')) {
                echo "  customer loaded: YES\n";
                $customer = $invoice->fromModel->customer;
                echo "  customer name: " . ($customer ? $customer->name : 'NULL') . "\n";
            } elseif ($invoice->from_model_type == 'App\\Models\\PurchaseOrder' && $invoice->fromModel->relationLoaded('supplier')) {
                echo "  supplier loaded: YES\n";
                $supplier = $invoice->fromModel->supplier;
                echo "  supplier name: " . ($supplier ? $supplier->name : 'NULL') . "\n";
            } else {
                echo "  customer/supplier loaded: NO\n";
            }
        }
    } else {
        echo "  fromModel loaded: NO\n";
    }
    echo "\n";
}

echo "=== Test Complete ===\n";
