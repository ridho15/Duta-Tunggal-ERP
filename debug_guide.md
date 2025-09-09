# Customer Receipt Debug Guide

## Problem: Total Pembayaran masih 0

Sekarang debug logs sudah diaktifkan. Ikuti langkah berikut untuk mencari penyebab masalahnya:

## Langkah Testing:

### 1. Buka Customer Receipt Form
- Buka browser: `http://localhost:8003/customer-receipts/create`
- Buka Developer Tools (F12)
- Ke tab Console

### 2. Pilih Customer
- Pilih customer yang memiliki invoice
- Lihat console logs, seharusnya muncul:
  ```
  === Starting Customer Receipt initialization ===
  First initialization attempt...
  === initializeCustomerReceiptEvents() called ===
  ```

### 3. Test Select Invoice
- Klik checkbox pada salah satu invoice
- Lihat console logs, seharusnya muncul:
  ```
  Checkbox change event triggered for invoice: XX
  === handleInvoiceCheckboxChange() called ===
  === updateSelectedInvoices() called ===
  ```

### 4. Check Hasil Debug
Berdasarkan console logs, cari penyebab masalah:

#### A. Jika tidak ada logs initialization:
- JavaScript tidak loaded
- Check network tab untuk error loading script

#### B. Jika initialization berhasil tapi checkbox tidak trigger:
- Event listener tidak terpasang
- CSS selector issue

#### C. Jika handleInvoiceCheckboxChange() dipanggil tapi total tetap 0:
- Receipt input value kosong
- Field total payment tidak ditemukan
- Calculation error

#### D. Jika updateTotalPaymentField() dipanggil tapi field tidak update:
- Field selector tidak cocok
- Field readonly/disabled
- Livewire issue

## Expected Console Output (Normal Flow):

```
=== Starting Customer Receipt initialization ===
First initialization attempt...
=== initializeCustomerReceiptEvents() called ===
Invoice table found, initializing events...
Found X invoice checkboxes
Setting up checkbox 0 for invoice XX
Found X receipt inputs
=== Event listeners setup complete ===

[User clicks checkbox]
Checkbox change event triggered for invoice: XX
=== handleInvoiceCheckboxChange() called ===
Checkbox value: XX
Checkbox checked: true
Remaining amount: XXXXX
Set receipt input to remaining amount: XXXXX
=== updateSelectedInvoices() called ===
Found checked checkboxes: 1
Invoice XX: receipt value="XXXXX", parsed amount=XXXXX
Total payment amount calculated: XXXXX
=== updateTotalPaymentField() called ===
Total amount to set: XXXXX
Found total payment field with selector: [name="total_payment"]
Set total payment field value to: XXXXX
Field value after setting: XXXXX
```

## Action Plan Berdasarkan Hasil:

1. **Jika tidak ada logs sama sekali:**
   - Check file customer-receipt-javascript-init.blade.php loaded
   - Check syntax error di console

2. **Jika initialization gagal:**
   - Check DOM structure invoice table
   - Check timing issue

3. **Jika event tidak trigger:**
   - Check CSS class names
   - Check event listener attachment

4. **Jika calculation salah:**
   - Check receipt input values
   - Check data-remaining attributes

5. **Jika field update gagal:**
   - Check field selector
   - Check field properties (disabled/readonly)

## Quick Test Commands:

Jalankan di browser console:
```javascript
// Test 1: Check functions exist
console.log('updateSelectedInvoices:', typeof window.updateSelectedInvoices);
console.log('calculateTotalPayment:', typeof window.calculateTotalPayment);

// Test 2: Check DOM elements
console.log('Checkboxes:', document.querySelectorAll('.invoice-checkbox').length);
console.log('Receipt inputs:', document.querySelectorAll('.receipt-input').length);
console.log('Total field:', document.querySelector('[name="total_payment"]'));

// Test 3: Manual trigger
if (window.updateSelectedInvoices) {
    window.updateSelectedInvoices();
}
```

## Setelah Test:
Kirimkan hasil console logs yang muncul untuk analisis lebih lanjut.
