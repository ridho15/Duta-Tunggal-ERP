<?php
/**
 * Quick syntax check for Customer Receipt JavaScript files
 */

echo "=== CUSTOMER RECEIPT SYNTAX CHECK ===\n";

$files = [
    'resources/views/components/customer-receipt-javascript-init.blade.php',
    'resources/views/components/customer-receipt-invoice-table.blade.php'
];

foreach ($files as $file) {
    echo "\nChecking: $file\n";
    
    if (!file_exists($file)) {
        echo "❌ File not found\n";
        continue;
    }
    
    $content = file_get_contents($file);
    $lines = explode("\n", $content);
    $lineCount = count($lines);
    
    echo "✅ File exists - $lineCount lines\n";
    
    // Check for common syntax issues
    $issues = [];
    
    // Check for unmatched braces
    $openBraces = substr_count($content, '{');
    $closeBraces = substr_count($content, '}');
    if ($openBraces !== $closeBraces) {
        $issues[] = "Unmatched braces: $openBraces open, $closeBraces close";
    }
    
    // Check for unmatched parentheses
    $openParens = substr_count($content, '(');
    $closeParens = substr_count($content, ')');
    if ($openParens !== $closeParens) {
        $issues[] = "Unmatched parentheses: $openParens open, $closeParens close";
    }
    
    // Check for incomplete functions
    if (preg_match('/function\s+\w+\s*\([^)]*\)\s*\{[^}]*$/', $content)) {
        $issues[] = "Possible incomplete function definition";
    }
    
    // Check last 10 lines for syntax issues
    $lastLines = array_slice($lines, -10);
    foreach ($lastLines as $i => $line) {
        $lineNum = $lineCount - 10 + $i + 1;
        $trimmed = trim($line);
        
        // Check for standalone closing braces
        if ($trimmed === '}' && $i > 0) {
            $prevLine = trim($lastLines[$i-1]);
            if ($prevLine === '}' || $prevLine === '});') {
                $issues[] = "Possible extra closing brace at line $lineNum";
            }
        }
    }
    
    if (empty($issues)) {
        echo "✅ No obvious syntax issues found\n";
    } else {
        echo "⚠️  Potential issues found:\n";
        foreach ($issues as $issue) {
            echo "   - $issue\n";
        }
    }
    
    // Show last few lines for manual inspection
    echo "\nLast 5 lines:\n";
    $lastFiveLines = array_slice($lines, -5);
    foreach ($lastFiveLines as $i => $line) {
        $lineNum = $lineCount - 5 + $i + 1;
        echo sprintf("%4d: %s\n", $lineNum, $line);
    }
}

echo "\n=== MANUAL TEST INSTRUCTIONS ===\n";
echo "1. Open Customer Receipt form in browser\n";
echo "2. Open Developer Tools (F12) -> Console\n";
echo "3. Look for these logs on page load:\n";
echo "   🔧 Debug functions available: window.testCustomerReceipt\n";
echo "   === Starting Customer Receipt initialization ===\n";
echo "\n4. Test checkbox manually:\n";
echo "   testCustomerReceipt.showStatus()\n";
echo "   testCustomerReceipt.testCheckbox()\n";
echo "\n5. Expected logs when clicking checkbox:\n";
echo "   🔵 CHECKBOX CLICK EVENT\n";
echo "   🔵 CHECKBOX CHANGE EVENT\n";
echo "   === handleInvoiceCheckboxChange() called ===\n";
echo "\n6. If no logs appear, check:\n";
echo "   - JavaScript file loaded properly\n";
echo "   - No console errors\n";
echo "   - DOM elements exist\n";

echo "\n=== QUICK CONSOLE COMMANDS ===\n";
echo "// Check if functions are loaded:\n";
echo "console.log('Functions:', typeof window.updateSelectedInvoices);\n";
echo "\n// Check DOM elements:\n";
echo "console.log('Checkboxes:', document.querySelectorAll('.invoice-checkbox').length);\n";
echo "\n// Manual test:\n";
echo "testCustomerReceipt.showStatus();\n";
echo "testCustomerReceipt.testCheckbox();\n";

echo "\n=== CHECK COMPLETE ===\n";
