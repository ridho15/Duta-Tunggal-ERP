#!/usr/bin/env php
<?php

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Customer;
use App\Models\SaleOrder;
use App\Models\Invoice;
use App\Models\AccountReceivable;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

echo "=== CREATING TEST DATA FOR CUSTOMER RECEIPT ===\n";

$customerId = 22;
$customer = Customer::find($customerId);

if (!$customer) {
    echo "Customer $customerId not found!\n";
    exit(1);
}

echo "Customer: {$customer->name} (ID: {$customer->id})\n\n";

// Create multiple Sale Orders for testing
$saleOrdersData = [
    [
        'customer_id' => $customerId,
        'so_number' => 'SO-TEST-001',
        'order_date' => '2025-09-01',
        'delivery_date' => '2025-09-05',
        'status' => 'confirmed',
        'total_amount' => 165000,
        'tipe_pengiriman' => 'Kirim Langsung',
        'created_by' => 1
    ],
    [
        'customer_id' => $customerId,
        'so_number' => 'SO-TEST-002',
        'order_date' => '2025-09-03',
        'delivery_date' => '2025-09-07',
        'status' => 'received',
        'total_amount' => 308000,
        'tipe_pengiriman' => 'Kirim Langsung',
        'created_by' => 1
    ],
    [
        'customer_id' => $customerId,
        'so_number' => 'SO-TEST-003',
        'order_date' => '2025-09-05',
        'delivery_date' => '2025-09-10',
        'status' => 'completed',
        'total_amount' => 462000,
        'tipe_pengiriman' => 'Ambil Sendiri',
        'created_by' => 1
    ]
];

$createdSaleOrders = [];

foreach ($saleOrdersData as $index => $soData) {
    echo "Creating Sale Order " . ($index + 1) . "...\n";
    
    $saleOrder = SaleOrder::create($soData);
    $createdSaleOrders[] = $saleOrder;
    
    echo "  - Sale Order ID: {$saleOrder->id}\n";
    echo "  - SO Number: {$saleOrder->so_number}\n";
    echo "  - Total: Rp " . number_format($saleOrder->total_amount, 0, ',', '.') . "\n";
    echo "  - Status: {$saleOrder->status}\n\n";
}

// Create Invoices for each Sale Order
$invoiceNumber = 1;
foreach ($createdSaleOrders as $index => $saleOrder) {
    echo "Creating Invoice for Sale Order {$saleOrder->id}...\n";
    
    $invoiceData = [
        'invoice_number' => 'INV-TEST-' . str_pad($invoiceNumber, 3, '0', STR_PAD_LEFT),
        'invoice_date' => Carbon::parse($saleOrder->order_date)->addDays(1)->format('Y-m-d'),
        'due_date' => Carbon::parse($saleOrder->order_date)->addDays(30)->format('Y-m-d'),
        'from_model_type' => 'App\\Models\\SaleOrder',
        'from_model_id' => $saleOrder->id,
        'sub_total' => $saleOrder->total_amount * 0.9, // Assume 10% tax
        'tax' => $saleOrder->total_amount * 0.1,
        'total' => $saleOrder->total_amount,
        'status' => 'sent',
        'notes' => 'Invoice untuk testing Customer Receipt'
    ];
    
    $invoice = Invoice::create($invoiceData);
    
    echo "  - Invoice ID: {$invoice->id}\n";
    echo "  - Invoice Number: {$invoice->invoice_number}\n";
    echo "  - Total: Rp " . number_format($invoice->total, 0, ',', '.') . "\n";
    
    // Create Account Receivable for this invoice
    $accountReceivableData = [
        'invoice_id' => $invoice->id,
        'customer_id' => $customerId,
        'total' => $invoice->total,
        'paid' => 0,
        'remaining' => $invoice->total, // Full amount still outstanding
        'status' => 'Belum Lunas'
    ];
    
    $accountReceivable = AccountReceivable::create($accountReceivableData);
    
    echo "  - Account Receivable ID: {$accountReceivable->id}\n";
    echo "  - Outstanding Amount: Rp " . number_format($accountReceivable->remaining, 0, ',', '.') . "\n\n";
    
    $invoiceNumber++;
}

echo "=== TEST DATA CREATION COMPLETE ===\n";
echo "Created:\n";
echo "- " . count($createdSaleOrders) . " Sale Orders\n";
echo "- " . count($createdSaleOrders) . " Invoices\n";
echo "- " . count($createdSaleOrders) . " Account Receivables\n\n";

// Show summary
echo "Summary for Customer {$customer->name}:\n";
$totalOutstanding = AccountReceivable::where('customer_id', $customerId)
    ->where('remaining', '>', 0)
    ->sum('remaining');
    
echo "Total Outstanding Amount: Rp " . number_format($totalOutstanding, 0, ',', '.') . "\n";

$availableInvoices = DB::table('invoices')
    ->join('sale_orders', function($join) use ($customerId) {
        $join->on('invoices.from_model_id', '=', 'sale_orders.id')
             ->where('sale_orders.customer_id', $customerId)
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

echo "Available invoices for Customer Receipt: " . $availableInvoices->count() . "\n";
foreach ($availableInvoices as $invoice) {
    $ar = AccountReceivable::where('invoice_id', $invoice->id)->where('remaining', '>', 0)->first();
    echo "  - {$invoice->invoice_number}: Rp " . number_format($ar->remaining ?? 0, 0, ',', '.') . "\n";
}

echo "\nNow you can test Customer Receipt with multiple invoice selection!\n";
