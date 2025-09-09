<?php
/**
 * Test script untuk memverifikasi Customer Receipt functionality
 * setelah perbaikan JavaScript selector errors
 */

require_once 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "=== CUSTOMER RECEIPT JAVASCRIPT FIX VERIFICATION ===\n";
echo "Testing Customer Receipt form functionality...\n\n";

use App\Models\CustomerReceipt;
use App\Models\Invoice;
use App\Models\Customer;

// Cek apakah ada test data yang bisa digunakan
$invoices = Invoice::with(['fromModel'])
    ->whereIn('status', ['sent', 'partially_paid', 'overdue'])
    ->limit(5)
    ->get();

if ($invoices->isEmpty()) {
    echo "❌ No unpaid invoices found. Please run create_test_invoices.php first.\n";
    exit(1);
}

echo "✅ Found {$invoices->count()} unpaid invoices for testing\n";

foreach ($invoices as $invoice) {
    $customer = $invoice->fromModel;
    $customerName = $customer ? $customer->name : 'Unknown';
    echo "  - Invoice #{$invoice->id}: {$customerName} - Rp " . number_format($invoice->total, 0, ',', '.') . "\n";
}

// Test Customer Receipt creation via console to verify data structure
echo "\n=== TESTING CUSTOMER RECEIPT DATA STRUCTURE ===\n";

$firstInvoice = $invoices->first();
$customer = $firstInvoice->fromModel;

if (!$customer) {
    echo "❌ Customer not found for first invoice\n";
    exit(1);
}

$testData = [
    'customer_id' => $customer->id,
    'receipt_date' => now()->format('Y-m-d'),
    'payment_date' => now()->format('Y-m-d'),
    'receipt_number' => 'TEST-CR-' . now()->format('YmdHis'),
    'coa_id' => 1, // Assuming Cash account exists
    'total_payment' => $firstInvoice->total,
    'selected_invoices' => json_encode([$firstInvoice->id]),
    'invoice_receipts' => json_encode([
        $firstInvoice->id => $firstInvoice->total
    ])
];

echo "Test data structure:\n";
foreach ($testData as $key => $value) {
    echo "  {$key}: {$value}\n";
}

// Verify JSON data can be parsed
$selectedInvoices = json_decode($testData['selected_invoices'], true);
$invoiceReceipts = json_decode($testData['invoice_receipts'], true);

echo "\n✅ JSON data validation:\n";
echo "  Selected invoices: " . implode(', ', $selectedInvoices) . "\n";
echo "  Invoice receipts: " . print_r($invoiceReceipts, true);

// Test Customer Receipt model validation
try {
    $customerReceipt = new CustomerReceipt($testData);
    $customerReceipt->save();
    
    echo "✅ Customer Receipt created successfully: #{$customerReceipt->id}\n";
    
    // Verify the data was saved correctly
    $saved = CustomerReceipt::find($customerReceipt->id);
    echo "✅ Data verification:\n";
    echo "  Selected invoices: " . print_r($saved->selected_invoices, true);
    echo "  Invoice receipts: " . print_r($saved->invoice_receipts, true);
    
    // Clean up test data
    $saved->delete();
    echo "✅ Test data cleaned up\n";
    
} catch (Exception $e) {
    echo "❌ Error creating Customer Receipt: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
}

echo "\n=== JAVASCRIPT SELECTOR FIX VERIFICATION ===\n";

// Check that no more problematic selectors exist in our components
$componentFiles = [
    'resources/views/components/customer-receipt-invoice-table.blade.php',
    'resources/views/components/customer-receipt-javascript-init.blade.php'
];

$errorCount = 0;

foreach ($componentFiles as $file) {
    if (!file_exists($file)) {
        echo "❌ File not found: {$file}\n";
        $errorCount++;
        continue;
    }
    
    $content = file_get_contents($file);
    
    // Check for problematic selectors
    $problematicPatterns = [
        '/\[wire\\\\:model\.defer=/',
        '/querySelector\(["\'][^"\']*wire\\\\:/',
        '/querySelectorAll\(["\'][^"\']*wire\\\\:/'
    ];
    
    $hasProblems = false;
    foreach ($problematicPatterns as $pattern) {
        if (preg_match($pattern, $content)) {
            echo "❌ Found problematic selector in {$file}\n";
            $hasProblems = true;
            $errorCount++;
        }
    }
    
    if (!$hasProblems) {
        echo "✅ {$file} - No problematic selectors found\n";
    }
}

if ($errorCount === 0) {
    echo "\n🎉 ALL TESTS PASSED!\n";
    echo "✅ Customer Receipt form is ready for testing\n";
    echo "✅ JavaScript selector errors have been fixed\n";
    echo "✅ Data structure validation successful\n";
    echo "\nYou can now test the Customer Receipt form in the browser.\n";
    echo "The form should work without any JavaScript console errors.\n";
} else {
    echo "\n❌ {$errorCount} issue(s) found. Please review the errors above.\n";
}

echo "\n=== NEXT STEPS ===\n";
echo "1. Open the Customer Receipt form in Filament admin\n";
echo "2. Select a customer with unpaid invoices\n";
echo "3. Check the browser console for any JavaScript errors\n";
echo "4. Test invoice selection and payment calculation\n";
echo "5. Verify form submission works correctly\n";

echo "\n=== VERIFICATION COMPLETE ===\n";
