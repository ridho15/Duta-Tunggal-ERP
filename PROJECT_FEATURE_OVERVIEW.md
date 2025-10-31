# Project Feature Landscape

## Platform Structure
- Laravel + Filament deliver modular admin screens via `app/Filament/Resources`, grouping UI by domain (Sales, Purchasing, Manufacturing, Finance, Reports)
- Service classes in `app/Services` coordinate business rules, numbering patterns, and journal postings so Filament pages stay thin
- Observers (Journal, Material Issue, Stock Movement, Deposit, Invoice) and domain events (`TransferPosted`) enforce automation, audit logs, and cross-module sync
- Console commands (`asset:depreciate`, `ReportPdfDryRun`, `SyncArApCommand`, etc.) cover scheduled jobs, data hygiene, and report diagnostics
- DOMPDF exports, Livewire actions, and seeded COA scaffolding bind transactional flows to financial statements and printable outputs

### Cross-Cutting Flow
1. **Master Data Prep** — Seed branches, COA, warehouses, racks, taxes, and UOMs (`CabangSeeder`, `ManufacturingCoaSeeder`, manual setup via resources)
2. **Transaction Capture** — Users operate Filament resources per module; resources call services for validation, numbering, and journal prep
3. **Automation Hooks** — Observers/services post stock movements, journal entries, and status transitions immediately after key state changes
4. **Reporting Layer** — Cash flow, HPP, ledger, and inventory card services query journals, stock, and configuration tables for analytics
5. **Export & Audit** — DOMPDF views plus dev diagnostics ensure printable statements; activity logs and approval records document user actions

## Sales & Accounts Receivable
### Workflow Overview
1. **Quotation (`QuotationResource`)** — Draft pricing and validity; status drives conversion eligibility to sales order
2. **Sales Order (`SalesOrderResource`)** — Auto-number `RN-YYYYMMDD-XXXX`; `SalesOrderService` updates totals, manages approval (request → approve/reject), and can spawn linked purchase orders when stock is insufficient
3. **Warehouse Confirmation (`WarehouseConfirmationResource`)** — Confirms pick/pack before delivery, ensuring reserved stock is allocated
4. **Delivery Order (`DeliveryOrderResource`)** — `DeliveryOrderService` issues `DO-` numbers, logs status history (`DeliveryOrderApprovalLogResource`), and requires warehouse confirmation prior to release
5. **Surat Jalan & Shipment (`SuratJalanResource`, `DriverResource`, `VehicleResource`)** — Final shipping document with driver/vehicle assignment
6. **Invoice (`InvoiceResource`)** — `InvoiceService` issues `INV-` numbering; `InvoiceObserver` ensures GL entries sync with AR ageing
7. **Customer Receipt (`CustomerReceiptResource`)** — Records payment by method (Cash/Bank/Transfer/Deposit); observers update deposits and reduce AR
8. **Deposit Handling** — Embedded workflow in `SalesOrderService::titipSaldo` and deposit resources maintains advance payments and usage logs

### Supporting Components
- `AccountReceivableResource`, `AgeingScheduleResource`, and AR reports surface outstanding balances per branch/customer
- `CustomerReceiptItemObserver` and `InvoiceObserver` sync journal entries, ensuring ledger accuracy
- `OrderRequestResource` acts upstream when SO needs procurement; `ReturnProductResource` handles returns impact on AR and stock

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