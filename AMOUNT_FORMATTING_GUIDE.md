# Global Amount Formatting - Implementation Guide

## Overview
Sistem formatting nominal (amount) global telah ditambahkan untuk memastikan konsistensi format currency di seluruh aplikasi dengan format Indonesia standar.

## Format yang Digunakan
- **Pemisah ribuan**: Titik (`.`)
- **Pemisah desimal**: Koma (`,`)
- **Contoh**: `1.234.567,89` atau `Rp 1.234.567,89`

## Helper Functions

### 1. formatAmount($amount, $decimals = 2)
Format nominal dengan pemisah ribuan dan desimal.
```php
// Output: 1.234.567,89
formatAmount(1234567.89)

// Output: 1.234.567,890
formatAmount(1234567.89, 3)

// Output: 1.234.568
formatAmount(1234567.89, 0)
```

### 2. formatAmountNoDecimal($amount)
Format nominal tanpa desimal (otomatis 0 decimal places).
```php
// Output: 1.234.568
formatAmountNoDecimal(1234567.89)

// Output: 1.000.000
formatAmountNoDecimal(1000000)
```

### 3. formatCurrency($amount, $decimals = 2)
Format nominal dengan prefix "Rp " dan desimal.
```php
// Output: Rp 1.234.567,89
formatCurrency(1234567.89)

// Output: Rp 1.234.567,890
formatCurrency(1234567.89, 3)
```

### 4. formatCurrencyNoDecimal($amount)
Format nominal dengan prefix "Rp " tanpa desimal.
```php
// Output: Rp 1.234.568
formatCurrencyNoDecimal(1234567.89)

// Output: Rp 1.000.000
formatCurrencyNoDecimal(1000000)
```

## Penggunaan di Blade Templates

### Sebelum (Format Lama)
```blade
<!-- Manual formatting -->
Rp {{ number_format($amount, 2, ',', '.') }}
Rp {{ number_format($total, 0, ',', '.') }}
{{ number_format($value, 2, ',', '.') }}
```

### Sesudah (Format Baru - Recommended)
```blade
<!-- Menggunakan helper function -->
{{ formatCurrency($amount) }}
{{ formatCurrencyNoDecimal($total) }}
{{ formatAmount($value) }}
{{ formatAmountNoDecimal($value) }}
```

## Penggunaan di PHP/Controller

### Dalam Service atau Controller
```php
use App\Http\Controllers\HelperController;

// Menggunakan static method
$formatted = HelperController::formatCurrency($amount);
$formatted = HelperController::formatAmountNoDecimal($total);

// Atau menggunakan global helper (lebih simpel)
$formatted = formatCurrency($amount);
$formatted = formatAmountNoDecimal($total);
```

## Update Views yang Perlu Dilakukan

Berikut file-file yang perlu di-update untuk menggunakan helper baru:

### Priority 1: Report Views (High Impact)
```
✓ resources/views/exports/hpp.blade.php
✓ resources/views/exports/cash-flow.blade.php
✓ resources/views/filament/pages/reports/hpp.blade.php
✓ resources/views/filament/pages/reports/cash-flow.blade.php
✓ resources/views/filament/pages/reports/inventory-card.blade.php
✓ resources/views/filament/pages/reports/balance-sheet.blade.php
✓ resources/views/filament/pages/reports/profit-and-loss.blade.php
```

### Priority 2: Component Views (Medium Impact)
```
✓ resources/views/components/invoice-table.blade.php
✓ resources/views/components/vendor-payment-invoice-table.blade.php
✓ resources/views/components/customer-receipt-invoice-table.blade.php
✓ resources/views/filament/components/chart-of-account-ledger.blade.php
```

### Priority 3: Other Views (Low Impact)
```
- Semua view lain yang mengandung number_format
```

## Installation Steps

1. **Update composer autoload**
```bash
composer dump-autoload
```

2. **Clear cache** (opsional tapi direkomendasikan)
```bash
php artisan config:clear
php artisan cache:clear
php artisan view:clear
```

3. **Test helpers**
```bash
php artisan tinker
>>> formatCurrency(1234567.89)
=> "Rp 1.234.567,89"
>>> formatAmountNoDecimal(1234567.89)
=> "1.234.568"
```

## Migration Example

### File: resources/views/exports/hpp.blade.php

**Before:**
```blade
<td class="amount-column">{{ number_format($report['raw_materials']['opening'], 2, ',', '.') }}</td>
<td class="amount-column">{{ number_format($report['raw_materials']['purchases'], 2, ',', '.') }}</td>
```

**After:**
```blade
<td class="amount-column">{{ formatAmount($report['raw_materials']['opening']) }}</td>
<td class="amount-column">{{ formatAmount($report['raw_materials']['purchases']) }}</td>
```

**Benefits:**
- ✅ Lebih pendek dan mudah dibaca
- ✅ Konsisten di seluruh aplikasi
- ✅ Mudah di-maintain (jika perlu ubah format, tinggal edit 1 file helper)
- ✅ Auto-handle null values

## Best Practices

1. **Gunakan formatCurrency() untuk display user**
   ```blade
   Total Pembayaran: {{ formatCurrency($payment->amount) }}
   ```

2. **Gunakan formatAmount() untuk tabel/report tanpa Rp**
   ```blade
   <td>{{ formatAmount($item->total) }}</td>
   ```

3. **Gunakan NoDecimal variant untuk nominal bulat**
   ```blade
   <td>{{ formatCurrencyNoDecimal($invoice->total) }}</td>
   ```

4. **Jangan gunakan di JSON/API response** (biarkan raw number untuk API)
   ```php
   // JANGAN
   return ['total' => formatCurrency($total)];
   
   // DO
   return ['total' => $total]; // raw number
   ```

## Troubleshooting

### Helper tidak dikenali
```bash
# Solution: Dump autoload
composer dump-autoload
```

### Format masih lama setelah update
```bash
# Solution: Clear view cache
php artisan view:clear
```

### Error "Call to undefined function formatCurrency()"
```bash
# Solution: Pastikan helpers.php sudah didaftarkan di composer.json
composer dump-autoload
```

## Notes
- Helper functions sudah handle null values (akan return "0,00" atau "0" tergantung decimals)
- Format sudah sesuai standar Indonesia (titik untuk ribuan, koma untuk desimal)
- Backward compatible - format lama tetap bisa dipakai sambil migrasi bertahap
