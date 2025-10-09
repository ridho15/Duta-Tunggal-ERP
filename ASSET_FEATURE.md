# Fitur Manajemen Aset Tetap (Fixed Assets)

## Deskripsi
Sistem manajemen aset tetap dengan perhitungan penyusutan otomatis menggunakan metode garis lurus (straight-line depreciation).

## Fitur Utama

### 1. Manajemen Aset
- **Input Data Aset:**
  - Nama Barang
  - Tanggal Beli
  - Tanggal Pakai
  - Biaya Aset (Purchase Cost)
  - Nilai Sisa (Salvage Value)
  - Umur Manfaat Aset (dalam tahun)
  
- **Chart of Accounts (COA):**
  - **Aset:** Pilihan COA untuk aset tetap (1210.01 - 1210.04)
    - 1210.01: PERALATAN KANTOR (OE)
    - 1210.02: PERLENGKAPAN KANTOR (FF)
    - 1210.03: KENDARAAN
    - 1210.04: BANGUNAN
    
  - **Akumulasi Penyusutan:** COA untuk akumulasi penyusutan (1220.01 - 1220.04)
    - 1220.01: AKUMULASI BIAYA PENYUSUTAN PERALATAN KANTOR (OE)
    - 1220.02: AKUMULASI BIAYA PENYUSUTAN PERLENGKAPAN KANTOR (FF)
    - 1220.03: AKUMULASI BIAYA PENYUSUTAN KENDARAAN
    - 1220.04: AKUMULASI BIAYA PENYUSUTAN BANGUNAN
    
  - **Beban Penyusutan:** COA untuk beban penyusutan (6311 - 6314)
    - 6311: BIAYA PENYUSUTAN PERALATAN KANTOR (OE)
    - 6312: BIAYA PENYUSUTAN PERLENGKAPAN KANTOR (FF)
    - 6313: BIAYA PENYUSUTAN KENDARAAN
    - 6314: BIAYA PENYUSUTAN BANGUNAN

### 2. Perhitungan Penyusutan Otomatis

**Rumus:**
```
Penyusutan Tahunan = (Biaya Aset - Nilai Sisa) / Umur Manfaat Aset
Penyusutan Bulanan = Penyusutan Tahunan / 12
```

**Contoh:**
- Biaya Aset: Rp 15.000.000
- Nilai Sisa: Rp 1.000.000
- Umur Manfaat: 5 tahun

```
Nilai yang Dapat Disusutkan = 15.000.000 - 1.000.000 = 14.000.000
Penyusutan Tahunan = 14.000.000 / 5 = 2.800.000
Penyusutan Bulanan = 2.800.000 / 12 = 233.333,33
```

### 3. History Penyusutan
- Mencatat setiap transaksi penyusutan bulanan
- Menampilkan:
  - Tanggal penyusutan
  - Periode (bulan dan tahun)
  - Nilai penyusutan
  - Total akumulasi penyusutan
  - Nilai buku (book value)
  - Status (tercatat/dibatalkan)

### 4. Jurnal Otomatis
Setiap penyusutan akan otomatis membuat jurnal entry:

**Debit:** Beban Penyusutan (Expense COA)
**Credit:** Akumulasi Penyusutan (Contra Asset COA)

**Contoh Jurnal:**
```
Tanggal: 31 Oktober 2025
Referensi: DEP-202510-1
Deskripsi: Penyusutan Komputer Desktop Dell OptiPlex untuk bulan October 2025

Debit:
  6311 - BIAYA PENYUSUTAN PERALATAN KANTOR (OE)    Rp 233.333,33

Credit:
  1220.01 - AKUMULASI BIAYA PENYUSUTAN PERALATAN KANTOR (OE)    Rp 233.333,33
```

## Cara Menggunakan

### Setup Awal

1. **Seed COA untuk Aset:**
```bash
php artisan db:seed --class=AssetCoaSeeder
```

2. **Seed Contoh Data Aset:**
```bash
php artisan db:seed --class=AssetExampleSeeder
```

### Menambah Aset Baru

1. Buka menu **Finance > Aset Tetap**
2. Klik tombol **Create**
3. Isi form:
   - Informasi aset (nama, tanggal, biaya, dll)
   - Pilih COA yang sesuai
   - Sistem akan otomatis menghitung penyusutan
4. Klik **Save**

### Generate Penyusutan Bulanan

**Menggunakan Command (Manual):**
```bash
# Generate penyusutan untuk bulan ini
php artisan asset:depreciate

# Generate penyusutan untuk tanggal tertentu
php artisan asset:depreciate --date=2025-10-31
```

**Menggunakan Interface (Via Action Button):**
1. Buka halaman **Aset Tetap**
2. Pilih aset yang ingin dihitung penyusutannya
3. Klik action **Hitung Penyusutan**

### Melihat History Penyusutan

1. Buka halaman detail aset (klik View pada tabel)
2. Scroll ke bagian **History Penyusutan**
3. Di sini Anda dapat:
   - Melihat semua transaksi penyusutan
   - Menambah penyusutan manual
   - Mengedit/menghapus penyusutan

## Database Schema

### Tabel: `assets`
```sql
- id
- name (varchar)
- purchase_date (date)
- usage_date (date)
- purchase_cost (decimal)
- salvage_value (decimal)
- useful_life_years (integer)
- asset_coa_id (foreign key)
- accumulated_depreciation_coa_id (foreign key)
- depreciation_expense_coa_id (foreign key)
- annual_depreciation (decimal)
- monthly_depreciation (decimal)
- accumulated_depreciation (decimal)
- book_value (decimal)
- status (varchar: active, disposed, fully_depreciated)
- notes (text)
- created_at, updated_at, deleted_at
```

### Tabel: `asset_depreciations`
```sql
- id
- asset_id (foreign key)
- depreciation_date (date)
- period_month (integer)
- period_year (integer)
- amount (decimal)
- accumulated_total (decimal)
- book_value (decimal)
- journal_entry_id (foreign key, nullable)
- status (varchar: recorded, reversed)
- notes (text)
- created_at, updated_at, deleted_at
```

## Models

### Asset Model
**File:** `app/Models/Asset.php`

**Relationships:**
- `assetCoa()` - COA untuk aset
- `accumulatedDepreciationCoa()` - COA untuk akumulasi penyusutan
- `depreciationExpenseCoa()` - COA untuk beban penyusutan
- `depreciationEntries()` - History penyusutan

**Methods:**
- `calculateDepreciation()` - Hitung penyusutan
- `updateAccumulatedDepreciation()` - Update total akumulasi

### AssetDepreciation Model
**File:** `app/Models/AssetDepreciation.php`

**Relationships:**
- `asset()` - Aset yang disusutkan
- `journalEntry()` - Jurnal yang terkait

## Services

### AssetDepreciationService
**File:** `app/Services/AssetDepreciationService.php`

**Methods:**
- `generateMonthlyDepreciation(Asset $asset, Carbon $date)` - Generate penyusutan untuk satu aset
- `generateAllMonthlyDepreciation(Carbon $date)` - Generate penyusutan untuk semua aset aktif
- `createJournalEntries(...)` - Buat jurnal entry untuk penyusutan
- `reverseDepreciation(AssetDepreciation $depreciation)` - Batalkan penyusutan

## Commands

### GenerateMonthlyDepreciation
**File:** `app/Console/Commands/GenerateMonthlyDepreciation.php`

**Usage:**
```bash
php artisan asset:depreciate [--date=YYYY-MM-DD]
```

## Filament Resources

### AssetResource
**File:** `app/Filament/Resources/AssetResource.php`

**Pages:**
- List Assets
- Create Asset
- View Asset
- Edit Asset

**Relation Managers:**
- DepreciationEntriesRelationManager - Mengelola history penyusutan

## Status Aset

- **active:** Aset sedang digunakan dan masih disusutkan
- **disposed:** Aset sudah dijual atau dihapus
- **fully_depreciated:** Aset sudah disusutkan penuh (nilai buku = nilai sisa)

## Laporan

### Laporan yang Tersedia:
1. **Daftar Aset** - Menampilkan semua aset dengan nilai bukunya
2. **History Penyusutan** - Riwayat penyusutan per aset
3. **Jurnal Penyusutan** - Journal entries terkait penyusutan

### Filter:
- Status aset
- Kategori aset (berdasarkan COA)
- Tanggal pembelian
- Soft deleted items

## Automation (Optional)

Untuk mengotomatiskan penyusutan bulanan, Anda dapat menambahkan schedule di `app/Console/Kernel.php`:

```php
protected function schedule(Schedule $schedule)
{
    // Generate penyusutan setiap akhir bulan
    $schedule->command('asset:depreciate')
        ->monthlyOn(1, '00:00') // Tanggal 1 setiap bulan jam 00:00
        ->timezone('Asia/Jakarta');
}
```

Atau menggunakan cron job:
```bash
0 0 1 * * cd /path/to/project && php artisan asset:depreciate
```

## Notes

- Metode penyusutan yang digunakan adalah **Straight-Line Method** (Metode Garis Lurus)
- Penyusutan dimulai dari tanggal pakai aset, bukan tanggal beli
- Aset tidak dapat disusutkan melewati nilai sisa
- Setiap penyusutan otomatis membuat journal entry
- History penyusutan dapat dihapus/dibatalkan jika diperlukan

## Troubleshooting

### Error: "Penyusutan untuk periode ini sudah ada"
- Cek history penyusutan aset
- Pastikan tidak ada duplikasi untuk bulan yang sama

### Error: "Aset sudah disusutkan penuh"
- Nilai buku aset sudah mencapai nilai sisa
- Ubah status aset menjadi "fully_depreciated"

### Error: "Tanggal penyusutan tidak boleh sebelum tanggal pakai aset"
- Pastikan tanggal penyusutan >= tanggal pakai aset

## Testing

Untuk testing fitur ini:

1. Buat aset baru dengan data test
2. Jalankan command generate penyusutan
3. Cek journal entries yang terbuat
4. Verifikasi perhitungan akumulasi penyusutan
5. Test pembatalan penyusutan

## Referensi

- Metode Penyusutan: Straight-Line Depreciation
- Standar Akuntansi: PSAK 16 (Aset Tetap)
- Formula: (Cost - Salvage Value) / Useful Life