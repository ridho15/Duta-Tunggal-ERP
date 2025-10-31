# Amount Formatting - Quick Reference

## 🚀 Quick Start

```php
// Di Blade Views
{{ formatAmount($value) }}              // 1.234.567,89
{{ formatAmountNoDecimal($value) }}     // 1.234.568
{{ formatCurrency($value) }}            // Rp 1.234.567,89
{{ formatCurrencyNoDecimal($value) }}   // Rp 1.234.568

// Di PHP/Controller/Service
formatAmount($value)              // 1.234.567,89
formatAmountNoDecimal($value)     // 1.234.568
formatCurrency($value)            // Rp 1.234.567,89
formatCurrencyNoDecimal($value)   // Rp 1.234.568
```

## 📋 Format Comparison

| Old Format | New Format | Output |
|------------|------------|--------|
| `number_format($val, 2, ',', '.')` | `formatAmount($val)` | 1.234.567,89 |
| `number_format($val, 0, ',', '.')` | `formatAmountNoDecimal($val)` | 1.234.568 |
| `'Rp ' . number_format($val, 2, ',', '.')` | `formatCurrency($val)` | Rp 1.234.567,89 |
| `'Rp ' . number_format($val, 0, ',', '.')` | `formatCurrencyNoDecimal($val)` | Rp 1.234.568 |

## 🔄 Migration Pattern

### Find & Replace (VSCode/IDE)

**Pattern 1: With Decimal**
```
Find:    number_format\(([^,]+),\s*2,\s*',',\s*'\.'
Replace: formatAmount($1)
```

**Pattern 2: Without Decimal**
```
Find:    number_format\(([^,]+),\s*0,\s*',',\s*'\.'
Replace: formatAmountNoDecimal($1)
```

**Pattern 3: With Rp Prefix and Decimal**
```
Find:    Rp\s+{{\s*number_format\(([^,]+),\s*2,\s*',',\s*'\.'\)\s*}}
Replace: {{ formatCurrency($1) }}
```

**Pattern 4: With Rp Prefix No Decimal**
```
Find:    Rp\s+{{\s*number_format\(([^,]+),\s*0,\s*',',\s*'\.'\)\s*}}
Replace: {{ formatCurrencyNoDecimal($1) }}
```

## 💡 Common Use Cases

### 1. Table Display (No Currency Symbol)
```blade
<td>{{ formatAmount($item->total) }}</td>
<td>{{ formatAmount($item->price, 2) }}</td>
```

### 2. Invoice/Receipt (With Currency Symbol)
```blade
<div>Total: {{ formatCurrency($invoice->total) }}</div>
<div>Subtotal: {{ formatCurrencyNoDecimal($subtotal) }}</div>
```

### 3. Report Summary
```blade
<tr>
    <th>Grand Total</th>
    <td>{{ formatAmount($report['total']) }}</td>
</tr>
```

### 4. Dashboard Cards
```blade
<div class="stat-value">
    {{ formatCurrencyNoDecimal($stats['revenue']) }}
</div>
```

## ⚡ Quick Commands

```bash
# Dump autoload (after updating composer.json)
composer dump-autoload

# Clear caches
php artisan view:clear
php artisan cache:clear
php artisan config:clear

# Test helpers
php artisan tinker --execute="echo formatCurrency(1234567.89);"

# Scan files needing update
./update-amount-format.sh
```

## ✅ Checklist Before Commit

- [ ] Tested helper function works
- [ ] Cleared view cache
- [ ] Checked output in browser/PDF
- [ ] No breaking changes to existing functionality
- [ ] Updated relevant documentation

## 🎯 Remember

- ✅ USE for display (views, reports, emails)
- ❌ DON'T USE for API responses (keep raw numbers)
- ✅ USE for consistent formatting across app
- ❌ DON'T USE for database storage (store raw numbers)

---

**Format**: `1.234.567,89` (Indonesian: titik ribuan, koma desimal)  
**Created**: 29 Oct 2025
