# Implementasi Fitur Manufaktur - Analisis & Rencana

## Ringkasan Kebutuhan dari PDF

### 1. Klasifikasi Produk & COA
- **Bahan Baku**: Produk yang digunakan untuk memproduksi → COA 1140.01
- **Barang Jadi**: Produk hasil produksi → COA 1140.03  
- **Barang Dalam Proses**: Status sementara saat produksi → COA 1140.02

### 2. Formula Produksi (Bill of Materials)
✅ Sudah ada - perlu penambahan:
- Field untuk Biaya Tenaga Kerja (Labor Cost)
- Field untuk Biaya Overhead Pabrik (Overhead Cost)
- Total biaya = Bahan Baku + Tenaga Kerja + Overhead

### 3. Rencana Produksi (Manufacturing Order)
✅ Sudah ada - sudah memiliki struktur yang sesuai

### 4. Pengambilan Bahan Baku (Material Issue) ❌ BELUM ADA
Perlu dibuat:
- Model: MaterialIssue
- Tipe: Ambil Barang / Retur Barang
- Relasi ke Manufacturing Order
- **Jurnal Otomatis**:
  ```
  Dr. 1140.02 Persediaan Barang dalam Proses  xxx
      Cr. 1140.01 Persediaan Bahan Baku         xxx
  ```

### 5. Pemenuhan Bahan Baku (Material Fulfillment)
Tracking:
- Apakah bahan baku tersedia 100%
- Apakah bahan baku sudah terambil 100%

### 6. Penyelesaian Barang Jadi (Production Completion)
✅ Sudah ada (Production model) - perlu penambahan:
- **Jurnal Otomatis**:
  ```
  Dr. 1140.03 Persediaan Barang Jadi         xxx (BB + TKL + BOP)
      Cr. 1140.02 Persediaan Barang dalam Proses  xxx
  ```

### 7. Alokasi Biaya TKL & BOP ke BDP
Perlu jurnal manual/otomatis untuk mencatat:
```
Dr. 1140.02 BDP - Tenaga Kerja Langsung  xxx
Dr. 1140.02 BDP - Biaya Overhead Pabrik  xxx
    Cr. Kas/Utang/Beban                   xxx
```

## Status Model & Resource yang Ada

### ✅ Sudah Implementasi:
1. **Product** (`app/Models/Product.php`)
   - Field `is_manufacture` sudah ada
   - Perlu tambah: `is_raw_material`, `inventory_coa_id`

2. **BillOfMaterial** (`app/Models/BillOfMaterial.php`)
   - Struktur dasar sudah ada
   - Perlu tambah: `labor_cost`, `overhead_cost`, `total_cost`

3. **ManufacturingOrder** (`app/Models/ManufacturingOrder.php`)
   - Sudah lengkap dengan material tracking

4. **Production** (`app/Models/Production.php`)
   - Struktur dasar sudah ada
   - Perlu integrasi jurnal otomatis

### ❌ Belum Implementasi:
1. **MaterialIssue** - untuk pengambilan/retur bahan baku
2. **Jurnal Entry Automation** - untuk tracking BDP
3. **COA Assignment Logic** - otomatis assign COA berdasarkan tipe produk

## Rencana Implementasi

### Phase 1: Update Product Model
- [ ] Tambah field `is_raw_material` boolean
- [ ] Tambah field `inventory_coa_id` (foreign key ke chart_of_accounts)
- [ ] Migration untuk update tabel products
- [ ] Update ProductResource form dengan COA selection
- [ ] Logic: 
  - Jika `is_raw_material = true` → auto assign ke COA 1140.01
  - Jika `is_manufacture = true` → auto assign ke COA 1140.03

### Phase 2: Update BillOfMaterial
- [ ] Tambah field `labor_cost` (Biaya Tenaga Kerja)
- [ ] Tambah field `overhead_cost` (Biaya Overhead Pabrik)
- [ ] Tambah field `total_cost` (calculated)
- [ ] Migration untuk update tabel bill_of_materials
- [ ] Update BillOfMaterialResource form
- [ ] Add calculation method untuk total cost

### Phase 3: Create MaterialIssue Model & Resource
- [ ] Create MaterialIssue model dengan fields:
  - `issue_number` (auto-generated)
  - `manufacturing_order_id` (FK)
  - `issue_date`
  - `type` (enum: 'issue', 'return')
  - `status` (enum: 'draft', 'completed')
  - `notes`
- [ ] Create MaterialIssueItem model (detail items)
  - `material_issue_id` (FK)
  - `product_id` (FK - bahan baku)
  - `quantity`
  - `uom_id`
  - `cost_per_unit`
  - `total_cost`
- [ ] Create migration
- [ ] Create MaterialIssueResource (Filament)
- [ ] Create MaterialIssueService untuk handle jurnal

### Phase 4: Implement Journal Entry Automation
- [ ] Create MaterialIssueService dengan method:
  - `generateJournalForIssue()` → Dr. BDP, Cr. Bahan Baku
  - `generateJournalForReturn()` → Dr. Bahan Baku, Cr. BDP
- [ ] Create ProductionService dengan method:
  - `generateJournalForCompletion()` → Dr. Barang Jadi, Cr. BDP
  - `allocateLaborAndOverhead()` → Dr. BDP (TKL+BOP), Cr. Beban
- [ ] Integration dengan JournalEntry model yang sudah ada

### Phase 5: Create Seeder for COA
- [ ] Seeder untuk COA Persediaan:
  - 1140.01 - Persediaan Bahan Baku
  - 1140.02 - Persediaan Barang dalam Proses
  - 1140.03 - Persediaan Barang Jadi

### Phase 6: Dashboard & Reports
- [ ] Widget untuk monitoring:
  - Material Availability
  - WIP Status
  - Production Completion Rate
- [ ] Report Buku Besar BDP

## Contoh Flow Lengkap

```
1. Setup Product:
   - Product A (Bahan Baku) → COA 1140.01
   - Product B (Barang Jadi) → COA 1140.03

2. Buat Formula (BOM):
   - Produk: Product B
   - Bahan Baku: Product A (10 unit @ Rp 1.000.000)
   - Tenaga Kerja: Rp 3.000.000
   - Overhead: Rp 2.000.000
   - Total: Rp 15.000.000

3. Buat Rencana Produksi (MO):
   - Manufacturing Order #001
   - Produk: Product B (1.000 unit)
   - Tanggal: 7 Oct - 14 Oct 2025

4. Issue Bahan Baku:
   - Ambil Product A dari gudang
   - Journal Entry otomatis:
     Dr. 1140.02 BDP  10.000.000
         Cr. 1140.01 Bahan Baku  10.000.000

5. Alokasi TKL & BOP (Manual/Periodik):
   - Journal Entry:
     Dr. 1140.02 BDP - TKL  3.000.000
     Dr. 1140.02 BDP - BOP  2.000.000
         Cr. Kas/Beban  5.000.000
   - Saldo BDP = 15.000.000

6. Produksi Selesai:
   - Finish Production #001
   - Journal Entry otomatis:
     Dr. 1140.03 Barang Jadi  15.000.000
         Cr. 1140.02 BDP  15.000.000
   - Saldo BDP = 0
   - Saldo Barang Jadi = 15.000.000
```

## COA yang Dibutuhkan

```
1140    PERSEDIAAN
1140.01 Persediaan Bahan Baku
1140.02 Persediaan Barang dalam Proses  
1140.03 Persediaan Barang Jadi

6311-6314  Beban Penyusutan (untuk TKL & BOP bisa pakai akun beban lain)
```

## Dependencies
- ✅ JournalEntry model (sudah ada)
- ✅ ChartOfAccount model (sudah ada)
- ✅ Product model (sudah ada)
- ✅ ManufacturingOrder model (sudah ada)

## Timeline Estimasi
- Phase 1: 2 jam
- Phase 2: 1 jam
- Phase 3: 4 jam
- Phase 4: 4 jam
- Phase 5: 30 menit
- Phase 6: 2 jam

**Total: ~14 jam**

## Catatan Penting
1. Jurnal entry harus menggunakan double-entry bookkeeping
2. Setiap movement harus tercatat di JournalEntry
3. Perhitungan BDP harus balance (Debit = Kredit)
4. COA assignment harus otomatis berdasarkan product type
5. Material Issue harus support partial issue (tidak harus 100%)
