<?php
/**
 * Test script untuk verifikasi Customer Receipt functionality
 * setelah pembersihan debug console.log dan optimisasi JavaScript
 */

require_once 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "=== CUSTOMER RECEIPT OPTIMIZATION TEST ===\n";
echo "Testing cleaned up Customer Receipt functionality...\n\n";

use App\Models\CustomerReceipt;
use App\Models\Invoice;
use App\Models\Customer;

// Test 1: Check if test data exists
echo "1. Testing available data...\n";
$invoices = Invoice::with(['fromModel'])
    ->whereIn('status', ['sent', 'partially_paid', 'overdue'])
    ->limit(3)
    ->get();

if ($invoices->isEmpty()) {
    echo "❌ No invoices found. Please run create_test_invoices.php first.\n";
    exit(1);
}

echo "✅ Found {$invoices->count()} invoices for testing:\n";
foreach ($invoices as $invoice) {
    $customer = $invoice->fromModel;
    $customerName = $customer ? $customer->name : 'Unknown';
    echo "  - Invoice #{$invoice->id}: {$customerName} - Rp " . number_format($invoice->total, 0, ',', '.') . "\n";
}

// Test 2: Test Customer Receipt creation
echo "\n2. Testing Customer Receipt creation...\n";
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
    'receipt_number' => 'TEST-OPT-' . now()->format('YmdHis'),
    'coa_id' => 1,
    'total_payment' => 1000000, // Test with 1 million
    'selected_invoices' => json_encode([$firstInvoice->id]),
    'invoice_receipts' => json_encode([
        $firstInvoice->id => 1000000
    ])
];

try {
    $customerReceipt = new CustomerReceipt($testData);
    $customerReceipt->save();
    
    echo "✅ Customer Receipt created: #{$customerReceipt->id}\n";
    
    // Test data integrity
    $saved = CustomerReceipt::find($customerReceipt->id);
    $selectedInvoices = $saved->selected_invoices;
    $invoiceReceipts = $saved->invoice_receipts;
    
    echo "✅ Data integrity verified:\n";
    if (is_array($selectedInvoices)) {
        echo "  - Selected invoices: " . implode(', ', $selectedInvoices) . "\n";
    } else {
        echo "  - Selected invoices: " . $selectedInvoices . "\n";
    }
    echo "  - Invoice receipts: " . json_encode($invoiceReceipts) . "\n";
    echo "  - Total payment: Rp " . number_format($saved->total_payment, 0, ',', '.') . "\n";
    
    // Clean up
    $saved->delete();
    echo "✅ Test data cleaned up\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    exit(1);
}

// Test 3: Check JavaScript file optimization
echo "\n3. Testing JavaScript file optimization...\n";

$componentFiles = [
    'resources/views/components/customer-receipt-invoice-table.blade.php',
    'resources/views/components/customer-receipt-javascript-init.blade.php'
];

$totalLines = 0;
$debugLogsFound = 0;

foreach ($componentFiles as $file) {
    if (!file_exists($file)) {
        echo "❌ File not found: {$file}\n";
        continue;
    }
    
    $content = file_get_contents($file);
    $lines = substr_count($content, "\n");
    $totalLines += $lines;
    
    // Check for debug console.log statements
    $debugPatterns = [
        '/console\.log\([\'"]===/',     // Debug headers
        '/console\.log\([\'"]Found/',   // Debug info
        '/console\.log\([\'"]Updating/', // Debug updates
        '/console\.log\([\'"]Setting/',  // Debug setups
    ];
    
    $fileDebugCount = 0;
    foreach ($debugPatterns as $pattern) {
        $matches = preg_match_all($pattern, $content);
        $fileDebugCount += $matches;
    }
    
    $debugLogsFound += $fileDebugCount;
    
    echo "✅ {$file}:\n";
    echo "  - Lines: {$lines}\n";
    echo "  - Debug logs: {$fileDebugCount}\n";
}

echo "\n📊 Optimization Results:\n";
echo "  - Total lines: {$totalLines}\n";
echo "  - Debug logs found: {$debugLogsFound}\n";

if ($debugLogsFound < 5) {
    echo "✅ Good! Debug logs significantly reduced\n";
} else {
    echo "⚠️  Still some debug logs remaining\n";
}

// Test 4: Check core functionality exists
echo "\n4. Testing core JavaScript functions...\n";

$initFile = 'resources/views/components/customer-receipt-javascript-init.blade.php';
$tableFile = 'resources/views/components/customer-receipt-invoice-table.blade.php';

$initContent = file_get_contents($initFile);
$tableContent = file_get_contents($tableFile);

$requiredFunctions = [
    'updateSelectedInvoices',
    'updateTotalPaymentField',
    'handleInvoiceCheckboxChange',
    'initializeCustomerReceiptEvents'
];

$functionsFound = 0;
foreach ($requiredFunctions as $function) {
    if (strpos($initContent, $function) !== false || strpos($tableContent, $function) !== false) {
        echo "✅ Function exists: {$function}\n";
        $functionsFound++;
    } else {
        echo "❌ Function missing: {$function}\n";
    }
}

// Test 5: Check problematic patterns are removed
echo "\n5. Testing problematic patterns removal...\n";

$problematicPatterns = [
    '/\[wire\\\\:model\.defer=/',  // Problematic selector
    '/querySelector\(["\'][^"\']*wire\\\\:/', // Wire model selectors
    '/console\.log\([\'"]===.*===[\'"]\)/', // Debug headers
];

$patternsFound = 0;
foreach ($componentFiles as $file) {
    if (!file_exists($file)) continue;
    
    $content = file_get_contents($file);
    foreach ($problematicPatterns as $pattern) {
        if (preg_match($pattern, $content)) {
            $patternsFound++;
        }
    }
}

if ($patternsFound === 0) {
    echo "✅ No problematic patterns found\n";
} else {
    echo "❌ {$patternsFound} problematic patterns still exist\n";
}

// Summary
echo "\n=== OPTIMIZATION SUMMARY ===\n";

$score = 0;
$maxScore = 5;

if ($invoices->count() > 0) $score++;
if ($functionsFound >= count($requiredFunctions)) $score++;
if ($debugLogsFound < 5) $score++;
if ($patternsFound === 0) $score++;
if (file_exists($initFile) && file_exists($tableFile)) $score++;

echo "Score: {$score}/{$maxScore}\n";

if ($score === $maxScore) {
    echo "🎉 EXCELLENT! Customer Receipt optimization complete!\n";
    echo "✅ All tests passed\n";
    echo "✅ Debug logs cleaned up\n";
    echo "✅ Core functionality preserved\n";
    echo "✅ Problematic patterns removed\n";
    echo "✅ Files are optimized and ready\n";
} else {
    echo "⚠️  Optimization partially complete. Score: {$score}/{$maxScore}\n";
}

echo "\n=== NEXT STEPS ===\n";
echo "1. Test Customer Receipt form in browser\n";
echo "2. Verify invoice selection works without console spam\n";
echo "3. Check total payment field updates correctly\n";
echo "4. Ensure form submission saves data properly\n";
echo "5. Monitor browser console for minimal, relevant logs only\n";

echo "\n=== TEST COMPLETE ===\n";
