# Dokumentasi Fitur Manufaktur

## Overview
Sistem manufaktur ini mengimplementasikan proses produksi lengkap dengan pencatatan jurnal akuntansi otomatis sesuai standar akuntansi manufaktur.

## Fitur yang Telah Diimplementasikan

### 1. ✅ Klasifikasi Produk dengan COA
**Models Updated:** `Product`

**Fields Baru:**
- `is_raw_material` (boolean) - Menandakan produk sebagai bahan baku
- `inventory_coa_id` (foreign key) - Link ke Chart of Account untuk persediaan

**COA yang Tersedia:**
- `1140` - PERSEDIAAN (Parent)
- `1140.01` - Persediaan Bahan Baku
- `1140.02` - Persediaan Barang dalam Proses (WIP/BDP)
- `1140.03` - Persediaan Barang Jadi

**Logic:**
- Jika `is_raw_material = true` → assign ke COA 1140.01
- Jika `is_manufacture = true` → assign ke COA 1140.03

---

### 2. ✅ Bill of Materials (Formula Produksi) - Enhanced
**Model:** `BillOfMaterial`

**Fields Baru:**
- `labor_cost` (decimal) - Biaya Tenaga Kerja Langsung
- `overhead_cost` (decimal) - Biaya Overhead Pabrik
- `total_cost` (decimal) - Total Biaya Produksi

**Methods:**
```php
// Calculate total cost: Material + Labor + Overhead
$bom->calculateTotalCost(); // returns float

// Update and save total cost
$bom->updateTotalCost();
```

**Struktur BOM:**
```
BOM untuk Product X (1000 unit):
├── Bahan Baku:
│   ├── Material A: 10 unit × Rp 1.000.000 = Rp 10.000.000
│   └── Material B: 5 unit × Rp 500.000 = Rp 2.500.000
├── Tenaga Kerja: Rp 3.000.000
├── Overhead: Rp 2.000.000
└── TOTAL: Rp 17.500.000
```

---

### 3. ✅ Material Issue (Pengambilan Bahan Baku)
**Model Baru:** `MaterialIssue`, `MaterialIssueItem`

**Fields MaterialIssue:**
- `issue_number` - Nomor dokumen (auto-generated)
- `manufacturing_order_id` - FK ke Manufacturing Order
- `warehouse_id` - Gudang asal
- `issue_date` - Tanggal pengambilan
- `type` - Enum: 'issue' (Ambil) / 'return' (Retur)
- `status` - Enum: 'draft' / 'completed'
- `total_cost` - Total biaya bahan
- `notes` - Catatan tambahan
- `created_by`, `approved_by` - User tracking

**Fields MaterialIssueItem:**
- `material_issue_id` - FK
- `product_id` - Bahan baku yang diambil
- `quantity` - Jumlah yang diambil
- `uom_id` - Satuan
- `warehouse_id`, `rak_id` - Lokasi
- `cost_per_unit` - Harga per unit
- `total_cost` - Total (qty × cost_per_unit)

**Relationships:**
```php
$materialIssue->manufacturingOrder
$materialIssue->items
$materialIssue->journalEntry // polymorphic
```

**Scopes:**
```php
MaterialIssue::issueType()->get(); // Hanya pengambilan
MaterialIssue::returnType()->get(); // Hanya retur
MaterialIssue::completed()->get(); // Hanya yang selesai
```

---

### 4. ✅ Manufacturing Journal Service
**Service:** `App\Services\ManufacturingJournalService`

#### Method: `generateJournalForMaterialIssue()`
**Digunakan untuk:** Pengambilan bahan baku dari gudang ke produksi

**Jurnal Otomatis:**
```
Dr. 1140.02 Persediaan Barang dalam Proses    xxx
    Cr. 1140.01 Persediaan Bahan Baku          xxx
```

**Usage:**
```php
use App\Services\ManufacturingJournalService;

$service = new ManufacturingJournalService();
$service->generateJournalForMaterialIssue($materialIssue);
```

**Requirements:**
- `$materialIssue->type` harus 'issue'
- `$materialIssue->status` harus 'completed'

---

#### Method: `generateJournalForMaterialReturn()`
**Digunakan untuk:** Retur bahan baku kembali ke gudang

**Jurnal Otomatis:**
```
Dr. 1140.01 Persediaan Bahan Baku              xxx
    Cr. 1140.02 Persediaan Barang dalam Proses xxx
```

**Usage:**
```php
$service->generateJournalForMaterialReturn($materialIssue);
```

**Requirements:**
- `$materialIssue->type` harus 'return'
- `$materialIssue->status` harus 'completed'

---

#### Method: `generateJournalForProductionCompletion()`
**Digunakan untuk:** Penyelesaian produksi (barang jadi)

**Jurnal Otomatis:**
```
Dr. 1140.03 Persediaan Barang Jadi             xxx (BB + TKL + BOP)
    Cr. 1140.02 Persediaan Barang dalam Proses xxx
```

**Usage:**
```php
$service->generateJournalForProductionCompletion($production);
```

**Requirements:**
- `$production->status` harus 'finished'
- Product harus memiliki BOM yang aktif
- Total cost dihitung dari: BOM total cost × Manufacturing Order quantity

---

#### Method: `allocateLaborAndOverhead()`
**Digunakan untuk:** Alokasi biaya TKL & BOP ke BDP (manual/periodik)

**Jurnal Otomatis:**
```
Dr. 1140.02 BDP - TKL & BOP                    xxx
    Cr. Beban/Kas                               xxx
```

**Usage:**
```php
use Carbon\Carbon;

$service->allocateLaborAndOverhead(
    laborCost: 3000000,
    overheadCost: 2000000,
    reference: 'ALLOC-001',
    date: Carbon::now(),
    expenseCoa: 123, // ID COA Beban (optional)
    description: 'Alokasi biaya produksi bulan Oktober'
);
```

---

#### Method: `getBDPBalance()`
**Digunakan untuk:** Mengecek saldo BDP saat ini

**Usage:**
```php
$bdpBalance = $service->getBDPBalance(); // returns float
// Result: Rp 5.000.000 (jika BDP masih ada sisa)
```

---

#### Method: `getBDPTransactions()`
**Digunakan untuk:** Melihat detail transaksi BDP

**Usage:**
```php
$transactions = $service->getBDPTransactions(); // returns Collection
foreach ($transactions as $transaction) {
    echo $transaction->date . ': ' . $transaction->description;
    echo 'Debit: ' . $transaction->debit;
    echo 'Credit: ' . $transaction->credit;
}
```

---

## Flow Lengkap: Dari Bahan Baku ke Barang Jadi

### Contoh Kasus
Perusahaan akan memproduksi 1.000 unit **Product A** dengan rincian:
- Bahan Baku (Material X): 50 kg @ Rp 200.000/kg = Rp 10.000.000
- Tenaga Kerja Langsung: Rp 3.000.000
- Biaya Overhead Pabrik: Rp 2.000.000
- **Total Biaya Produksi: Rp 15.000.000**

---

### Step 1: Setup Product & COA
```php
// Product: Material X (Bahan Baku)
$materialX = Product::create([
    'name' => 'Material X',
    'sku' => 'MAT-X-001',
    'is_raw_material' => true,
    'is_manufacture' => false,
    'inventory_coa_id' => ChartOfAccount::where('code', '1140.01')->first()->id,
    'cost_price' => 200000,
    // ... fields lain
]);

// Product: Product A (Barang Jadi)
$productA = Product::create([
    'name' => 'Product A',
    'sku' => 'PROD-A-001',
    'is_raw_material' => false,
    'is_manufacture' => true,
    'inventory_coa_id' => ChartOfAccount::where('code', '1140.03')->first()->id,
    // ... fields lain
]);
```

---

### Step 2: Buat Bill of Materials (Formula)
```php
$bom = BillOfMaterial::create([
    'code' => 'BOM-001',
    'nama_bom' => 'Formula Produk A',
    'product_id' => $productA->id,
    'quantity' => 1000, // menghasilkan 1000 unit
    'labor_cost' => 3000000,
    'overhead_cost' => 2000000,
    'is_active' => true,
]);

// Tambahkan material items
BillOfMaterialItem::create([
    'bill_of_material_id' => $bom->id,
    'product_id' => $materialX->id,
    'quantity' => 50, // 50 kg
    'uom_id' => UnitOfMeasure::where('name', 'KG')->first()->id,
]);

// Update total cost
$bom->updateTotalCost(); // = 10.000.000 + 3.000.000 + 2.000.000 = 15.000.000
```

**Tidak ada jurnal di tahap ini.**

---

### Step 3: Buat Manufacturing Order (Rencana Produksi)
```php
$mo = ManufacturingOrder::create([
    'mo_number' => 'MO-2025-001',
    'product_id' => $productA->id,
    'quantity' => 1000,
    'status' => 'in_progress',
    'start_date' => Carbon::parse('2025-10-07'),
    'end_date' => Carbon::parse('2025-10-14'),
    'warehouse_id' => 1,
]);
```

**Tidak ada jurnal di tahap ini.**

---

### Step 4: Issue Bahan Baku (Pengambilan dari Gudang)
```php
$materialIssue = MaterialIssue::create([
    'issue_number' => 'MI-2025-001',
    'manufacturing_order_id' => $mo->id,
    'warehouse_id' => 1,
    'issue_date' => Carbon::now(),
    'type' => 'issue',
    'status' => 'draft',
]);

// Tambahkan items
MaterialIssueItem::create([
    'material_issue_id' => $materialIssue->id,
    'product_id' => $materialX->id,
    'quantity' => 50,
    'uom_id' => UnitOfMeasure::where('name', 'KG')->first()->id,
    'cost_per_unit' => 200000,
    'total_cost' => 10000000, // 50 × 200.000
]);

// Update total dan complete
$materialIssue->updateTotalCost();
$materialIssue->update(['status' => 'completed']);

// Generate jurnal otomatis
$service = new ManufacturingJournalService();
$service->generateJournalForMaterialIssue($materialIssue);
```

**Jurnal Otomatis:**
```
Tanggal: 7 Oktober 2025
Referensi: MI-2025-001

Dr. 1140.02 Persediaan Barang dalam Proses    Rp 10.000.000
    Cr. 1140.01 Persediaan Bahan Baku          Rp 10.000.000

Keterangan: Pengambilan bahan baku untuk produksi - MO-2025-001
```

**Saldo BDP saat ini: Rp 10.000.000**

---

### Step 5: Alokasi Biaya TKL & BOP (Manual/Periodik)
```php
$service->allocateLaborAndOverhead(
    laborCost: 3000000,
    overheadCost: 2000000,
    reference: 'ALLOC-OCT-2025',
    date: Carbon::now(),
    description: 'Alokasi biaya TKL & BOP untuk MO-2025-001'
);
```

**Jurnal Otomatis:**
```
Tanggal: 7 Oktober 2025
Referensi: ALLOC-OCT-2025

Dr. 1140.02 Persediaan Barang dalam Proses    Rp 5.000.000
    Cr. Beban/Kas                               Rp 5.000.000

Keterangan: Alokasi biaya TKL & BOP untuk MO-2025-001
```

**Saldo BDP saat ini: Rp 15.000.000** (10jt + 5jt)

---

### Step 6: Produksi Selesai (Finish Production)
```php
$production = Production::create([
    'production_number' => 'PROD-2025-001',
    'manufacturing_order_id' => $mo->id,
    'production_date' => Carbon::now(),
    'status' => 'finished',
]);

// Generate jurnal otomatis
$service->generateJournalForProductionCompletion($production);
```

**Jurnal Otomatis:**
```
Tanggal: 7 Oktober 2025
Referensi: PROD-2025-001

Dr. 1140.03 Persediaan Barang Jadi             Rp 15.000.000
    Cr. 1140.02 Persediaan Barang dalam Proses Rp 15.000.000

Keterangan: Penyelesaian produksi - MO-2025-001 (Product A)
```

**Saldo BDP saat ini: Rp 0** (15jt - 15jt)
**Saldo Barang Jadi: Rp 15.000.000**

---

## Buku Besar BDP (T-Account)

```
┌─────────────────────────────────────────────────────────────┐
│         Barang Dalam Proses (1140.02)                      │
├────────────────────────┬───────────────────────────────────┤
│ DEBIT                  │ KREDIT                            │
├────────────────────────┼───────────────────────────────────┤
│ Issue Bahan Baku       │ Produksi Selesai                  │
│ Rp 10.000.000          │ Rp 15.000.000                     │
│                        │                                   │
│ Alokasi TKL & BOP      │                                   │
│ Rp 5.000.000           │                                   │
├────────────────────────┼───────────────────────────────────┤
│ Total: Rp 15.000.000   │ Total: Rp 15.000.000              │
├────────────────────────┴───────────────────────────────────┤
│ SALDO AKHIR: Rp 0                                          │
└─────────────────────────────────────────────────────────────┘
```

---

## Checking BDP Balance

```php
use App\Services\ManufacturingJournalService;

$service = new ManufacturingJournalService();

// Get current balance
$balance = $service->getBDPBalance();
echo "Saldo BDP saat ini: Rp " . number_format($balance, 0, ',', '.');

// Get all transactions
$transactions = $service->getBDPTransactions();
foreach ($transactions as $tx) {
    echo sprintf(
        "%s | %s | Dr: %s | Cr: %s | %s\n",
        $tx->date->format('d/m/Y'),
        $tx->reference,
        number_format($tx->debit, 0, ',', '.'),
        number_format($tx->credit, 0, ',', '.'),
        $tx->description
    );
}
```

---

## Database Schema

### Products Table (Updated)
```sql
ALTER TABLE products ADD COLUMN is_raw_material BOOLEAN DEFAULT FALSE;
ALTER TABLE products ADD COLUMN inventory_coa_id BIGINT UNSIGNED NULL;
ALTER TABLE products ADD FOREIGN KEY (inventory_coa_id) REFERENCES chart_of_accounts(id);
```

### Bill of Materials Table (Updated)
```sql
ALTER TABLE bill_of_materials ADD COLUMN labor_cost DECIMAL(15,2) DEFAULT 0;
ALTER TABLE bill_of_materials ADD COLUMN overhead_cost DECIMAL(15,2) DEFAULT 0;
ALTER TABLE bill_of_materials ADD COLUMN total_cost DECIMAL(15,2) DEFAULT 0;
```

### Material Issues Table (New)
```sql
CREATE TABLE material_issues (
    id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    issue_number VARCHAR(255) UNIQUE,
    manufacturing_order_id BIGINT UNSIGNED,
    warehouse_id BIGINT UNSIGNED NULL,
    issue_date DATE,
    type ENUM('issue', 'return') DEFAULT 'issue',
    status ENUM('draft', 'completed') DEFAULT 'draft',
    total_cost DECIMAL(15,2) DEFAULT 0,
    notes TEXT NULL,
    created_by BIGINT UNSIGNED NULL,
    approved_by BIGINT UNSIGNED NULL,
    approved_at TIMESTAMP NULL,
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    deleted_at TIMESTAMP NULL
);
```

### Material Issue Items Table (New)
```sql
CREATE TABLE material_issue_items (
    id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    material_issue_id BIGINT UNSIGNED,
    product_id BIGINT UNSIGNED,
    uom_id BIGINT UNSIGNED,
    warehouse_id BIGINT UNSIGNED NULL,
    rak_id BIGINT UNSIGNED NULL,
    quantity DECIMAL(15,2),
    cost_per_unit DECIMAL(15,2) DEFAULT 0,
    total_cost DECIMAL(15,2) DEFAULT 0,
    notes TEXT NULL,
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    deleted_at TIMESTAMP NULL
);
```

---

## Testing

### Test Material Issue Journal
```php
// In Tinker or Test
use App\Models\MaterialIssue;
use App\Services\ManufacturingJournalService;

$mi = MaterialIssue::find(1);
$service = new ManufacturingJournalService();

try {
    $service->generateJournalForMaterialIssue($mi);
    echo "Journal created successfully!\n";
    
    // Check journals
    $journals = JournalEntry::where('source_type', MaterialIssue::class)
        ->where('source_id', $mi->id)
        ->get();
    
    foreach ($journals as $j) {
        echo sprintf(
            "COA: %s | Dr: %s | Cr: %s\n",
            $j->coa->code,
            $j->debit,
            $j->credit
        );
    }
} catch (\Exception $e) {
    echo "Error: " . $e->getMessage();
}
```

---

## Next Steps (Recommended)

### Phase 1: Create Filament Resources ⏳
- [ ] MaterialIssueResource (with item repeater)
- [ ] Update ProductResource (add COA selection)
- [ ] Update BillOfMaterialResource (add labor & overhead fields)
- [ ] Update ProductionResource (add button to generate journal)

### Phase 2: Automation & Observers 
- [ ] Observer untuk auto-generate journal saat Material Issue completed
- [ ] Observer untuk auto-generate journal saat Production finished
- [ ] Auto-assign COA saat Product created based on type

### Phase 3: Dashboard & Reports
- [ ] Widget: BDP Balance
- [ ] Widget: Material Availability per MO
- [ ] Report: Buku Besar BDP
- [ ] Report: Manufacturing Cost Analysis

### Phase 4: Inventory Integration
- [ ] Update InventoryStock saat Material Issue
- [ ] Update InventoryStock saat Production Complete
- [ ] Stock reservation untuk Manufacturing Orders

---

## Troubleshooting

### BDP Balance Tidak Balance
**Symptom:** Saldo BDP minus atau tidak sesuai

**Solusi:**
1. Pastikan semua Material Issue sudah di-allocate TKL & BOP
2. Check dengan:
```php
$service = new ManufacturingJournalService();
$balance = $service->getBDPBalance();
$transactions = $service->getBDPTransactions();

// Analisa setiap transaksi
foreach ($transactions as $tx) {
    // Cek apakah ada yang missing
}
```

### Journal Tidak Ter-generate
**Symptom:** Material Issue/Production selesai tapi tidak ada jurnal

**Solusi:**
1. Pastikan status = 'completed' atau 'finished'
2. Manual trigger:
```php
$service->generateJournalForMaterialIssue($materialIssue);
// atau
$service->generateJournalForProductionCompletion($production);
```

---

## Support & Contact
For questions or issues, please refer to:
- Implementation Plan: `MANUFACTURING_FEATURE_IMPLEMENTATION.md`
- Service Class: `app/Services/ManufacturingJournalService.php`
- Models: `app/Models/MaterialIssue.php`, `app/Models/MaterialIssueItem.php`

---

**Last Updated:** 7 Oktober 2025
**Version:** 1.0.0
**Status:** Phase 1-4 Complete ✅ | Phase 5-6 Pending ⏳
