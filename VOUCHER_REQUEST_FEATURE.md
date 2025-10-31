# Fitur Pengajuan Voucher (Voucher Request)

## 📋 Overview

Fitur Pengajuan Voucher adalah sistem untuk mengajukan permintaan voucher pembayaran yang terintegrasi dengan modul Kas & Bank. Fitur ini dilengkapi dengan approval workflow 1 tahap untuk memastikan setiap pengajuan melalui proses persetujuan sebelum dapat diproses lebih lanjut.

## ✨ Fitur Utama

### 1. **Manajemen Voucher Request**
- ✅ CRUD lengkap untuk pengajuan voucher
- ✅ Auto-generate nomor voucher dengan format: `VR-YYYYMMDD-XXXX`
- ✅ Support backdate untuk tanggal voucher
- ✅ Tracking pihak terkait (related party)
- ✅ Multi-cabang support
- ✅ Soft delete untuk data safety

### 2. **Approval Workflow**
- ✅ Status management: Draft → Pending → Approved/Rejected/Cancelled
- ✅ Single-stage approval process
- ✅ Approval notes/catatan persetujuan
- ✅ Timestamp tracking (created, approved, updated)
- ✅ User tracking (pembuat, yang menyetujui)

### 3. **Integrasi Kas & Bank**
- ✅ Link ke transaksi Cash/Bank setelah approval
- ✅ Auto-create transaksi kas/bank (opsional)
- ✅ Tracking hubungan voucher ↔ transaksi

### 4. **Dashboard & Reporting**
- ✅ Statistics real-time (total, pending, approved, rejected)
- ✅ Filter by date range, cabang, status
- ✅ Badge notification untuk pending approvals
- ✅ Activity logging untuk audit trail

## 🗂️ Database Schema

### Table: `voucher_requests`

```sql
CREATE TABLE voucher_requests (
    id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    voucher_number VARCHAR(255) UNIQUE NOT NULL,
    voucher_date DATE NOT NULL,
    amount DECIMAL(15,2) NOT NULL,
    related_party VARCHAR(255) NOT NULL,
    description TEXT,
    status ENUM('draft','pending','approved','rejected','cancelled') DEFAULT 'draft',
    created_by BIGINT UNSIGNED NOT NULL,
    approved_by BIGINT UNSIGNED NULL,
    approved_at TIMESTAMP NULL,
    approval_notes TEXT NULL,
    cash_bank_transaction_id BIGINT UNSIGNED NULL,
    cabang_id BIGINT UNSIGNED NULL,
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    
    FOREIGN KEY (created_by) REFERENCES users(id),
    FOREIGN KEY (approved_by) REFERENCES users(id),
    FOREIGN KEY (cash_bank_transaction_id) REFERENCES cash_bank_transactions(id),
    FOREIGN KEY (cabang_id) REFERENCES cabangs(id)
);
```

## 🔄 Workflow Diagram

```
┌─────────┐
│  Draft  │ ← Voucher baru dibuat
└────┬────┘
     │ submitForApproval()
     ▼
┌─────────┐
│ Pending │ ← Menunggu approval
└────┬────┘
     │
     ├─────────── approve() ──────────┐
     │                                 ▼
     │                          ┌──────────┐
     │                          │ Approved │
     │                          └──────────┘
     │                                 │
     │                                 │ createCashBankTransaction()
     │                                 ▼
     │                          ┌───────────────────┐
     │                          │ Cash/Bank Trans.  │
     │                          └───────────────────┘
     │
     ├─────────── reject() ────────────┐
     │                                  ▼
     │                           ┌──────────┐
     │                           │ Rejected │
     │                           └──────────┘
     │
     └─────────── cancel() ────────────┐
                                        ▼
                                 ┌───────────┐
                                 │ Cancelled │
                                 └───────────┘
```

## 📝 Usage Guide

### 1. Membuat Voucher Baru

```php
use App\Models\VoucherRequest;

$voucher = VoucherRequest::create([
    'voucher_date' => '2025-10-29',
    'amount' => 5000000,
    'related_party' => 'PT Supplier ABC',
    'description' => 'Pembayaran invoice INV-001',
    'cabang_id' => 1,
    // voucher_number dan created_by akan auto-filled oleh Observer
]);
```

### 2. Submit untuk Approval

```php
use App\Services\VoucherRequestService;

$service = app(VoucherRequestService::class);
$service->submitForApproval($voucher);
// Status berubah dari 'draft' → 'pending'
```

### 3. Approve Voucher

```php
$service->approve($voucher, [
    'approval_notes' => 'Disetujui untuk pembayaran',
    'auto_create_transaction' => true,  // Opsional: auto-create Cash/Bank transaction
    'coa_id' => 123,                     // Required jika auto_create_transaction = true
    'offset_coa_id' => 456,              // Required jika auto_create_transaction = true
]);
```

### 4. Reject Voucher

```php
$service->reject($voucher, 'Budget tidak mencukupi untuk periode ini');
// Status berubah menjadi 'rejected'
```

### 5. Cancel Voucher

```php
$service->cancel($voucher);
// Hanya bisa cancel jika status draft atau pending
```

### 6. Get Statistics

```php
$stats = $service->getStatistics([
    'date_from' => '2025-10-01',
    'date_to' => '2025-10-31',
    'cabang_id' => 1,
]);

// Returns:
// [
//     'total_requests' => 50,
//     'pending' => 10,
//     'approved' => 35,
//     'rejected' => 3,
//     'draft' => 2,
//     'total_amount' => [
//         'pending' => 50000000,
//         'approved' => 450000000,
//         'rejected' => 10000000,
//     ]
// ]
```

## 🎨 Filament UI

### Form Fields

1. **Voucher Number** - Auto-generated, disabled
2. **Voucher Date** - DatePicker dengan backdate support
3. **Amount** - Numeric input dengan format Rupiah
4. **Related Party** - Text input untuk nama pihak terkait
5. **Cabang** - Select dropdown (opsional)
6. **Status** - Select (disabled setelah submit)
7. **Description** - Textarea untuk keterangan

### Table Columns

- Voucher Number (searchable, sortable)
- Voucher Date (sortable)
- Related Party (searchable)
- Amount (formatted, with sum)
- Status Badge (colored icons)
- Cabang
- Created By
- Approved By
- Link Transaction Icon

### Actions

1. **Submit** (Draft only) - Ajukan untuk approval
2. **Approve** (Pending only) - Setujui voucher
3. **Reject** (Pending only) - Tolak voucher
4. **Edit** (Draft only) - Edit voucher
5. **Delete** (Draft/Pending) - Soft delete

### Filters

- Status (multiple select)
- Date Range (from/to)
- Cabang
- Trashed Filter

## 🧪 Testing

### Feature Tests (10 tests, 23 assertions)

```bash
php artisan test --filter=VoucherRequestFeatureTest
```

**Test Coverage:**
- ✅ Create voucher with auto-generated number
- ✅ Submit voucher for approval
- ✅ Cannot submit non-draft voucher
- ✅ Approve pending voucher
- ✅ Reject pending voucher  
- ✅ Cancel draft voucher
- ✅ Cannot cancel approved voucher
- ✅ Statistics generation
- ✅ Model scopes (draft, pending, approved, rejected)
- ✅ Helper methods validation

### Unit Tests

```bash
php artisan test --filter=VoucherRequest
```

## 🔐 Security & Validation

### Validasi Otomatis

- **VoucherRequestObserver:**
  - Auto-generate voucher_number
  - Set created_by dari Auth::user()
  - Set default status = 'draft'
  - Prevent edit jika bukan draft

### Business Rules

1. **Submit:** Hanya voucher `draft` yang bisa disubmit
2. **Approve:** Hanya voucher `pending` yang bisa diapprove
3. **Reject:** Hanya voucher `pending` yang bisa direject, reason wajib
4. **Cancel:** Hanya voucher `draft` atau `pending` yang bisa dicancel
5. **Edit:** Hanya voucher `draft` yang bisa diedit
6. **Delete:** Soft delete untuk preservasi data

## 📊 Activity Logging

Semua aktivitas penting tercatat menggunakan Spatie Activity Log:

- Create voucher
- Submit for approval
- Approve/reject/cancel
- Create/link Cash/Bank transaction
- Edit voucher

## 🔗 Integrasi

### Kas & Bank Module

```php
// Auto-create transaction saat approve
$service->approve($voucher, [
    'auto_create_transaction' => true,
    'coa_id' => $kasAccount->id,
    'offset_coa_id' => $supplierAccount->id,
]);

// Manual link ke transaksi existing
$service->linkCashBankTransaction($voucher, $transactionId);
```

## 📱 Navigation Badge

Dashboard menampilkan badge jumlah pending approvals:

```php
// Di VoucherRequestResource.php
public static function getNavigationBadge(): ?string
{
    return static::getModel()::where('status', 'pending')->count() ?: null;
}
```

## 🎯 Best Practices

1. **Always use Service layer** untuk business logic
2. **Check helper methods** sebelum action (`canBeSubmitted()`, `canBeApproved()`)
3. **Use DB transactions** untuk operasi kompleks (built-in di Service)
4. **Log activities** untuk audit trail
5. **Validate permissions** di Filament Policy (jika diperlukan)
6. **Format amounts** dengan helper `formatCurrency()` di views

## 🚀 Future Enhancements

Rencana pengembangan:
- [ ] Multi-level approval workflow
- [ ] Email notification untuk approval
- [ ] Export ke PDF/Excel
- [ ] Recurring voucher requests
- [ ] Attachment upload support
- [ ] Integration dengan Budgeting module

## 🛠️ Maintenance

### Common Issues

**Issue:** Voucher number tidak unik
- **Solution:** Observer akan auto-increment sequence number

**Issue:** Cannot edit voucher
- **Solution:** Check status, hanya draft yang editable

**Issue:** Foreign key constraint error
- **Solution:** Ensure `created_by` user exists

## 📚 Related Documentation

- [Amount Formatting Guide](AMOUNT_FORMATTING_GUIDE.md)
- [Cash & Bank Module](CASH_BANK_MODULE.md) *(jika ada)*
- [Approval Workflow](APPROVAL_WORKFLOW.md) *(jika ada)*

---

**Version:** 1.0.0  
**Last Updated:** 2025-10-29  
**Author:** Development Team
