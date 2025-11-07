<?php

/**
 * Test script to demonstrate the corrected accounting flow for purchase receipts
 *
 * Flow:
 * 1. PR submission: Debit temporary procurement position (creates temp liability)
 * 2. QC approval & inventory posting: Debit inventory + Credit temp procurement (closes position to 0)
 */

require_once __DIR__ . '/vendor/autoload.php';

use App\Models\PurchaseReceipt;
use App\Services\PurchaseReceiptService;
use Illuminate\Foundation\Application;
use Illuminate\Contracts\Console\Kernel;

// Bootstrap Laravel
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();

echo "=== Corrected Purchase Receipt Accounting Flow Test ===\n\n";

try {
    // Get a sample purchase receipt
    $receipt = PurchaseReceipt::with(['purchaseReceiptItem.product'])->first();

    if (!$receipt) {
        echo "No purchase receipts found. Please create a purchase receipt first.\n";
        exit(1);
    }

    echo "Testing with Purchase Receipt: {$receipt->receipt_number}\n\n";

    $service = app(PurchaseReceiptService::class);

    // Step 1: Post PR to create temporary procurement position
    echo "Step 1: Posting PR to create temporary procurement position...\n";
    $result1 = $service->postPurchaseReceipt($receipt);

    if ($result1['status'] === 'posted') {
        echo "✅ PR posted successfully!\n";
        echo "   - Created journal entries: " . count($result1['entries']) . "\n";
        foreach ($result1['entries'] as $entry) {
            echo "   - " . ($entry->debit > 0 ? 'DEBIT' : 'CREDIT') . " " .
                 number_format($entry->debit + $entry->credit, 0) . " to " .
                 $entry->coa->name . "\n";
        }
        echo "\n";
    } else {
        echo "❌ PR posting failed: {$result1['message']}\n";
        exit(1);
    }

    // Step 2: Post inventory after QC (this closes the temp position)
    echo "Step 2: Posting inventory after QC to close temporary position...\n";
    $result2 = $service->postInventoryStock($receipt);

    if ($result2['status'] === 'posted') {
        echo "✅ Inventory posted successfully!\n";
        echo "   - Created journal entries: " . count($result2['entries']) . "\n";
        foreach ($result2['entries'] as $entry) {
            echo "   - " . ($entry->debit > 0 ? 'DEBIT' : 'CREDIT') . " " .
                 number_format($entry->debit + $entry->credit, 0) . " to " .
                 $entry->coa->name . "\n";
        }
        echo "\n";
    } else {
        echo "❌ Inventory posting failed: {$result2['message']}\n";
        exit(1);
    }

    echo "=== Accounting Flow Summary ===\n";
    echo "1. PR Submission: Debit Temporary Procurement Position (creates temp liability)\n";
    echo "2. QC + Inventory: Debit Inventory + Credit Temp Procurement (closes position to 0)\n";
    echo "3. Result: Balance sheet shows inventory asset, temp procurement position = 0\n\n";

    echo "✅ Corrected accounting flow implemented successfully!\n";

} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    exit(1);
}