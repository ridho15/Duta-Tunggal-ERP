# Quick Reference: Voucher Request Feature

## 🚀 Quick Start

### Create New Voucher
```php
use App\Models\VoucherRequest;

$voucher = VoucherRequest::create([
    'voucher_date' => now(),
    'amount' => 1000000,
    'related_party' => 'PT ABC',
    'description' => 'Payment for invoice',
]);
// voucher_number auto-generated: VR-20251029-0001
```

### Submit for Approval
```php
use App\Services\VoucherRequestService;

$service = app(VoucherRequestService::class);
$service->submitForApproval($voucher);
```

### Approve Voucher
```php
$service->approve($voucher, [
    'approval_notes' => 'Approved',
    // Optional: auto-create Cash/Bank transaction
    'auto_create_transaction' => true,
    'coa_id' => 123,
    'offset_coa_id' => 456,
]);
```

### Reject Voucher
```php
$service->reject($voucher, 'Budget insufficient');
```

## 📊 Status Flow

```
draft → pending → approved → [cash/bank transaction]
                 ↘ rejected
                 ↘ cancelled
```

## 🔍 Query Helpers

### Scopes
```php
VoucherRequest::draft()->get();
VoucherRequest::pending()->get();
VoucherRequest::approved()->get();
VoucherRequest::rejected()->get();
VoucherRequest::byDateRange('2025-10-01', '2025-10-31')->get();
VoucherRequest::byCabang(1)->get();
```

### Helper Methods
```php
$voucher->canBeSubmitted();   // bool
$voucher->canBeApproved();    // bool
$voucher->canBeRejected();    // bool
$voucher->canBeCancelled();   // bool
$voucher->canBeEdited();      // bool
$voucher->isApproved();       // bool
$voucher->getStatusColor();   // string
$voucher->getStatusLabel();   // string
```

## 🎨 Filament Access

**URL:** `/admin/voucher-requests`

**Actions Available:**
- Create: New voucher (Draft)
- Submit: Draft → Pending
- Approve: Pending → Approved
- Reject: Pending → Rejected
- Edit: Draft only
- Delete: Soft delete

## 📈 Statistics

```php
$stats = $service->getStatistics([
    'date_from' => '2025-10-01',
    'date_to' => '2025-10-31',
    'cabang_id' => 1,  // optional
]);

// Returns:
// [
//     'total_requests' => 100,
//     'pending' => 20,
//     'approved' => 70,
//     'rejected' => 5,
//     'draft' => 5,
//     'total_amount' => [...]
// ]
```

## 🔧 Testing

```bash
# Run all tests
php artisan test --filter=VoucherRequest

# Run feature tests only
php artisan test --filter=VoucherRequestFeatureTest

# Run with coverage
php artisan test --filter=VoucherRequest --coverage
```

## 🗄️ Database

**Table:** `voucher_requests`

**Key Fields:**
- `voucher_number` - Unique, auto-generated
- `voucher_date` - DATE, can backdate
- `amount` - DECIMAL(15,2)
- `status` - ENUM('draft','pending','approved','rejected','cancelled')
- `created_by` - FK to users
- `approved_by` - FK to users (nullable)
- `cash_bank_transaction_id` - FK to cash_bank_transactions (nullable)

## 🔐 Business Rules

| Action | From Status | Required | Result |
|--------|-------------|----------|---------|
| Submit | draft | - | pending |
| Approve | pending | approval_notes (optional) | approved |
| Reject | pending | reason (required) | rejected |
| Cancel | draft/pending | - | cancelled |
| Edit | draft | - | updated |
| Delete | draft/pending | - | soft deleted |

## 🎯 Common Tasks

### Get Pending Approvals
```php
$pending = VoucherRequest::pending()->with('creator')->get();
```

### Get Approved with Cash/Bank Link
```php
$approved = VoucherRequest::approved()
    ->whereNotNull('cash_bank_transaction_id')
    ->with('cashBankTransaction')
    ->get();
```

### Get User's Vouchers
```php
$myVouchers = VoucherRequest::where('created_by', auth()->id())->get();
```

### Get Vouchers Awaiting My Approval
```php
$toApprove = VoucherRequest::pending()
    ->where('created_by', '!=', auth()->id())
    ->get();
```

## 💡 Tips

1. Always use `VoucherRequestService` for business logic
2. Check `canBe*()` methods before actions
3. Use scopes for filtering
4. Format amounts with `formatCurrency()` helper
5. Leverage activity log for auditing

## 📝 Formatting

```php
// In Blade views
{{ formatCurrency($voucher->amount) }}
// Output: Rp 1.000.000,00

{{ formatAmount($voucher->amount) }}
// Output: 1.000.000,00
```

## 🔗 Related Services

```php
// CashBankService
$cashBankService = app(CashBankService::class);

// Link manually
$service->linkCashBankTransaction($voucher, $transactionId);

// Create new transaction
$transaction = $service->createCashBankTransaction($voucher, [
    'coa_id' => 123,
    'offset_coa_id' => 456,
]);
```

## ⚡ Performance

**Indexes:** voucher_number, status, voucher_date  
**Eager Load:** creator, approver, cabang, cashBankTransaction

```php
// Optimized query
VoucherRequest::with(['creator', 'approver', 'cabang'])
    ->pending()
    ->latest()
    ->paginate(50);
```

---

**Full Docs:** See `VOUCHER_REQUEST_FEATURE.md`  
**Implementation:** See `VOUCHER_REQUEST_IMPLEMENTATION_SUMMARY.md`
