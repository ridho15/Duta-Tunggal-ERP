# 📚 DOKUMENTASI LENGKAP FITUR DUTA TUNGGAL ERP

**Last Updated**: 31 Oktober 2025  
**Version**: 2.0.0  
**Status**: Production Ready  
**Tech Stack**: Laravel 12 + Filament 3 + Livewire + Alpine.js

---

## 📋 DAFTAR ISI

1. [Arsitektur Sistem](#arsitektur-sistem)
2. [Modul Finance & Accounting](#modul-finance--accounting)
3. [Modul Sales & Accounts Receivable](#modul-sales--accounts-receivable)
4. [Modul Procurement & Accounts Payable](#modul-procurement--accounts-payable)
5. [Modul Inventory & Logistics](#modul-inventory--logistics)
6. [Modul Manufacturing](#modul-manufacturing)
7. [Modul Fixed Assets](#modul-fixed-assets)
8. [Reporting & Analytics](#reporting--analytics)
9. [Master Data Management](#master-data-management)
10. [Security & User Management](#security--user-management)
11. [Automation & Integration](#automation--integration)

---

## 🏗️ ARSITEKTUR SISTEM

### Tech Stack Overview

```
┌─────────────────────────────────────────────────────────────┐
│                     PRESENTATION LAYER                       │
├─────────────────────────────────────────────────────────────┤
│  Filament 3.x (Admin Panel)                                 │
│  - Resources (CRUD Interface)                               │
│  - Pages (Custom Pages)                                     │
│  - Widgets (Dashboard Components)                           │
│  - Actions (Bulk & Row Actions)                             │
│                                                              │
│  Livewire 3.x (Real-time Components)                        │
│  Alpine.js (Frontend Interactions)                          │
│  Tailwind CSS (Styling)                                     │
└─────────────────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────────────────┐
│                     BUSINESS LOGIC LAYER                     │
├─────────────────────────────────────────────────────────────┤
│  Services (35+ Service Classes)                             │
│  - AssetDepreciationService                                 │
│  - BalanceSheetService                                      │
│  - CashBankService                                          │
│  - IncomeStatementService                                   │
│  - JournalEntryAggregationService                           │
│  - ManufacturingService                                     │
│  - PurchaseOrderService                                     │
│  - SalesOrderService                                        │
│  - VoucherRequestService                                    │
│  - ... dan lainnya                                          │
│                                                              │
│  Observers (Auto-trigger Logic)                             │
│  - InvoiceObserver                                          │
│  - MaterialIssueObserver                                    │
│  - StockMovementObserver                                    │
│  - VoucherRequestObserver                                   │
│                                                              │
│  Events & Listeners                                         │
│  - TransferPosted Event                                     │
└─────────────────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────────────────┐
│                     DATA ACCESS LAYER                        │
├─────────────────────────────────────────────────────────────┤
│  Eloquent Models (70+ Models)                               │
│  - Chart of Accounts                                        │
│  - Journal Entries                                          │
│  - Sales/Purchase Transactions                              │
│  - Inventory & Stock Movements                              │
│  - Manufacturing Orders                                     │
│                                                              │
│  Database: MySQL                                            │
│  - Migrations (100+ files)                                  │
│  - Seeders (Test Data)                                      │
│  - Factories (Data Generation)                              │
└─────────────────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────────────────┐
│                     INTEGRATION LAYER                        │
├─────────────────────────────────────────────────────────────┤
│  Export/Import                                              │
│  - DOMPDF (PDF Generation)                                  │
│  - Maatwebsite Excel (Excel Export/Import)                  │
│  - Milon Barcode (Barcode Generation)                       │
│                                                              │
│  Authentication & Authorization                             │
│  - Spatie Laravel Permission (Roles & Permissions)          │
│  - Spatie Activity Log (Audit Trail)                        │
│                                                              │
│  Notifications                                              │
│  - Filament Notifications                                   │
│  - Email Notifications                                      │
└─────────────────────────────────────────────────────────────┘
```

### Platform Structure

**Framework & Libraries:**
- **Laravel 12.x** - Backend framework
- **Filament 3.3** - Admin panel & CRUD builder
- **Livewire 3.x** - Full-stack framework for dynamic interfaces
- **Alpine.js** - Lightweight JavaScript framework
- **Tailwind CSS** - Utility-first CSS framework
- **DOMPDF** - PDF generation
- **Maatwebsite Excel** - Excel import/export
- **Spatie Packages** - Permission management & activity logging

**Directory Structure:**
```
app/
├── Filament/
│   ├── Resources/      # 60+ CRUD resources
│   ├── Pages/          # 7 custom pages
│   └── Widgets/        # Dashboard widgets
├── Services/           # 35+ business logic services
├── Models/             # 70+ Eloquent models
├── Observers/          # Auto-trigger logic
├── Events/             # Domain events
├── Listeners/          # Event handlers
├── Exports/            # Excel export classes
└── Helpers/            # Utility functions

database/
├── migrations/         # 100+ database migrations
├── seeders/           # Data seeders
└── factories/         # Model factories

resources/
├── views/
│   └── filament/
│       ├── pages/     # Blade templates
│       └── exports/   # PDF/Excel templates

routes/
├── web.php            # Web routes
├── auth.php           # Authentication routes
└── console.php        # Artisan commands
```

### Cross-Cutting Flow

**1. Master Data Preparation**
```
User Setup → COA Setup → Branch Setup → Warehouse Setup
     ↓            ↓            ↓              ↓
  Users &     Chart of    Cabangs &      Warehouses
  Roles       Accounts    Currencies     & Racks
```

**2. Transaction Capture**
```
User Input → Filament Resource → Service Layer → Observer
     ↓              ↓                  ↓             ↓
   Form          Validation        Business      Auto-post
  Fields         & Save             Logic         Journals
```

**3. Automation Hooks**
```
Transaction Saved → Observer Triggered → Journal Entry Created
                                    ↓
                            Stock Movement Updated
                                    ↓
                            Status Transitions
                                    ↓
                            Notifications Sent
```

**4. Reporting Layer**
```
Filter Selection → Service Query → Data Aggregation → View Rendering
       ↓                ↓                ↓                  ↓
    Date Range      Journal DB      Calculations       PDF/Excel
    Branch          Stock DB        Formulas           Export
    Project         etc.
```

**5. Export & Audit**
```
Report Generated → Export Action → DOMPDF/Excel → Download
        ↓                                              ↓
Activity Logged                               File Saved
```

---

## 📊 MODUL FINANCE & ACCOUNTING

### 2.1 Chart of Accounts (COA)

**Resource**: `ChartOfAccountResource`  
**Model**: `ChartOfAccount`  
**Service**: `ChartOfAccountService`

**Fitur Utama:**
- ✅ Hierarchical COA dengan parent-child relationship
- ✅ Classification otomatis (Asset, Liability, Equity, Revenue, Expense, Contra Asset)
- ✅ Normal balance tracking (Debit/Credit)
- ✅ Current vs Non-Current classification
- ✅ Opening balance management
- ✅ Active/Inactive status
- ✅ Branch-specific COA mapping

**COA Structure:**
```
1000 - ASET (Assets)
  1100 - Aset Lancar (Current Assets)
    1110 - Kas dan Setara Kas
      1111 - Kas
      1112 - Bank
    1120 - Piutang
    1140 - Persediaan
  1200 - Aset Tetap (Fixed Assets)
    1210 - Harga Perolehan
    1220 - Akumulasi Penyusutan (Contra Asset)

2000 - KEWAJIBAN (Liabilities)
  2100 - Kewajiban Lancar
  2200 - Kewajiban Jangka Panjang

3000 - EKUITAS (Equity)
  3100 - Modal
  3500 - Laba Ditahan

4000 - PENDAPATAN (Revenue)
  4100 - Penjualan
  7000 - Pendapatan Lain

5000 - HPP (Cost of Goods Sold)
6000 - BIAYA (Expenses)
  6100 - Biaya Penjualan
  6200 - Biaya Administrasi
  6300 - Biaya Penyusutan
```

**Flow COA Setup:**
```
Admin Login → COA Menu → Create/Import
     ↓
Define Hierarchy (Parent → Children)
     ↓
Set COA Type & Normal Balance
     ↓
Mark as Current/Non-Current (for Balance Sheet)
     ↓
Assign to Branches (if multi-branch)
     ↓
COA Ready for Transactions
```

---

### 2.2 Journal Entries (Jurnal Umum)

**Resource**: `JournalEntryResource`  
**Model**: `JournalEntry`  
**Service**: `JournalEntryAggregationService`

**Fitur Utama:**
- ✅ Double-entry bookkeeping system
- ✅ Polymorphic source tracking (source_type, source_id)
- ✅ Auto-posting dari transaksi modules
- ✅ Manual journal entry
- ✅ Branch tracking
- ✅ Journal type classification
- ✅ Grouped view dengan parent-child COA
- ✅ Drill-down ke detail transaksi

**Journal Types:**
- `sales` - Dari penjualan
- `purchase` - Dari pembelian
- `depreciation` - Penyusutan aset
- `manual` - Entry manual
- `transfer` - Transfer kas/bank
- `payment` - Pembayaran
- `receipt` - Penerimaan
- `manufacturing` - Dari produksi

**Automated Journal Posting:**
```
Transaction Event → Observer Triggered → Journal Service
                                              ↓
                                    Debit Entry Created
                                              ↓
                                    Credit Entry Created
                                              ↓
                                    Balance Verified
                                              ↓
                                    Journal Posted
```

**Grouped Journal View Flow:**
```
User Select Filters (Date, Type, Branch)
     ↓
Service Groups by Parent COA
     ↓
Calculate Totals (Debit, Credit, Balance)
     ↓
Render Hierarchical View
     ↓
User Click Parent → Expand Children
     ↓
User Click Child → Show Detail Entries
     ↓
Display Journal Entry Details with Running Balance
```

**Fitur Grouped View:**
- Parent COA ditampilkan first dengan total akumulasi
- Click expand untuk lihat child COAs
- Click child untuk lihat detail journal entries
- Real-time balance calculation per account type:
  - Asset & Expense: Balance = Debit - Credit
  - Liability, Equity, Revenue: Balance = Credit - Debit
  - Contra Asset: Balance = Credit - Debit

---

### 2.3 Buku Besar (General Ledger)

**Page**: `BukuBesarPage`  
**View**: Custom Livewire Page dengan Alpine.js dropdown

**Fitur Utama:**
- ✅ Custom searchable COA dropdown (bukan Select2)
- ✅ Date range filtering
- ✅ Running balance calculation
- ✅ Opening balance support
- ✅ Drill-down ke journal source
- ✅ Export to Excel/PDF
- ✅ Sample data button untuk testing

**Flow Penggunaan:**
```
User Opens Buku Besar Page
     ↓
Select COA via Custom Dropdown
  (Alpine.js search + @entangle to Livewire)
     ↓
Set Date Range (Start & End Date)
     ↓
Livewire Loads Journal Entries
     ↓
Calculate Running Balance:
  Opening Balance + (Debit - Credit) for each entry
     ↓
Display Ledger with:
  - Date, Reference, Description
  - Debit, Credit amounts
  - Running Balance per line
     ↓
User can:
  - Click reference to see source transaction
  - Export to Excel
  - Print ledger
```

**Running Balance Formula:**
```php
For Asset & Expense accounts:
  Running Balance = Previous Balance + Debit - Credit

For Liability, Equity, Revenue:
  Running Balance = Previous Balance + Credit - Debit
```

---

### 2.4 Cash & Bank Management

**Resources**: 
- `CashBankTransactionResource`
- `CashBankTransferResource`
- `BankReconciliationResource`

**Service**: `CashBankService`

**A. Cash/Bank Transactions**

**Transaction Types:**
- **Cash In** - Penerimaan kas
- **Cash Out** - Pengeluaran kas
- **Bank In** - Penerimaan bank
- **Bank Out** - Pengeluaran bank

**Flow Transaksi:**
```
User Create Transaction
     ↓
Select Type (In/Out) & Method (Cash/Bank)
     ↓
Input Amount & Description
     ↓
Select Account COA & Offset COA
     ↓
CashBankService::postTransaction()
     ↓
Create Journal Entry:
  If Cash/Bank In:
    Dr: Cash/Bank Account
    Cr: Offset Account (Revenue/Receivable)
  If Cash/Bank Out:
    Dr: Offset Account (Expense/Payable)
    Cr: Cash/Bank Account
     ↓
Transaction Saved with Status 'posted'
```

**B. Bank Transfers**

**Flow Transfer:**
```
User Create Transfer
     ↓
Select From Account (Bank A)
     ↓
Select To Account (Bank B)
     ↓
Input Amount & Other Costs
     ↓
CashBankService::postTransfer()
     ↓
Create Journal Entries:
  Dr: Bank B (To Account)
  Cr: Bank A (From Account)
  
  If Other Costs exist:
    Dr: Bank Admin Fee Expense
    Cr: Bank A
     ↓
Dispatch TransferPosted Event
     ↓
Update Bank Reconciliation
```

**C. Bank Reconciliation**

**Flow Rekonsiliasi:**
```
User Select Bank Account & Period
     ↓
Input Statement Ending Balance
     ↓
System Calculate Book Balance from Journal
     ↓
List Unreconciled Transactions:
  - Outstanding checks
  - Deposits in transit
  - Bank charges
     ↓
User Match Transactions
     ↓
Calculate Difference
     ↓
If Balanced: Status = 'closed'
If Not: Investigate discrepancies
```

---

### 2.5 Voucher Request (Pengajuan Voucher)

**Resource**: `VoucherRequestResource`  
**Model**: `VoucherRequest`  
**Service**: `VoucherRequestService`

**Workflow Status:**
```
Draft → Pending → Approved/Rejected/Cancelled
```

**Complete Flow:**
```
1. CREATE VOUCHER
   User Input:
   - Voucher Date (backdate supported)
   - Amount
   - Related Party (Supplier/Customer name)
   - Description
   - Branch
   
   Auto-generated:
   - Voucher Number: VR-YYYYMMDD-XXXX
   - Created By: Current user
   - Status: draft

2. SUBMIT FOR APPROVAL
   User clicks "Submit" action
        ↓
   VoucherRequestService::submitForApproval()
        ↓
   Status changes: draft → pending
        ↓
   Notification sent to approver
        ↓
   Navigation badge shows pending count

3. APPROVAL PROCESS
   Approver sees voucher in pending list
        ↓
   Two options:
   
   A. APPROVE:
      - Add approval notes (optional)
      - Option: Auto-create Cash/Bank transaction
        * Select transaction type (cash_out/bank_out/etc)
        * Select account COA
        * Select offset COA
        * Option: Auto-post to journal
      - VoucherRequestService::approve()
      - Status: pending → approved
      - Timestamp & approver recorded
      - If auto-create enabled:
        * CashBankTransaction created
        * Link established (voucher ↔ transaction)
   
   B. REJECT:
      - Must provide rejection reason
      - VoucherRequestService::reject()
      - Status: pending → rejected
      - Reason saved in approval_notes

4. POST-APPROVAL
   If approved with auto-create:
        ↓
   Cash/Bank transaction created
        ↓
   Journal entries posted
        ↓
   Voucher linked to transaction
        ↓
   Can track payment via link icon
```

**Business Rules:**
- Only `draft` can be submitted
- Only `pending` can be approved/rejected
- Only `draft` or `pending` can be cancelled
- Only `draft` can be edited
- Soft delete for data preservation
- Activity logging for audit trail

**Navigation Badge:**
Shows real-time count of pending approvals:
```php
Badge: VoucherRequest::where('status', 'pending')->count()
Color: Warning (yellow)
```

---

### 2.6 Balance Sheet (Neraca)

**Page**: `BalanceSheetPage`  
**Service**: `BalanceSheetService`  
**View**: `balance-sheet-page.blade.php`

**Fitur Utama:**
- ✅ Real-time balance calculation dari journal entries
- ✅ Classification: Current vs Non-Current
- ✅ Automatic Retained Earnings calculation
- ✅ Balance verification (Assets = Liabilities + Equity)
- ✅ Financial ratios (Current Ratio, Debt-to-Equity, Working Capital)
- ✅ Date comparison analysis
- ✅ Drill-down to transaction details
- ✅ Export to PDF, Excel, Print
- ✅ Multi-branch filtering

**Balance Sheet Structure:**
```
ASSETS (ASET)
├── Current Assets (Aset Lancar)
│   ├── Cash & Cash Equivalents
│   ├── Accounts Receivable
│   ├── Inventory
│   └── Prepaid Expenses
│
├── Fixed Assets (Aset Tetap)
│   ├── Land
│   ├── Buildings
│   ├── Equipment
│   └── Vehicles
│
└── (-) Accumulated Depreciation
    └── Total Assets

LIABILITIES (KEWAJIBAN)
├── Current Liabilities (Kewajiban Lancar)
│   ├── Accounts Payable
│   ├── Short-term Loans
│   └── Accrued Expenses
│
└── Long-term Liabilities (Kewajiban Jangka Panjang)
    ├── Long-term Debt
    └── Total Liabilities

EQUITY (EKUITAS)
├── Owner's Capital (Modal Pemilik)
├── Additional Paid-in Capital
├── Retained Earnings (Laba Ditahan)
│   = Previous Retained Earnings
│   + Net Income (from P&L)
│   - Dividends
└── Total Equity

VERIFICATION:
Total Assets = Total Liabilities + Total Equity
```

**Flow Generate Balance Sheet:**
```
User Select As-Of Date
     ↓
Service Query All COAs with type Asset/Liability/Equity
     ↓
For Each COA:
  Sum all journal entries WHERE date <= as_of_date
  Calculate: Total Debit - Total Credit
     ↓
Classify Accounts:
  - Current vs Non-Current (based on is_current flag)
  - Asset vs Liability vs Equity (based on type)
     ↓
Calculate Retained Earnings:
  Get all Revenue & Expense accounts
  Net Income = Total Revenue - Total Expense
  Retained Earnings = Previous RE + Net Income - Dividends
     ↓
Calculate Totals:
  Total Assets = Current Assets + Fixed Assets - Accumulated Depreciation
  Total Liabilities = Current + Long-term
  Total Equity = Equity Accounts + Retained Earnings
     ↓
Verify Balance:
  is_balanced = (Total Assets == Total Liabilities + Total Equity)
     ↓
Calculate Financial Ratios:
  Current Ratio = Current Assets / Current Liabilities
  Debt-to-Equity = Total Liabilities / Total Equity
  Working Capital = Current Assets - Current Liabilities
     ↓
Render Balance Sheet with:
  - All sections
  - Summary cards
  - Drill-down capability
  - Export options
```

**Comparison Feature:**
```
User Enable Comparison
     ↓
Select Comparison Date (e.g., previous month)
     ↓
Service generates TWO balance sheets:
  1. Current date balance sheet
  2. Comparison date balance sheet
     ↓
Calculate Changes:
  Amount Change = Current - Comparison
  Percentage Change = (Amount Change / Comparison) × 100
     ↓
Display Side-by-Side:
  Current Assets: Rp X (Month 1) | Rp Y (Month 2) | Change: +Rp Z (+10%)
```

---

### 2.7 Income Statement (Laporan Laba Rugi)

**Page**: `IncomeStatementPage`  
**Service**: `IncomeStatementService`

**Fitur Utama:**
- ✅ Period-based reporting (date range)
- ✅ Revenue recognition
- ✅ COGS calculation
- ✅ Operating expenses breakdown
- ✅ Non-operating income/expenses
- ✅ Net income calculation
- ✅ Profit margin analysis
- ✅ Period comparison
- ✅ Branch filtering

**Income Statement Structure:**
```
REVENUE (PENDAPATAN)
  Sales Revenue
  Service Revenue
  Other Revenue
  (-) Sales Returns
  (-) Sales Discounts
= NET REVENUE

COST OF GOODS SOLD (HPP)
  Beginning Inventory
  + Purchases
  - Ending Inventory
= COST OF GOODS SOLD

GROSS PROFIT = NET REVENUE - COGS

OPERATING EXPENSES (BIAYA OPERASIONAL)
  Selling Expenses
  - Sales commissions
  - Advertising
  - Delivery
  
  General & Administrative Expenses
  - Salaries
  - Rent
  - Utilities
  - Depreciation
  - Office supplies
= TOTAL OPERATING EXPENSES

OPERATING INCOME = GROSS PROFIT - OPERATING EXPENSES

OTHER INCOME & EXPENSES
  Interest Income
  Interest Expense
  Gain/Loss on Asset Sales
= NET OTHER INCOME

NET INCOME BEFORE TAX = OPERATING INCOME + NET OTHER INCOME

Income Tax Expense
= NET INCOME AFTER TAX
```

**Flow Generate Income Statement:**
```
User Select Period (Start Date - End Date)
     ↓
Service Query Revenue Accounts:
  WHERE date BETWEEN start_date AND end_date
  Calculate: SUM(Credit) - SUM(Debit)
     ↓
Service Query Expense Accounts:
  Calculate: SUM(Debit) - SUM(Credit)
     ↓
Calculate COGS:
  Beginning Inventory (from stock movements)
  + Purchases (from journal entries)
  - Ending Inventory
     ↓
Calculate Gross Profit:
  Net Revenue - COGS
     ↓
Group Expenses:
  - Selling expenses (COA 6100)
  - Admin expenses (COA 6200)
  - Depreciation (COA 6300)
     ↓
Calculate Operating Income:
  Gross Profit - Total Operating Expenses
     ↓
Add Other Income/Expenses:
  Interest, gains/losses, etc.
     ↓
Calculate Net Income:
  Operating Income + Other Income - Other Expenses - Tax
     ↓
Calculate Profit Margins:
  Gross Profit Margin = (Gross Profit / Revenue) × 100%
  Operating Margin = (Operating Income / Revenue) × 100%
  Net Profit Margin = (Net Income / Revenue) × 100%
     ↓
Render Statement with drill-down capability
```

---

### 2.8 Cash Flow Statement

**Resource**: `Reports/CashFlowResource`  
**Service**: `Reports/CashFlowReportService`

**Fitur Utama:**
- ✅ Direct method cash flow
- ✅ Configurable sections & items
- ✅ Operating, Investing, Financing activities
- ✅ Optional asset adjustments
- ✅ Branch & date filtering
- ✅ Metadata tracking
- ✅ Export to PDF/Excel

**Cash Flow Structure:**
```
CASH FLOW FROM OPERATING ACTIVITIES
  Cash Receipts from Customers
  Cash Paid to Suppliers
  Cash Paid for Operating Expenses
  Interest Paid
  Income Tax Paid
= NET CASH FROM OPERATING

CASH FLOW FROM INVESTING ACTIVITIES
  Purchase of Fixed Assets
  Sale of Fixed Assets
  Purchase of Investments
  Sale of Investments
= NET CASH FROM INVESTING

CASH FLOW FROM FINANCING ACTIVITIES
  Proceeds from Loans
  Repayment of Loans
  Owner Capital Contributions
  Dividends Paid
= NET CASH FROM FINANCING

NET INCREASE (DECREASE) IN CASH
+ CASH AT BEGINNING OF PERIOD
= CASH AT END OF PERIOD
```

**Configuration Tables:**
```sql
cash_flow_sections:
- id, section_type (operating/investing/financing)
- display_order

cash_flow_items:
- id, section_id
- coa_prefix (e.g., '1111' for Cash)
- is_inflow (true/false)
- display_order
```

---

## 💰 MODUL SALES & ACCOUNTS RECEIVABLE

### 3.1 Quotation Management

**Resource**: `QuotationResource`  
**Model**: `Quotation`  
**Service**: `QuotationService`

**Workflow:**
```
Draft → Sent → Accepted/Rejected/Expired
```

**Flow Lengkap:**
```
1. CREATE QUOTATION
   - Customer selection
   - Product items dengan qty & price
   - Validity period
   - Terms & conditions
   - Auto-number: QT-YYYYMMDD-XXXX
   
2. CALCULATE TOTALS
   - Subtotal = SUM(qty × price)
   - Discount amount/percentage
   - Tax calculation
   - Total = Subtotal - Discount + Tax

3. SEND TO CUSTOMER
   - Status: draft → sent
   - Email PDF quotation
   - Waiting period tracking

4. CUSTOMER RESPONSE
   A. Accepted → Create Sales Order
   B. Rejected → Close quotation
   C. Expired → Auto-close after validity
   
5. CONVERT TO SALES ORDER
   - If accepted
   - One-click conversion
   - All items transferred
   - Link maintained (quotation_id)
```

---

### 3.2 Sales Order (SO)

**Resource**: `SaleOrderResource`  
**Model**: `SaleOrder`  
**Service**: `SalesOrderService`

**Complete Sales Flow:**
```
Quotation → Sales Order → Warehouse Confirmation → 
Delivery Order → Surat Jalan → Invoice → Customer Receipt
```

**Sales Order Flow:**
```
1. CREATE SO
   Source: From Quotation OR Direct
   
   User Input:
   - Customer
   - Order Date & Expected Delivery
   - Payment Terms
   - Items (Product, Qty, Price, Discount)
   - Branch assignment
   
   Auto-generated:
   - SO Number: SO-YYYYMMDD-XXXX
   - Status: draft

2. APPROVAL WORKFLOW
   Draft → Request Approval → Approved/Rejected
   
   Approval includes:
   - Credit limit checking
   - Stock availability check
   - Price verification
   - Discount authorization

3. STOCK RESERVATION
   When SO approved:
   - Check available stock per product
   - Reserve qty (qty_reserved++)
   - If insufficient stock:
     * Option: Create Purchase Request
     * Alert user
   
4. WAREHOUSE CONFIRMATION
   Warehouse team confirms:
   - Stock physically available
   - Picking completed
   - Packing done
   - Ready for delivery
   
   Status: confirmed

5. CREATE DELIVERY ORDER
   System generates:
   - DO Number
   - Links SO items
   - Assigns warehouse
   - Sets delivery date

6. SHIPMENT (SURAT JALAN)
   - Assign driver & vehicle
   - Print delivery note
   - Customer signature upon receipt
   - Stock movement: sale_out

7. INVOICING
   After delivery confirmed:
   - Create invoice from DO
   - Invoice Number: INV-YYYYMMDD-XXXX
   - Post to AR (Accounts Receivable)
   
   Journal Entry:
   Dr: Accounts Receivable (Customer)
   Cr: Sales Revenue
   
   Dr: COGS
   Cr: Inventory

8. PAYMENT RECEIPT
   Customer pays:
   - Record payment method
   - If partial: Track balance
   - If full: Close invoice
   
   Journal Entry:
   Dr: Cash/Bank
   Cr: Accounts Receivable

9. DEPOSIT HANDLING
   If customer has deposit:
   - Can use deposit for payment
   - Deduct from deposit balance
   - Track usage in DepositLog
   
   If customer pays advance:
   - Create deposit
   - Use in future transactions
```

**SO dengan Deposit:**
```
Customer has Deposit Balance: Rp 10,000,000

Sales Order Total: Rp 5,000,000

Option 1: Use Deposit
  - SO marked as "paid via deposit"
  - Deposit balance reduced: Rp 5,000,000
  - Remaining deposit: Rp 5,000,000
  - No invoice generated (already paid)
  
  Journal:
  Dr: Deposit Liability
  Cr: Sales Revenue

Option 2: Regular Invoice
  - Generate invoice
  - Customer can pay via deposit later
  - Or pay via cash/transfer
```

---

### 3.3 Warehouse Confirmation

**Resource**: `WarehouseConfirmationResource`

**Flow:**
```
SO Approved → Warehouse Receives Notification
     ↓
Warehouse Check Physical Stock
     ↓
Pick Items from Racks
     ↓
Pack Items
     ↓
Confirm in System:
  - All items available: Confirm
  - Some missing: Partial confirm
  - Cannot fulfill: Reject
     ↓
Status updated in SO
     ↓
Proceed to Delivery
```

---

### 3.4 Delivery Order (DO)

**Resource**: `DeliveryOrderResource`  
**Service**: `DeliveryOrderService`

**DO Lifecycle:**
```
Created → Confirmed → Shipped → Delivered → Closed
```

**Flow:**
```
1. CREATE DO
   - Auto from SO or Manual
   - DO Number: DO-YYYYMMDD-XXXX
   - Items from SO
   - Delivery address
   - Expected date

2. APPROVAL LOG
   - Status changes tracked
   - Timestamps recorded
   - User actions logged
   - Comments saved

3. SHIPPING
   - Assign vehicle & driver
   - Generate Surat Jalan
   - Customer contact
   - Delivery route

4. PROOF OF DELIVERY
   - Customer signature
   - Photos (if applicable)
   - Received quantity confirmation
   - Damage notes

5. STOCK UPDATE
   - Stock movement created: sale_out
   - Inventory reduced
   - Warehouse qty updated
   - Cost recorded for COGS
```

---

### 3.5 Invoice & AR Management

**Resources**:
- `InvoiceResource` / `SalesInvoiceResource`
- `AccountReceivableResource`
- `AgeingScheduleResource`

**Invoice Flow:**
```
Delivery Confirmed → Generate Invoice
     ↓
Invoice Data:
  - Invoice Number: INV-YYYYMMDD-XXXX
  - Due Date (based on payment terms)
  - Items & amounts
  - Tax calculation
  - Payment instructions
     ↓
Post to Accounts Receivable
     ↓
Journal Entry (via InvoiceObserver):
  Dr: Accounts Receivable
  Cr: Sales Revenue
  
  Dr: COGS
  Cr: Inventory
     ↓
Customer receives invoice
     ↓
Aging tracking starts
     ↓
Payment collection
```

**Ageing Schedule:**
```
Categorizes AR by age:
  - Current (0-30 days)
  - 31-60 days
  - 61-90 days
  - 91-120 days
  - Over 120 days (bad debt risk)

Report shows:
  - Customer name
  - Invoice numbers
  - Original amount
  - Outstanding balance
  - Days overdue
  - Aging category
  
Filters:
  - By customer
  - By branch
  - By date range
  - By aging bracket
```

---

### 3.6 Customer Receipt (Payment)

**Resource**: `CustomerReceiptResource`

**Payment Methods:**
- Cash
- Bank Transfer
- Cheque
- Deposit Usage
- Credit Card
- Multiple methods (split payment)

**Receipt Flow:**
```
Customer Makes Payment
     ↓
Create Customer Receipt:
  - Receipt Number: RCP-YYYYMMDD-XXXX
  - Customer selection
  - Payment method
  - Amount
  - Bank details (if transfer)
     ↓
Allocate to Invoices:
  - Select which invoices to pay
  - Can pay multiple invoices
  - Can pay partial
  - Remaining as credit/advance
     ↓
Journal Entry (via Observer):
  Dr: Cash/Bank Account
  Cr: Accounts Receivable
  
  If overpayment:
    Cr: Customer Deposit (Liability)
     ↓
Update Invoice Status:
  - If full payment: paid
  - If partial: partial_paid
  - Track balance
     ↓
Print Receipt for customer
```

---

### 3.7 Deposit Management

**Resource**: `DepositResource`  
**Model**: `Deposit`, `DepositLog`

**Deposit Types:**
- Customer Deposit (Advance payment)
- Supplier Deposit (Prepayment for purchases)

**Deposit Flow:**
```
1. CREATE DEPOSIT
   Customer pays advance:
   - Amount
   - Payment method
   - Purpose/notes
   
   Journal:
   Dr: Cash/Bank
   Cr: Customer Deposit (Liability)

2. USE DEPOSIT
   When creating SO/Invoice:
   - Option to use existing deposit
   - Deduct from deposit balance
   - Create DepositLog entry
   
   Journal:
   Dr: Customer Deposit (Liability)
   Cr: Sales Revenue

3. REFUND DEPOSIT
   If customer requests refund:
   - Check available balance
   - Process refund
   - Create journal reversal
   
   Journal:
   Dr: Customer Deposit (Liability)
   Cr: Cash/Bank

4. DEPOSIT TRACKING
   Each transaction logged:
   - Date
   - Type (create/use/refund)
   - Amount
   - Balance after transaction
   - Related document (SO, Invoice, etc.)
   - User who processed
```

**Deposit Summary Page:**
```
Shows:
  - Customer/Supplier name
  - Total deposit balance
  - Recent transactions
  - Available credit
  - Pending usage
  
Filters:
  - By customer/supplier
  - By date range
  - By branch
  - By status (active/used/refunded)
```

```

---

## 🛒 MODUL PROCUREMENT & ACCOUNTS PAYABLE

### 4.1 Order Request (Permintaan Pembelian)

**Resource**: `OrderRequestResource`  
**Model**: `OrderRequest`

**Trigger Sources:**
- Manual request oleh user
- Auto-generated dari Sales Order (saat stock insufficient)
- Auto dari minimum stock level alert
- Production planning requirement

**Flow Order Request:**
```
1. CREATE REQUEST
   User identifies need:
   - Select product(s)
   - Request quantity
   - Required date
   - Purpose/notes
   - Requester department
   
   Auto-number: OR-YYYYMMDD-XXXX
   Status: draft

2. APPROVAL WORKFLOW
   Draft → Pending Approval → Approved/Rejected
   
   Approval by:
   - Department head
   - Purchasing manager
   - Finance (if above threshold)

3. CONVERT TO PURCHASE ORDER
   If approved:
   - Select supplier
   - Get price quotation
   - Negotiate terms
   - Create PO (one-click or manual)
   - Link maintained (order_request_id)

4. TRACKING
   - Request status
   - PO reference
   - Expected vs actual delivery
   - Fulfillment percentage
```

---

### 4.2 Purchase Order (PO)

**Resource**: `PurchaseOrderResource`  
**Model**: `PurchaseOrder`  
**Service**: `PurchaseOrderService`

**Complete Purchase Flow:**
```
Order Request → Purchase Order → Purchase Receipt → 
Quality Control → Stock Inbound → Purchase Invoice → Vendor Payment
```

**PO Workflow:**
```
1. CREATE PO
   Source: From Order Request OR Direct
   
   User Input:
   - Supplier selection
   - Order Date & Expected Delivery
   - Payment Terms
   - Items (Product, Qty, Unit Price)
   - Delivery address
   - Terms & conditions
   
   Auto-generated:
   - PO Number: PO-YYYYMMDD-XXXX
   - Status: draft
   - Created By: Current user

2. APPROVAL WORKFLOW
   Draft → Request Approval → Approved/Rejected
   
   Approval criteria:
   - Budget authorization
   - Supplier credit check
   - Price verification
   - Quantity reasonableness

3. PO ISSUED
   When approved:
   - Email PO to supplier (PDF)
   - Status: issued
   - Awaiting delivery tracking
   - Expected delivery date monitoring

4. RECEIVING PROCESS
   Supplier delivers goods:
   - Create Purchase Receipt
   - Link to PO
   - Record actual qty received
   - Note any discrepancies
   - Status: partial_received or received

5. QUALITY CONTROL
   QC team inspects:
   - Check product quality
   - Verify specifications
   - Accept or Reject items
   - Update received_qty on PO

6. STOCK INBOUND
   For accepted items:
   - Create stock movement: purchase_in
   - Update inventory levels
   - Assign to warehouse & rack
   - Record unit cost
   
   Journal Entry:
   Dr: Inventory (Asset)
   Cr: Accounts Payable

7. INVOICE MATCHING
   3-way matching:
   - PO (ordered qty & price)
   - Purchase Receipt (received qty)
   - Purchase Invoice (invoiced qty & amount)
   
   Verify:
   - Quantities match
   - Prices match
   - Calculations correct
   - If variance: Investigate

8. POSTING TO AP
   Post Purchase Invoice:
   - Update Accounts Payable
   - Track due date
   - Aging starts

9. PAYMENT
   When payment due:
   - Create Vendor Payment
   - Allocate to invoices
   - Record payment method
   - Update AP balance
   
   Journal Entry:
   Dr: Accounts Payable
   Cr: Cash/Bank Account
```

**PO Status Tracking:**
```
draft → approved → issued → partial_received → received → 
partial_invoiced → invoiced → partial_paid → paid → closed
```

---

### 4.3 Purchase Receipt

**Resource**: `PurchaseReceiptResource`  
**Model**: `PurchaseReceipt`  
**Service**: `PurchaseReceiptService`

**Receipt Flow:**
```
1. RECEIVING NOTIFICATION
   Supplier delivers goods to warehouse
   ↓
2. CREATE PURCHASE RECEIPT
   - Link to PO
   - Receipt Number: RN-YYYYMMDD-XXXX
   - Receipt date
   - Supplier delivery note number
   
3. PHYSICAL VERIFICATION
   Warehouse staff:
   - Count items
   - Check packaging
   - Record actual qty received
   - Note damaged/missing items
   
4. SYSTEM ENTRY
   For each line item:
   - Product
   - PO Qty vs Received Qty
   - Unit of Measure
   - Condition notes
   - Location assignment (warehouse, rack)

5. DISCREPANCY HANDLING
   If qty differs from PO:
   - Short delivery: Note reason
   - Over delivery: Check PO terms
   - Damaged goods: Create rejection note
   - Contact supplier if needed

6. SUBMIT TO QC
   - Receipt saved
   - Triggers QC workflow
   - Items quarantined until QC pass
   - Status: pending_qc
```

---

### 4.4 Quality Control (QC)

**Resource**: `QualityControlResource`  
**Model**: `QualityControl`  
**Service**: `QualityControlService`

**QC Types:**
- **Stock QC** - For inventory items
- **Consumable QC** - For supplies/materials
- **Raw Material QC** - For production materials

**QC Workflow:**
```
1. QC ASSIGNMENT
   Purchase Receipt created
   ↓
   Auto-generate QC task:
   - QC Number: QC-YYYYMMDD-XXXX
   - Assign to QC inspector
   - Set inspection deadline
   - Status: pending

2. INSPECTION PROCESS
   QC inspector performs:
   - Visual inspection
   - Measurement verification
   - Specification checking
   - Sample testing (if applicable)
   - Documentation review
   
3. RECORD RESULTS
   For each product:
   - Inspected Qty
   - Pass Qty
   - Fail Qty
   - Defect notes
   - Photos (optional)
   - Inspector name & date

4. DECISION
   A. ACCEPT (PASS)
      - Approved qty moves to stock
      - Status: accepted
      - Update PO received_qty
      - Trigger stock inbound movement
      - Make available for use
   
   B. REJECT (FAIL)
      - Rejected qty segregated
      - Status: rejected
      - Create rejection note
      - Notify supplier
      - Options:
        * Return to supplier
        * Request replacement
        * Negotiate credit note

   C. CONDITIONAL ACCEPT
      - Some pass, some fail
      - Split handling
      - Partial posting

5. POST-QC ACTIONS
   If accepted:
   ↓
   Create Stock Movement:
   - Type: purchase_in
   - Qty: QC passed qty
   - Location: Assigned warehouse
   - Cost: From PO unit price
   ↓
   Update Inventory:
   - Available qty increased
   - Stock value updated
   ↓
   Journal Entry:
   Dr: Inventory
   Cr: GR/IR Clearing (Goods Receipt/Invoice Receipt)
```

**QC Rejection Handling:**
```
Rejected Items → Segregate Physically
     ↓
Notify Supplier → Request Action
     ↓
Supplier Options:
  A. Replace Items
     - New delivery scheduled
     - New QC required
  
  B. Credit Note
     - Reduce invoice amount
     - Update AP
  
  C. Return for Refund
     - Create Purchase Return
     - Reverse stock movement
     - Reverse journal
```

---

### 4.5 Purchase Invoice

**Resource**: `PurchaseInvoiceResource`  
**Model**: `PurchaseInvoice`  
**Observer**: `PurchaseInvoiceObserver`

**Invoice Processing:**
```
1. RECEIVE SUPPLIER INVOICE
   - Invoice date
   - Invoice number (supplier's)
   - Due date (based on terms)
   - Tax invoice number

2. 3-WAY MATCH
   Compare:
   - PO: What was ordered
   - Receipt: What was received
   - Invoice: What's being billed
   
   Check:
   - Quantities match
   - Prices match
   - Calculations correct
   - Taxes correct

3. HANDLE VARIANCES
   If mismatch found:
   - Price variance: Check approvals
   - Qty variance: Investigate with warehouse
   - Tax variance: Verify tax rules
   - Must resolve before posting

4. POST INVOICE
   When matched & approved:
   
   Journal Entry (via Observer):
   Dr: Inventory (for goods)
     OR
   Dr: Expense (for services/consumables)
   Dr: Input VAT (if applicable)
   Cr: Accounts Payable
   
   System auto-generates:
   - Internal invoice number: PINV-YYYYMMDD-XXXX
   - Links to PO & Receipt
   - Updates AP aging
   - Calculates due date

5. TRACK PAYABLES
   - Status: unpaid
   - Due date monitoring
   - Aging category
   - Payment priority
```

---

### 4.6 Vendor Payment

**Resource**: `VendorPaymentResource`  
**Model**: `VendorPayment`

**Payment Methods:**
- Cash
- Bank Transfer
- Cheque
- Deposit Usage (if vendor has prepayment)
- Multiple methods (split payment)

**Payment Flow:**
```
1. PAYMENT SCHEDULING
   Based on:
   - Invoice due dates
   - Payment terms
   - Cash flow planning
   - Vendor priorities
   - Early payment discounts

2. CREATE PAYMENT
   - Payment Number: VP-YYYYMMDD-XXXX
   - Payment date
   - Supplier selection
   - Payment method
   - Bank account (if transfer)

3. ALLOCATE TO INVOICES
   - Select which invoices to pay
   - Can pay multiple invoices in one payment
   - Can pay partial amounts
   - Apply early payment discounts
   - Record payment reference

4. PROCESS PAYMENT
   Journal Entry:
   Dr: Accounts Payable
   Dr: Early Payment Discount (if any)
   Cr: Cash/Bank Account
   
   If using vendor deposit:
   Dr: Accounts Payable
   Cr: Vendor Deposit (Asset)

5. UPDATE RECORDS
   - Invoice status updated:
     * Full payment → paid
     * Partial → partial_paid
   - AP balance reduced
   - Vendor statement updated
   - Payment voucher generated

6. RECONCILIATION
   - Match with bank statement
   - Update bank reconciliation
   - Verify amounts
   - Clear outstanding items
```

**Payment with Deposit:**
```
Vendor has Deposit (Prepayment): Rp 20,000,000

Purchase Invoice Total: Rp 15,000,000

Option: Use Deposit
  - Create payment with type "deposit"
  - Allocate to invoice
  - Deposit reduced: Rp 15,000,000
  - Remaining deposit: Rp 5,000,000
  
  Journal:
  Dr: Accounts Payable
  Cr: Vendor Deposit (Asset)
```

---

### 4.7 Purchase Return

**Resource**: `PurchaseReturnResource`  
**Model**: `PurchaseReturn`  
**Log**: `PurchaseReturnApprovalLogResource`

**Return Reasons:**
- Damaged goods
- Wrong specification
- Excess delivery
- Quality issues
- Order cancellation

**Return Flow:**
```
1. IDENTIFY RETURN ITEMS
   - Select products to return
   - Specify quantity
   - Document reason
   - Take photos (evidence)
   - Get approval to return

2. CREATE RETURN DOCUMENT
   - Return Number: PRET-YYYYMMDD-XXXX OR NR-YYYYMMDD-XXXX
   - Link to original PO
   - Link to Purchase Receipt
   - Return date
   - Items & quantities
   - Reason codes

3. APPROVAL WORKFLOW
   Draft → Pending → Approved/Rejected
   
   Approvers:
   - Warehouse manager
   - Purchasing manager
   - Finance (if credit note needed)
   
   Logged in PurchaseReturnApprovalLog

4. PHYSICAL RETURN
   If approved:
   - Pack items
   - Create delivery note
   - Ship back to supplier
   - Get supplier acknowledgment

5. STOCK ADJUSTMENT
   Create Stock Movement: purchase_return
   - Negative movement
   - Reduce inventory qty
   - Reduce inventory value
   
   Journal Entry:
   Dr: Accounts Payable (or Cash if refund)
   Cr: Inventory

6. AP ADJUSTMENT
   Options:
   A. Credit Note from Supplier
      - Reduce AP balance
      - Apply to future invoices
   
   B. Refund
      - Supplier returns payment
      - Record as cash receipt
   
   C. Replacement
      - New delivery scheduled
      - No financial impact
      - Update PO quantities

7. TRACKING
   - Return status
   - Supplier response
   - Credit note received
   - Refund received
   - Case closed date
```

---

### 4.8 Accounts Payable Management

**Resources:**
- `AccountPayableResource`
- `VendorResource` / `SupplierResource`
- `VendorDepositResource`

**AP Aging Schedule:**
```
Categorizes AP by age:
  - Current (0-30 days)
  - 31-60 days
  - 61-90 days
  - Over 90 days

Report shows:
  - Vendor name
  - Invoice numbers
  - Original amount
  - Outstanding balance
  - Days until due (or overdue)
  - Aging category
  
Filters:
  - By vendor
  - By branch
  - By date range
  - By aging bracket
```

**Vendor Master Data:**
```
Basic Info:
- Vendor code
- Company name
- Tax ID (NPWP)
- Contact person
- Phone, email, address

Financial Terms:
- Payment terms (Net 30, Net 60, etc.)
- Credit limit
- Currency
- Tax status
- Bank account details

Performance Tracking:
- On-time delivery rate
- Quality metrics
- Return rate
- Average lead time
- Price competitiveness
```

**Vendor Deposit (Prepayment):**
```
1. CREATE DEPOSIT
   Company pays advance to supplier:
   - Amount
   - Payment method
   - Purpose
   - Validity period
   
   Journal:
   Dr: Vendor Deposit (Asset)
   Cr: Cash/Bank

2. USE DEPOSIT
   When receiving invoice:
   - Allocate deposit
   - Reduce deposit balance
   - Update usage log
   
   Journal:
   Dr: Accounts Payable
   Cr: Vendor Deposit

3. REFUND/EXPIRY
   - Request refund of unused deposit
   - Or convert to regular payment
```

---

## 📦 MODUL INVENTORY & WAREHOUSE

### 5.1 Stock Management

**Resources:**
- `StockResource`
- `InventoryStockResource`
- `StockMovementResource`

**Stock Movement Types:**
```
Inbound:
- purchase_in (from Purchase Receipt + QC)
- transfer_in (from other warehouse)
- manufacture_in (from Manufacturing/Production)
- adjustment_in (stock opname correction)
- return_in (customer return)

Outbound:
- sale_out (from Delivery Order)
- transfer_out (to other warehouse)
- material_issue (to production/WIP)
- adjustment_out (stock opname correction)
- purchase_return (return to supplier)
```

**Stock Movement Flow:**
```
Transaction Occurs (SO, PO, MO, etc.)
     ↓
Observer Triggered (e.g., InvoiceObserver, MaterialIssueObserver)
     ↓
StockMovement Created:
  - Type
  - Product
  - Qty (positive for in, negative for out)
  - From/To Warehouse
  - From/To Rack
  - Cost per unit
  - Source polymorphic (SO, PO, MO, etc.)
  - User who processed
     ↓
Update Stock Table:
  - available_qty ± qty
  - Calculate new avg_cost (weighted average)
  - Update stock_value
  - Update last_movement_date
     ↓
If Inventory Account:
  Journal Entry:
  
  For Inbound:
  Dr: Inventory
  Cr: GR/IR Clearing OR AP
  
  For Outbound:
  Dr: COGS OR WIP
  Cr: Inventory
     ↓
Stock Card Updated (for Inventory Card report)
```

**Costing Method: Weighted Average**
```php
New Avg Cost = (
  (Current Stock Qty × Current Avg Cost) + 
  (Incoming Qty × Incoming Cost)
) / (Current Stock Qty + Incoming Qty)

Example:
Current: 100 units @ Rp 10,000 = Rp 1,000,000
Receive: 50 units @ Rp 12,000 = Rp 600,000
New Avg: (1,000,000 + 600,000) / 150 = Rp 10,667
```

---

### 5.2 Warehouse & Rack Management

**Resources:**
- `WarehouseResource`
- `RakResource` (Rack/Bin)

**Warehouse Structure:**
```
Company
  └─ Branch(es)
       └─ Warehouse(s)
            └─ Rack(s)/Bin(s)
                 └─ Stock Item(s)
```

**Setup:**
```
1. CREATE WAREHOUSE
   - Warehouse code
   - Warehouse name
   - Assign to branch
   - Address
   - Manager
   - Type (main, transit, consignment)

2. CREATE RACKS
   - Rack code (e.g., A1, B2, C3)
   - Rack name
   - Warehouse assignment
   - Capacity (optional)
   - Type (shelf, pallet, bin)

3. ASSIGN PRODUCTS TO LOCATIONS
   - Product → Warehouse → Rack
   - Can be in multiple locations
   - Track qty per location
   - Default pick location

4. STOCK TRACKING
   Per Product, per Warehouse, per Rack:
   - Available qty
   - Reserved qty (for SO)
   - On-hand qty = Available + Reserved
   - Min stock level
   - Max stock level
   - Reorder point
```

---

### 5.3 Stock Transfer

**Resource**: `StockTransferResource`  
**Model**: `StockTransfer`  
**Service**: `StockTransferService`

**Transfer Types:**
- Between warehouses (same branch)
- Between branches
- To/from consignment locations

**Transfer Flow:**
```
1. CREATE TRANSFER REQUEST
   - Source warehouse
   - Destination warehouse
   - Product(s) & quantities
   - Transfer reason
   - Requested by
   - Expected transfer date
   
   Auto-number: ST-YYYYMMDD-XXXX
   Status: draft

2. APPROVAL
   Draft → Pending Approval → Approved/Rejected
   
   Approvers:
   - Source warehouse manager
   - Destination warehouse manager
   - Branch manager (if inter-branch)

3. PREPARE SHIPMENT
   Source warehouse:
   - Pick items from racks
   - Pack items
   - Create packing list
   - Assign vehicle/courier
   - Status: in_transit

4. STOCK OUT FROM SOURCE
   Create StockMovement: transfer_out
   - Reduce source warehouse qty
   - Status still "reserved" in system
   - Not yet available at destination

5. SHIPMENT
   - Track shipment status
   - Expected arrival date
   - Actual ship date recorded

6. RECEIVE AT DESTINATION
   Destination warehouse:
   - Physical receipt
   - Count items
   - Check condition
   - Create receipt confirmation

7. STOCK IN TO DESTINATION
   Create StockMovement: transfer_in
   - Increase destination warehouse qty
   - Assign to racks
   - Status: completed
   
   Journal Entry (if different COA per warehouse):
   Dr: Inventory - Warehouse B
   Cr: Inventory - Warehouse A

8. VARIANCE HANDLING
   If qty mismatch:
   - Document variance
   - Investigate cause
   - Adjust if needed
   - Create variance report
```

---

### 5.4 Material Fulfillment

**Resource**: `MaterialFulfillmentResource`

**Purpose:**
Memenuhi kebutuhan material untuk produksi dari berbagai sumber

**Flow:**
```
1. PRODUCTION ORDER CREATED
   Manufacturing Order requires materials
   ↓
2. CHECK STOCK AVAILABILITY
   For each BOM component:
   - Check available stock
   - Check warehouse locations
   - Calculate shortfall

3. MATERIAL FULFILLMENT OPTIONS
   A. From Stock
      - Reserve from warehouse
      - Allocate to MO
      - Status: allocated
   
   B. From Purchase
      - If insufficient stock
      - Create Purchase Request
      - Link to MO
      - Wait for delivery
   
   C. From Transfer
      - Transfer from other warehouse
      - Create Stock Transfer
      - Link to MO

4. ALLOCATION
   - Create MaterialFulfillment record
   - Link to Manufacturing Order
   - Product & qty allocated
   - Source warehouse
   - Reserved status
   - Expiry time (if not used)

5. MATERIAL ISSUE
   When production starts:
   - Issue materials to shop floor
   - Create Material Issue document
   - Reduce allocated stock
   - Move to WIP
   - Status: issued

6. TRACKING
   - Allocation vs actual usage
   - Scrap tracking
   - Return unused materials
   - Variance reporting
```

---

### 5.5 Stock Opname (Physical Count)

**Resource**: `StockOpnameResource` (if exists)

**Flow:**
```
1. SCHEDULE COUNT
   - Select warehouse(s)
   - Select product categories
   - Assign count team
   - Set count date
   - Freeze transactions (optional)

2. GENERATE COUNT SHEET
   - List all products in warehouse
   - Current system qty
   - Blank column for physical count
   - Export to Excel/Print

3. PHYSICAL COUNT
   Team counts:
   - Walk through racks
   - Count each product
   - Record actual qty
   - Note damaged items
   - Take photos of discrepancies

4. DATA ENTRY
   - Enter physical count into system
   - System calculates variance
   - Variance = Physical - System

5. VARIANCE ANALYSIS
   For each variance:
   - Investigate cause
   - Determine if adjustment needed
   - Get approval for adjustment
   - Document reason

6. STOCK ADJUSTMENT
   Create Stock Movements:
   
   If Physical > System (found extra):
   - Type: adjustment_in
   - Journal:
     Dr: Inventory
     Cr: Stock Adjustment Gain
   
   If Physical < System (missing stock):
   - Type: adjustment_out
   - Journal:
     Dr: Stock Adjustment Loss
     Cr: Inventory

7. RECONCILIATION REPORT
   - Total variance value
   - Accuracy percentage
   - Problem areas identified
   - Action items
   - Approval signatures
```

---

### 5.6 Inventory Card & Reporting

**Resources:**
- `InventoryCardResource`
- Stock Summary Report
- Stock Movement Report
- Slow-Moving Stock Report
- Stock Value Report

**Inventory Card (Kartu Stock):**
```
Shows detailed transaction history per product:

Product: Widget ABC
Warehouse: Main Warehouse
Period: Jan 2025

Date       | Ref          | In  | Out | Balance | Cost   | Value
-----------|--------------|-----|-----|---------|--------|----------
2025-01-01 | Opening Bal  |     |     | 100     | 10,000 | 1,000,000
2025-01-05 | PO-001       | 50  |     | 150     | 10,000 | 1,500,000
2025-01-10 | SO-045       |     | 20  | 130     | 10,000 | 1,300,000
2025-01-15 | ADJ-IN-002   | 5   |     | 135     | 10,000 | 1,350,000
2025-01-20 | SO-050       |     | 30  | 105     | 10,000 | 1,050,000
2025-01-31 | Ending Bal   |     |     | 105     | 10,000 | 1,050,000

Costing Method: Weighted Average
```

**Stock Movement Report:**
```
Shows all movements across warehouses:

Filters:
- Product
- Warehouse
- Movement Type
- Date Range
- User

Displays:
- Movement date & time
- Type (in/out/transfer)
- Qty
- From/To location
- Source document
- User
- Running balance
```

**Stock Value Report:**
```
Shows inventory valuation:

Product      | Warehouse | Qty | Avg Cost | Total Value
-------------|-----------|-----|----------|------------
Widget ABC   | Main      | 105 | 10,000   | 1,050,000
Widget XYZ   | Main      | 200 | 15,000   | 3,000,000
...
TOTAL INVENTORY VALUE                    | 50,000,000

Broken down by:
- Warehouse
- Product category
- Product type
- ABC classification
```

---

## 🏭 MODUL MANUFACTURING

### 6.1 Product Classification

**Resource**: `ProductResource`  
**Model**: `Product`

**Product Types untuk Manufacturing:**
```
1. RAW MATERIAL (Bahan Baku)
   - is_raw_material = true
   - Default COA: 1140.01 (Persediaan Bahan Baku)
   - Used in BOM as components
   - Tracked in inventory
   
2. WORK IN PROGRESS (Barang Dalam Proses)
   - Default COA: 1140.02 (Persediaan BDP)
   - Temporary account during production
   - Accumulates material + labor + overhead costs
   - Cleared when production completed

3. FINISHED GOODS (Barang Jadi)
   - is_manufacture = true
   - Default COA: 1140.03 (Persediaan Barang Jadi)
   - Has BOM defined
   - Result of production process
   - Ready for sale

4. CONSUMABLES (Bahan Pembantu)
   - Not in BOM but used in production
   - Expensed directly
   - Not capitalized to inventory
```

**Product Setup for Manufacturing:**
```
1. Define Raw Materials
   - Create products with is_raw_material = true
   - Set COA to 1140.01
   - Define UOM
   - Set min/max stock levels

2. Define Finished Goods
   - Create products with is_manufacture = true
   - Set COA to 1140.03
   - Will have BOM attached

3. Set Cost Allocation
   - Material cost: From BOM
   - Labor cost: Per hour or per unit
   - Overhead cost: Fixed or variable
```

---

### 6.2 Bill of Materials (BOM)

**Resource**: `BillOfMaterialResource`  
**Model**: `BillOfMaterial`  
**Service**: `BillOfMaterialService`

**BOM Structure:**
```
Finished Product: Chair (1 unit)
├── Raw Materials:
│   ├── Wood (2 units @ Rp 50,000) = Rp 100,000
│   ├── Screws (10 pcs @ Rp 500) = Rp 5,000
│   └── Varnish (0.5 liter @ Rp 20,000) = Rp 10,000
├── Labor Cost: Rp 25,000
└── Overhead Cost: Rp 10,000
────────────────────────────────────────
TOTAL COST PER UNIT: Rp 150,000
```

**BOM Setup Flow:**
```
1. CREATE BOM
   - Select finished product
   - Set quantity (usually 1)
   - Define effective date
   - Status: draft

2. ADD MATERIALS (Repeater)
   For each component:
   - Select raw material product
   - Input quantity required
   - Auto-fetch current cost
   - Calculate line total
   
   System auto-calculates:
   - Total material cost
   - Updates on every change

3. ADD LABOR & OVERHEAD
   - Labor cost per unit
   - Labor hours
   - Overhead allocation method:
     * Fixed per unit
     * Percentage of material
     * Per labor hour

4. CALCULATE TOTAL COST
   BillOfMaterialService::recalculateTotalCost()
   
   Total = SUM(materials) + labor + overhead

5. APPROVE BOM
   - Review calculations
   - Approve for production use
   - Status: active
   - Can have multiple versions
   - Only one active version per product
```

**BOM Versioning:**
```
Product: Chair

Version 1.0 (Active)
- Material cost: Rp 115,000
- Labor: Rp 25,000
- Overhead: Rp 10,000
- Total: Rp 150,000
- Effective: 2025-01-01

Version 1.1 (Draft)
- Updated material (cheaper wood)
- Material cost: Rp 100,000
- Labor: Rp 25,000
- Overhead: Rp 10,000
- Total: Rp 135,000
- Pending approval
```

---

### 6.3 Production Planning

**Resource**: `ProductionPlanResource`  
**Model**: `ProductionPlan`

**Planning Flow:**
```
1. FORECAST DEMAND
   Based on:
   - Sales orders
   - Historical data
   - Market trends
   - Customer forecasts

2. CHECK CAPACITY
   - Machine availability
   - Labor availability
   - Material availability
   - Lead times

3. CREATE PRODUCTION PLAN
   - Select finished products
   - Target quantities
   - Production schedule
   - Priority levels
   - Resource allocation

4. MATERIAL REQUIREMENT PLANNING (MRP)
   For each finished product:
   - Get active BOM
   - Calculate material needs
   - Qty needed = Production qty × BOM qty
   - Check stock availability
   - Generate purchase requests if needed

5. APPROVE PLAN
   - Review resource allocation
   - Confirm schedule
   - Approve for execution
   - Status: approved

6. GENERATE MANUFACTURING ORDERS
   - Create MO from plan
   - One MO per product/batch
   - Link to production plan
   - Ready for execution
```

---

### 6.4 Manufacturing Order (MO)

**Resource**: `ManufacturingOrderResource`  
**Model**: `ManufacturingOrder`  
**Service**: `ManufacturingService`

**Complete Manufacturing Flow:**
```
Production Plan → Manufacturing Order → Material Issue → 
Production → Quality Check → Finished Goods Completion → Stock In
```

**MO Lifecycle:**
```
1. CREATE MO
   Source: From Production Plan OR Direct
   
   Input:
   - Finished product
   - Target quantity
   - BOM reference (auto-selected if only one active)
   - Production date
   - Expected completion date
   - Assigned work center/line
   
   Auto-generated:
   - MO Number: MO-YYYYMMDD-XXXX
   - Status: draft
   - Material requirements (from BOM)

2. APPROVAL & RELEASE
   Draft → Approved → Released
   
   - Review material availability
   - Check capacity
   - Approve for production
   - Release to shop floor

3. MATERIAL RESERVATION
   For each BOM component:
   - Reserve stock
   - Allocate to MO
   - Update MaterialFulfillment
   - If shortage: Alert & create PR

4. MATERIAL ISSUE
   Shop floor requests materials:
   - Create Material Issue (MI-YYYYMMDD-XXXX)
   - Link to MO
   - Issue type: issue
   - List materials from BOM
   - Actual qty issued (may differ from BOM)
   
   Observer triggers:
   - Stock Movement: material_issue (outbound)
   - Journal Entry:
     Dr: 1140.02 BDP (Work in Progress)
     Cr: 1140.01 Raw Materials
   
   Status: in_progress

5. PRODUCTION EXECUTION
   Shop floor performs work:
   - Track progress
   - Record actual labor hours
   - Record scrap/waste
   - Quality checks during process
   - Update completion %

6. MATERIAL RETURN (if any)
   If excess materials:
   - Create Material Issue with type: return
   - Return Number: MR-YYYYMMDD-XXXX
   - Reverse journal:
     Dr: 1140.01 Raw Materials
     Cr: 1140.02 BDP

7. LABOR & OVERHEAD ALLOCATION
   ManufacturingJournalService::allocateLaborAndOverhead()
   
   Journal:
   Dr: 1140.02 BDP
   Cr: Accrued Payroll (for labor)
   Cr: Manufacturing Overhead

8. PRODUCTION COMPLETION
   When finished:
   - Record actual qty produced
   - Record actual qty scrapped
   - Final quality inspection
   - Calculate total production cost
   
   Status: finished

9. FINISHED GOODS COMPLETION
   Create FinishedGoodsCompletion:
   - Link to MO
   - Qty completed
   - Total cost from BDP
   - Unit cost = Total BDP cost / Qty produced
   
   ManufacturingJournalService::generateJournalForProductionCompletion()
   
   Journal:
   Dr: 1140.03 Finished Goods
   Cr: 1140.02 BDP
   
   Stock Movement: manufacture_in
   - Add to finished goods inventory
   - At calculated unit cost

10. CLOSE MO
    - All materials accounted
    - All costs allocated
    - Stock updated
    - Variance analyzed
    - Status: completed
```

---

### 6.5 Material Issue

**Resource**: `MaterialIssueResource`  
**Model**: `MaterialIssue`  
**Observer**: `MaterialIssueObserver`

**Issue Types:**
- **issue** - Issue materials to production (BDP)
- **return** - Return unused materials from production

**Material Issue Flow:**
```
1. CREATE MATERIAL ISSUE
   - Link to Manufacturing Order
   - Issue type: issue or return
   - Issue date
   - Auto-number: MI-YYYYMMDD-XXXX (issue) or MR-YYYYMMDD-XXXX (return)

2. ADD MATERIALS (Repeater)
   - Auto-loads from BOM (if issue)
   - Can modify quantities
   - Select actual products issued
   - Record warehouse/rack source

3. SAVE AS DRAFT
   - Status: draft
   - No stock impact yet
   - No journal entries yet
   - Can edit

4. COMPLETE/POST
   Change status to: completed
   
   MaterialIssueObserver triggers:
   
   A. For ISSUE type:
      Stock Movement: material_issue
      - Reduce raw material inventory
      - Source: MO
      
      Journal Entry:
      Dr: 1140.02 BDP
      Cr: 1140.01 Raw Materials
      (Amount = SUM of issued materials at cost)
   
   B. For RETURN type:
      Stock Movement: material_return
      - Increase raw material inventory
      
      Journal Entry (Reversal):
      Dr: 1140.01 Raw Materials
      Cr: 1140.02 BDP

5. TRACK USAGE
   - Compare BOM standard vs actual
   - Calculate material variance
   - Identify waste/scrap
   - Update MO progress
```

---

### 6.6 Production Tracking

**Resource**: `ProductionResource`  
**Model**: `Production`

**Track:**
```
1. PRODUCTION START
   - MO released
   - Materials issued
   - Start date/time
   - Operator assigned
   - Machine assigned

2. PROGRESS TRACKING
   - Completion percentage
   - Qty completed vs target
   - Time spent vs estimated
   - Quality checkpoints
   - Downtime tracking

3. SCRAP & WASTE
   - Qty scrapped
   - Scrap reason
   - Scrap cost allocation
   - Rework if applicable

4. QUALITY CHECKS
   - In-process inspection
   - Defect tracking
   - Rework orders
   - Acceptance criteria

5. COMPLETION
   - Final count
   - Good units
   - Defective units
   - Completion date/time
   - Actual vs planned variance
```

---

### 6.7 Finished Goods Completion

**Resource**: `FinishedGoodsCompletionResource`  
**Model**: `FinishedGoodsCompletion`  
**Service**: `ManufacturingJournalService`

**Completion Flow:**
```
1. PRODUCTION FINISHED
   MO status = finished
   All materials issued
   All labor/overhead allocated

2. CALCULATE TOTAL COST
   Query BDP (1140.02) for this MO:
   - Material costs (from material issues)
   - Labor costs (from allocations)
   - Overhead costs (from allocations)
   
   Total BDP Cost = Materials + Labor + Overhead

3. CREATE FINISHED GOODS COMPLETION
   - Link to MO
   - Qty completed (good units)
   - Qty scrapped
   - Total cost
   - Unit cost = Total / Qty completed

4. POST TO FINISHED GOODS
   ManufacturingJournalService::generateJournalForProductionCompletion()
   
   Journal Entry:
   Dr: 1140.03 Finished Goods (at unit cost × qty)
   Cr: 1140.02 BDP (clear WIP)

5. STOCK MOVEMENT
   Create Stock Movement: manufacture_in
   - Product: Finished good
   - Qty: Completed qty
   - Cost: Calculated unit cost
   - Warehouse: Finished goods warehouse
   - Source: MO

6. UPDATE INVENTORY
   - Add to finished goods stock
   - Update weighted average cost
   - Make available for sale

7. SCRAP HANDLING
   If scrap exists:
   - Record scrap qty
   - Allocate scrap cost
   
   Journal:
   Dr: Manufacturing Scrap Expense
   Cr: 1140.02 BDP

8. CLOSE MO
   - All BDP cleared
   - Status: completed
   - Cost variance analysis
   - Performance metrics
```

**Example Calculation:**
```
MO-001: Produce 100 Chairs

BDP Accumulation:
- Materials issued: Rp 11,500,000
- Labor allocated: Rp 2,500,000
- Overhead allocated: Rp 1,000,000
- Total BDP: Rp 15,000,000

Production Result:
- Good units: 95
- Scrapped: 5

Unit Cost = Rp 15,000,000 / 95 = Rp 157,895

Finished Goods Entry:
Dr: 1140.03 Finished Goods  Rp 15,000,000
Cr: 1140.02 BDP              Rp 15,000,000

Note: Scrap cost absorbed by good units
```

---

### 6.8 Manufacturing Reports

**Reports:**
- Production Summary Report
- Material Usage Report
- WIP (BDP) Report
- Manufacturing Variance Report
- Scrap & Waste Report

**Production Summary:**
```
Period: October 2025

Product    | Planned | Produced | Scrap | Efficiency
-----------|---------|----------|-------|------------
Chair      | 100     | 95       | 5     | 95%
Table      | 50      | 48       | 2     | 96%
Desk       | 30      | 30       | 0     | 100%

Total Material Cost: Rp 50,000,000
Total Labor Cost: Rp 15,000,000
Total Overhead: Rp 8,000,000
Total Production Cost: Rp 73,000,000
```

**Material Usage Report:**
```
Shows actual vs standard (BOM) usage:

Material   | Standard | Actual  | Variance | %
-----------|----------|---------|----------|----
Wood       | 200 units| 210     | +10      | +5%
Screws     | 1000 pcs | 980     | -20      | -2%
Varnish    | 50 L     | 52 L    | +2       | +4%

Variance Analysis:
- Favorable (negative): Under-usage
- Unfavorable (positive): Over-usage
```

**WIP (BDP) Report:**
```
Shows in-progress production value:

MO Number  | Product | Materials | Labor | Overhead | Total WIP
-----------|---------|-----------|-------|----------|----------
MO-001     | Chair   | 5,000,000 | 1,000 | 500,000  | 6,500,000
MO-002     | Table   | 3,000,000 | 750   | 300,000  | 4,050,000

Total WIP Balance: Rp 10,550,000
(Should match 1140.02 BDP account balance)
```

## Procurement & Accounts Payable
### Workflow Overview
1. **Order Request (`OrderRequestResource`)** — Internal requisition initiates vendor sourcing and sets required date/warehouse
2. **Purchase Order (`PurchaseOrderResource`)** — `PurchaseOrderService` issues `PO-` numbers, calculates totals, links to requisitions, and supports approval/close/completed status transitions
3. **Purchase Receipt (`PurchaseReceiptResource`)** — `PurchaseReceiptService` generates `RN-` numbers, logs received quantities per item, and awaits QC validation
4. **Quality Control (`QualityControlResource`)** — `QualityControlService` creates QC records from receipts, pushes accepted quantities to stock (`purchase_in` movement), or issues returns for rejects; completes PO when totals met
5. **Purchase Invoice (`PurchaseInvoiceResource`)** — Invoices derived from receipts/PO items; `VendorPaymentDetailObserver` ensures postings update AP balance
6. **Vendor Payment (`VendorPaymentResource`)** — Handles multi-invoice settlement, integrates with cash/bank modules, and posts payment journals
7. **Purchase Return (`PurchaseReturnResource`)** — Auto `NR-` numbering, reverses stock/AR where required, updates AP balances

### Supporting Components
- `AccountPayableResource` and ageing schedules provide outstanding vendor balances with branch filters
- Commands like `AutomatePurchaseReturn` streamline recurring adjustments
- `QualityControlService::checkPenerimaanBarang` triggers PO completion notifications via `HelperController`

## Inventory & Logistics
### Workflow Overview
1. **Master Setup** — Warehouses (`WarehouseResource`), racks (`RakResource`), and inventory products defined via product catalog
2. **Stock Inbound** — From purchase receipts, QC acceptance, production completion; logged as `purchase_in`, `manufacture_in`, etc. in `StockMovement`
3. **Stock Outbound** — Sales shipments, material issues, adjustments; recorded per movement type to support valuation (HPP, inventory card)
4. **Stock Transfer (`StockTransferResource`)** — Request → approve path; `StockTransferService::approveStockTransfer` generates paired `transfer_out`/`transfer_in` movements and updates status to Approved
5. **Material Fulfillment** — `MaterialFulfillmentResource` tracks issued vs required BOM quantities; `MaterialIssueResource` (issue/return) affects BDP and raw material inventory
6. **Warehouse Confirmation & Delivery** — Ensures physical verification before outbound; integrates with shipping modules

### Monitoring Tools
- `InventoryStockResource` surfaces real-time quantity/value by warehouse/rack
- `StockMovementResource` provides chronological ledger; `AuditInventoryConsistency` command validates movement integrity
- `InventoryCardResource` generates product-level running balances, mirroring financial ledger for audit parity

## Manufacturing Lifecycle
### Workflow Overview
1. **Product Classification (`ProductResource`)** — Toggles `is_raw_material` / `is_manufacture` assign COA 1140.01/1140.03; manual override allowed for special cases
2. **Formula Setup (`BillOfMaterialResource`)** — Repeater for material items plus labor/overhead fields; live `total_cost` updates via `BillOfMaterialService`
3. **Production Planning (`ProductionPlanResource` & `ManufacturingOrderResource`)** — Plan capacity, schedule MO with BOM reference and target quantity
4. **Material Issue (`MaterialIssueResource`)** — Auto-number `MI-/MR-`; issue type moves materials to BDP, return type reverses; repeater loads BOM defaults; observer triggers journal posting when status = completed
5. **Shop Floor Execution (`ProductionResource`)** — Tracks progress from draft → in_progress → finished; triggers `ManufacturingJournalService::generateJournalForProductionCompletion`
6. **Finished Goods Completion (`FinishedGoodsCompletionResource`)** — Uses total material + labor + overhead to move cost from BDP to finished goods inventory (journal Dr 1140.03 Cr 1140.02) and records stock in `manufacture_in`
7. **Optional Allocation (`ManufacturingJournalService::allocateLaborAndOverhead`)** — Periodic manual entries to debit BDP for labor/overhead if not captured in BOM

### Documentation & Testing
- `MANUFACTURING_FEATURE_IMPLEMENTATION.md`, `MANUFACTURING_SUMMARY.md`, `FITUR_MANUFAKTUR_COMPLETE.md`, and `MANUFACTURING_FEATURE_DOCUMENTATION.md` detail schema, journal logic, and end-to-end test checklist
- Testing checklist includes BOM cost validation, material issue journal, production completion balancing, and BDP ledger reconciliation

````

## Inventory & Logistics
### Workflow Overview
1. **Master Setup** — Warehouses (`WarehouseResource`), racks (`RakResource`), and inventory products defined via product catalog
2. **Stock Inbound** — From purchase receipts, QC acceptance, production completion; logged as `purchase_in`, `manufacture_in`, etc. in `StockMovement`
3. **Stock Outbound** — Sales shipments, material issues, adjustments; recorded per movement type to support valuation (HPP, inventory card)
4. **Stock Transfer (`StockTransferResource`)** — Request → approve path; `StockTransferService::approveStockTransfer` generates paired `transfer_out`/`transfer_in` movements and updates status to Approved
5. **Material Fulfillment** — `MaterialFulfillmentResource` tracks issued vs required BOM quantities; `MaterialIssueResource` (issue/return) affects BDP and raw material inventory
6. **Warehouse Confirmation & Delivery** — Ensures physical verification before outbound; integrates with shipping modules

### Monitoring Tools
- `InventoryStockResource` surfaces real-time quantity/value by warehouse/rack
- `StockMovementResource` provides chronological ledger; `AuditInventoryConsistency` command validates movement integrity
- `InventoryCardResource` generates product-level running balances, mirroring financial ledger for audit parity

## Manufacturing Lifecycle
### Workflow Overview
1. **Product Classification (`ProductResource`)** — Toggles `is_raw_material` / `is_manufacture` assign COA 1140.01/1140.03; manual override allowed for special cases
2. **Formula Setup (`BillOfMaterialResource`)** — Repeater for material items plus labor/overhead fields; live `total_cost` updates via `BillOfMaterialService`
3. **Production Planning (`ProductionPlanResource` & `ManufacturingOrderResource`)** — Plan capacity, schedule MO with BOM reference and target quantity
4. **Material Issue (`MaterialIssueResource`)** — Auto-number `MI-/MR-`; issue type moves materials to BDP, return type reverses; repeater loads BOM defaults; observer triggers journal posting when status = completed
5. **Shop Floor Execution (`ProductionResource`)** — Tracks progress from draft → in_progress → finished; triggers `ManufacturingJournalService::generateJournalForProductionCompletion`
6. **Finished Goods Completion (`FinishedGoodsCompletionResource`)** — Uses total material + labor + overhead to move cost from BDP to finished goods inventory (journal Dr 1140.03 Cr 1140.02) and records stock in `manufacture_in`
7. **Optional Allocation (`ManufacturingJournalService::allocateLaborAndOverhead`)** — Periodic manual entries to debit BDP for labor/overhead if not captured in BOM

### Documentation & Testing
- `MANUFACTURING_FEATURE_IMPLEMENTATION.md`, `MANUFACTURING_SUMMARY.md`, `FITUR_MANUFAKTUR_COMPLETE.md`, and `MANUFACTURING_FEATURE_DOCUMENTATION.md` detail schema, journal logic, and end-to-end test checklist
- Testing checklist includes BOM cost validation, material issue journal, production completion balancing, and BDP ledger reconciliation

## Finance & General Ledger
### Core Components
- `ChartOfAccountResource` manages COA hierarchy, normal balance, and opening balances; ledger views accessible via infolist component
- `JournalEntry` captures double-entry postings from every module with polymorphic `source_type/source_id`
- Observers (Invoice, VendorPaymentDetail, Material Issue, Customer Receipt) ensure automatic journal creation and cleanup

### Cash & Bank Flow
1. **Cash/Bank Transaction (`CashBankTransactionResource`)** — Records cash in/out, bank in/out; `CashBankService::postTransaction` posts journal entries Dr/Cr to account vs offset COA
2. **Bank Transfer (`CashBankTransferResource`)** — `CashBankService::postTransfer` creates cross-account journal, dispatches `TransferPosted` for reconciliation updates
3. **Reconciliation (`BankReconciliationResource`)** — Matches statements vs ledger; relies on accurate transaction postings and statuses
4. **Deposit & Advance Payments** — `DepositResource` with observer handles creation, usage, and reversal, tying to customer/vendor workflows

### Ledger & Reporting Links
- `LEDGER_BOOK_FEATURE.md` + `BUKU_BESAR_USER_GUIDE.md` explain running balance formulas per account type and how the Filament ledger component operates
- Balance Sheet, P&L, and other financial statements read aggregated journal data filtered by branch/project via report services

## Fixed Assets Module
### Asset Lifecycle Flow
1. **Asset Registration (`AssetResource`)** — Input purchase/usage dates, cost, salvage, useful life, and COA mappings (asset, accumulated depreciation, expense)
2. **Depreciation Schedule** — `AssetDepreciationService::generateAllMonthlyDepreciation` (via `asset:depreciate` command or UI action) posts monthly journal Dr expense / Cr accumulated, updates book value
3. **History Management** — Relation manager lists depreciation entries, supports manual adjustments or reversal when errors occur
4. **Disposal/Status Changes** — Asset statuses (active, disposed, fully depreciated) keep schedule aligned with operational reality

### Integration
- Journal entries feed the ledger and P&L; accumulated depreciation flows into Balance Sheet via COA 1220.xx
- Asset module ties into cash/bank when acquisition recorded, ensuring CAPEX reflected in cash flow reporting

## Reporting & Analytics
### Reporting Pipeline
1. **Configuration** — Report-specific tables (`cash_flow_sections/items`, `hpp_prefixes`, `hpp_overhead_items`) define aggregation rules and COA prefixes
2. **Data Extraction** — Services query journals, cash-bank transactions, stock movements, and receipts with filters (branch, project, cash accounts)
3. **Computation** — Each report assembles sections (e.g., Cash Flow inflow/outflow, HPP raw materials/labor/overhead) and calculates totals/net change
4. **Presentation** — Filament report resources render tables, offer filters, and export to PDF/Excel; DOMPDF views are validated using diagnostic routes/commands to avoid encoding issues

### Key Reports
- **Cash Flow (`CashFlowResource`)** — Direct method with optional asset adjustments, breakdown metadata for audit trail
- **HPP (`HppResource`)** — Cost of goods manufactured combining raw material balances, direct labor, overhead, WIP movement
- **Inventory Card (`InventoryCardResource`)** — Product-level ledger aligning stock movements with valuation
- **Balance Sheet / P&L (`BalanceSheetResource`, `ProfitAndLossResource`)** — Traditional financial statements sourced from aggregated journal entries

## Master Data & Security
### Master Data Catalog
- Branches (`CabangResource`), warehouses, racks, tax settings, currencies, UOMs, and product categories must be established before transactions
- Partner entities (customer, supplier, driver, vehicle) enrich orders, shipments, and logistics planning
- COA seeding (`ManufacturingCoaSeeder`, asset COA seeders) ensures financial mappings available for automation

### Security & Audit
- `UserResource`, `RoleResource`, and `PermissionResource` leverage spatie/permission for granular access
- `GlobalActivityObserver` logs create/update/delete actions; activitylog config defines channels and pruning
- Approval logs (delivery order, purchase) and observer-driven notifications support compliance and traceability

## Automation & Support Utilities
### Automation Hooks
- Domain observers monitor lifecycle events: material issues (journal generation), stock movements (value calc), deposits, invoices, vendor payments
- Services encapsulate repeatable logic (production, quotation, tax, branch) reusable across resources, commands, and APIs
- Events like `TransferPosted` provide extension points for reconciliation or integrations (e.g., banking modules)

### Maintenance Utilities
- Console commands cover data hygiene (`FixUtf8Data`), audit (`ReportScanUtf8`, `AuditInventoryConsistency`), onboarding (`CreateTestData`, `MakeService`), and synchronization (`SyncArApCommand`)
- Diagnostic routes (e.g., `dev/reports/cash-flow/diag`) validate UTF-8 fidelity and template readiness for PDF exports
- Factories and seeders (`CabangSeeder`, product/warehouse seeds in docs) accelerate QA/UAT environment setup

## Suggested Next Steps
- Execute end-to-end scenario tests (sales, procurement, manufacturing, cash/bank) to confirm journal postings, stock balances, and report outputs stay aligned across modules
- Build consolidated SOP/playbook referencing this overview plus module-specific docs for user training and onboarding
- Prioritize automated test coverage for critical flows (journal generation, stock movement, COA posting) to guard against regressions

AI Imporvement
---

## 🧠 **AI Functional Improvements untuk ERP System**

### 1️⃣ **AI di Procurement & Supplier Management**

* **Supplier Scorecard AI 2.0:**
  Gunakan Machine Learning untuk menilai supplier berdasarkan:

  * *On-time delivery rate, reject rate, lead time consistency, harga historis,* dan *complaint frequency*.
  * Hasilkan *Supplier Reliability Index* otomatis setiap bulan.
* **Predictive Procurement:**
  AI merekomendasikan kapan dan berapa banyak barang dibeli agar biaya total minimal (gabung tren pembelian + forecast demand + fluktuasi harga).
* **Price Anomaly Detection:**
  AI mendeteksi jika harga PO jauh di atas rata-rata supplier lain untuk barang serupa.

---

### 2️⃣ **AI di Sales & Customer**

* **AI Sales Forecast:**
  Prediksi permintaan berdasarkan histori, tren musiman, dan event (misal: libur, promo).
* **Customer Churn Prediction:**
  AI mendeteksi pelanggan yang berisiko berhenti order (berdasarkan frekuensi pembelian, keterlambatan bayar, kepuasan).
* **Customer Segmentation:**
  Kelompokkan pelanggan secara otomatis (high-value, loyal, at-risk).
* **Recommendation Engine:**
  Sarankan produk “biasa dibeli bersamaan” seperti sistem e-commerce.

---

### 3️⃣ **AI di Inventory & Supply Chain**

* **Demand Forecasting + Seasonality AI:**
  Menggunakan model ARIMA atau LSTM untuk memprediksi kebutuhan stok 30–90 hari ke depan.
* **Inventory Optimization AI:**
  Menganalisis *safety stock, reorder point, dan lead time* untuk mengurangi kelebihan stok.
* **Anomaly Detection di Gudang:**
  AI mendeteksi jika ada perbedaan antara data sistem dan fisik (misal: shrinkage, salah input).
* **AI-based Auto Replenishment:**
  Sistem langsung membuat draft PO ke supplier saat stok diprediksi menipis.

---

### 4️⃣ **AI di Accounting & Finance**

* **AI Fraud Detection:**
  Mendeteksi transaksi abnormal seperti duplikasi invoice, pengeluaran tak wajar, atau approval out-of-pattern.
* **Smart Reconciliation:**
  AI bantu mencocokkan transaksi bank dan sistem tanpa manual checking.
* **Expense Classification:**
  AI otomatis kategorikan biaya dari invoice/email (tanpa input manual).
* **Predictive Cashflow:**
  Menebak arus kas masuk/keluar 30 hari ke depan berdasarkan histori dan invoice aging.

---

### 5️⃣ **AI di HR & Payroll**

* **AI Attendance & Productivity Analytics:**
  Analisis korelasi antara kehadiran, keterlambatan, dan output kerja.
* **Performance Prediction:**
  Model AI menilai potensi karyawan tinggi berdasar KPI, feedback, dan perilaku kerja.
* **AI Recruiter:**
  Otomatis screening CV kandidat (keyword, pengalaman, kecocokan posisi).
* **HR Chatbot:**
  Karyawan bisa tanya: *“Sisa cuti saya berapa?”* atau *“Slip gaji bulan lalu?”* langsung dijawab bot.

---

### 6️⃣ **AI di Analytics & Dashboard**

* **Natural Language Query (NLQ):**
  User bisa tanya langsung seperti *“Berapa total penjualan bulan ini dibanding bulan lalu?”*
* **AI Summary Generator:**
  Menyajikan insight otomatis, misalnya: *“Sales turun 12% karena stok SKU A habis minggu lalu.”*
* **Predictive KPI Alerts:**
  AI kirim notifikasi sebelum KPI jatuh (misal: gross margin turun >10%).
* **Explainable AI (XAI):**
  Jelaskan *alasan di balik skor supplier atau prediksi churn pelanggan* agar keputusan tetap transparan.

---

### 7️⃣ **AI di Automation & Workflow**

* **Smart Approval Flow:**
  AI belajar dari pola keputusan sebelumnya → bisa otomatis merekomendasikan approval/reject.
* **Document Intelligence (OCR + NLP):**
  Baca dan input otomatis data dari invoice, PO, delivery order.
* **Email/Chat Sentiment Analysis:**
  Deteksi pelanggan marah atau puas dari tone pesan.
* **AI Task Prioritization:**
  Bantu tim tahu pekerjaan mana yang paling mendesak berdasarkan deadline & dampak finansial.

---

### 8️⃣ **AI Layer untuk Business Intelligence**

* **Unified AI Dashboard:** semua data (finance, sales, HR, stock) disatukan dalam satu “Smart Dashboard”.
* **Scenario Simulation:** bisa tanya “apa yang terjadi jika harga bahan naik 5%?” → AI buat simulasi otomatis.
* **Voice Assistant (optional):** integrasi voice command (“Tampilkan laporan cashflow minggu ini”).
* **Auto Report Generator:** sistem kirim laporan ringkas mingguan ke email/WhatsApp manajemen secara otomatis.