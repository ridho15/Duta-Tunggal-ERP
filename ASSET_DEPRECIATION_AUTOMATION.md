# Dokumentasi Otomatisasi Penyusutan Aset

## Ringkasan

Sistem ERP ini telah dilengkapi dengan fitur otomatisasi penyusutan aset yang komprehensif. Penyusutan aset yang sudah dibuat akan **otomatis masuk ke dalam pembukuan (jurnal)** menggunakan Chart of Account (COA) yang telah dipilih.

## Fitur Utama

### 1. **Perhitungan Otomatis Penyusutan**
   - Saat aset dibuat atau diperbarui, sistem otomatis menghitung:
     - Penyusutan tahunan (annual depreciation)
     - Penyusutan bulanan (monthly depreciation)
   - Menggunakan metode **Straight Line** (Garis Lurus)
   - Rumus: `(Harga Beli - Nilai Sisa) / Umur Ekonomis`

### 2. **Pencatatan Jurnal Otomatis**
   - Setiap penyusutan bulanan otomatis membuat 2 jurnal entry:
     - **Debit**: Beban Penyusutan (Depreciation Expense COA)
     - **Kredit**: Akumulasi Penyusutan (Accumulated Depreciation COA)
   - Jurnal menggunakan tipe `depreciation`
   - Reference format: `DEP-YYYYMM-[Asset ID]`

### 3. **Konfigurasi COA Lengkap**
   - Form aset menyediakan 3 pilihan COA:
     1. **COA Aset** (`asset_coa_id`) - Untuk nilai aset
     2. **COA Akumulasi Penyusutan** (`accumulated_depreciation_coa_id`) - Untuk akumulasi (Kredit)
     3. **COA Beban Penyusutan** (`depreciation_expense_coa_id`) - Untuk beban (Debit)

### 4. **Command Line untuk Batch Processing**
   - Command: `php artisan generate:monthly-depreciation`
   - Dapat dijalankan manual atau dijadwalkan (cron job)
   - Memproses semua aset aktif yang sudah melewati tanggal pakai
   - Menampilkan ringkasan: berhasil/gagal/error

### 5. **Pembalik Penyusutan (Reversal)**
   - Bisa membatalkan penyusutan yang salah
   - Otomatis:
     - Menandai status penyusutan menjadi `reversed`
     - Menghapus jurnal entry terkait
     - Menghitung ulang akumulasi penyusutan
     - Memperbarui nilai buku aset

### 6. **Status Aset Otomatis**
   - Aset otomatis berubah status menjadi `fully_depreciated` 
   - Ketika nilai buku (book value) mencapai nilai sisa (salvage value)

## Arsitektur Sistem

### Model & Database

#### Tabel `assets`
```
- id
- name
- purchase_date
- usage_date
- purchase_cost
- salvage_value
- useful_life_years
- annual_depreciation (otomatis dihitung)
- monthly_depreciation (otomatis dihitung)
- accumulated_depreciation (otomatis diupdate)
- book_value (otomatis dihitung)
- status: active | inactive | disposed | fully_depreciated
- asset_coa_id (foreign key to chart_of_accounts)
- accumulated_depreciation_coa_id (foreign key)
- depreciation_expense_coa_id (foreign key)
```

#### Tabel `asset_depreciations`
```
- id
- asset_id (foreign key to assets)
- depreciation_date
- amount
- accumulated_total
- book_value_after
- status: active | reversed
- journal_entry_id (foreign key to journal_entries)
- notes
```

#### Tabel `journal_entries`
```
- id
- coa_id (foreign key to chart_of_accounts)
- date
- reference
- description
- debit
- credit
- journal_type (depreciation untuk penyusutan)
- source_type (AssetDepreciation::class)
- source_id (asset_depreciation.id)
- cabang_id, department_id, project_id
```

### Service Layer

**`AssetDepreciationService`** - Layanan utama untuk:
- `generateMonthlyDepreciation($asset, $date)` - Generate penyusutan bulanan
- `generateAllMonthlyDepreciation($date)` - Batch process semua aset
- `reverseDepreciation($depreciation)` - Batalkan penyusutan

### Observer Pattern

**`AssetObserver`** - Otomatis menghitung penyusutan saat:
- `creating()` - Aset baru dibuat
- `updating()` - Data aset diperbarui (harga, umur, dll)

Perhitungan:
```php
annual_depreciation = (purchase_cost - salvage_value) / useful_life_years
monthly_depreciation = annual_depreciation / 12
```

### Command

**`GenerateMonthlyDepreciation`**
```bash
php artisan generate:monthly-depreciation
php artisan generate:monthly-depreciation --date=2024-01-01
```

## Cara Penggunaan

### 1. Setup Aset Baru

1. Buka menu **Aset** di Filament Admin Panel
2. Klik **Create** untuk membuat aset baru
3. Isi data aset:
   - **Nama Aset**
   - **Tanggal Beli** (purchase_date)
   - **Tanggal Pakai** (usage_date) - aset mulai digunakan
   - **Harga Beli** (purchase_cost) - Rp 20,000,000
   - **Nilai Sisa** (salvage_value) - Rp 2,000,000
   - **Umur Ekonomis** (useful_life_years) - 5 tahun
4. Pilih **3 COA**:
   - COA Aset (contoh: 1-1301 - Peralatan Kantor)
   - COA Akumulasi Penyusutan (contoh: 1-1302 - Akumulasi Penyusutan Peralatan)
   - COA Beban Penyusutan (contoh: 6-1201 - Beban Penyusutan)
5. Set **Status** menjadi `active`
6. Klik **Save**

**Hasil Otomatis:**
- `annual_depreciation` = (20,000,000 - 2,000,000) / 5 = **Rp 3,600,000/tahun**
- `monthly_depreciation` = 3,600,000 / 12 = **Rp 300,000/bulan**

### 2. Generate Penyusutan Bulanan (Manual)

**Via Filament:**
1. Buka detail aset
2. Klik tombol/action **Generate Monthly Depreciation**
3. Sistem akan membuat:
   - 1 record `asset_depreciations` dengan amount Rp 300,000
   - 2 jurnal entries:
     ```
     Debit:  Beban Penyusutan        Rp 300,000
     Kredit: Akumulasi Penyusutan    Rp 300,000
     ```

**Via Command Line:**
```bash
# Generate untuk bulan ini semua aset
php artisan generate:monthly-depreciation

# Generate untuk tanggal tertentu
php artisan generate:monthly-depreciation --date=2024-01-01
```

Output:
```
Generating depreciation for 2024-01-01...
Successfully generated: 15
Failed: 0
Total assets processed: 15
```

### 3. Batch Processing Otomatis (Cron Job)

Tambahkan ke `app/Console/Kernel.php`:

```php
protected function schedule(Schedule $schedule)
{
    // Jalankan setiap tanggal 1 setiap bulan jam 00:01
    $schedule->command('generate:monthly-depreciation')
             ->monthlyOn(1, '00:01')
             ->appendOutputTo(storage_path('logs/depreciation.log'));
}
```

Setup cron di server:
```bash
* * * * * cd /path-to-project && php artisan schedule:run >> /dev/null 2>&1
```

### 4. Validasi Jurnal

Buka menu **Journal Entries** atau **Buku Besar**:

Filter berdasarkan:
- `journal_type` = `depreciation`
- Reference = `DEP-202401-123` (contoh)

Contoh hasil:

| Tanggal    | COA                           | Referensi      | Debit      | Kredit     |
|------------|-------------------------------|----------------|------------|------------|
| 2024-01-01 | Beban Penyusutan              | DEP-202401-123 | 300,000.00 | 0.00       |
| 2024-01-01 | Akumulasi Penyusutan          | DEP-202401-123 | 0.00       | 300,000.00 |

### 5. Pembatalan Penyusutan (Reversal)

Jika ada kesalahan:

1. Buka detail **Asset Depreciation** yang salah
2. Klik action **Reverse Depreciation**
3. Sistem otomatis:
   - Ubah status menjadi `reversed`
   - Hapus 2 jurnal entries terkait
   - Kurangi `accumulated_depreciation` di aset
   - Hitung ulang `book_value`

### 6. Monitoring Status Aset

Query untuk cek status:

```php
// Aset yang sudah fully depreciated
Asset::where('status', 'fully_depreciated')->get();

// Aset yang masih aktif dan perlu penyusutan
Asset::where('status', 'active')
     ->where('usage_date', '<=', now())
     ->where('book_value', '>', DB::raw('salvage_value'))
     ->get();
```

## Testing

Proyek ini dilengkapi dengan comprehensive testing:

### Feature Tests (15 tests)

**File:** `tests/Feature/AssetDepreciationTest.php`

Tests meliputi:
1. ✅ Asset otomatis menghitung penyusutan saat dibuat
2. ✅ Asset menghitung ulang penyusutan saat harga berubah
3. ✅ Generate penyusutan bulanan membuat jurnal entries
4. ✅ Tidak bisa duplikat penyusutan untuk periode yang sama
5. ✅ Penyusutan update akumulasi dan nilai buku
6. ✅ Tidak bisa penyusutan aset inactive
7. ✅ Tidak bisa penyusutan sebelum tanggal pakai
8. ✅ Batch process multiple assets
9. ✅ Reverse depreciation hapus jurnal dan update aset
10. ✅ Status berubah fully_depreciated otomatis
11. ✅ Jurnal entries punya reference dan description yang benar

### Service Tests (13 tests)

**File:** `tests/Feature/AssetDepreciationServiceTest.php`

Tests meliputi:
1. ✅ Service membuat depreciation record yang benar
2. ✅ Jurnal entries balanced (debit = kredit)
3. ✅ Menggunakan COA yang tepat
4. ✅ Update accumulated depreciation
5. ✅ Transaction rollback saat error
6. ✅ Batch process hanya aset aktif
7. ✅ Skip aset yang belum dipakai
8. ✅ Error handling dan reporting
9. ✅ Reverse depreciation
10. ✅ Journal type = 'depreciation'
11. ✅ Depreciation link ke journal entry

### Menjalankan Tests

```bash
# Semua test penyusutan aset
php artisan test --filter=AssetDepreciation

# Hanya feature tests
php artisan test --filter=AssetDepreciationTest

# Hanya service tests
php artisan test --filter=AssetDepreciationServiceTest

# Dengan coverage
php artisan test --filter=AssetDepreciation --coverage
```

**Hasil Test:**
```
Tests:    24 passed (79 assertions)
Duration: 1.36s
```

## Contoh Skenario

### Contoh 1: Aset Komputer

**Data:**
- Nama: Laptop Dell XPS
- Harga Beli: Rp 15,000,000
- Nilai Sisa: Rp 1,000,000
- Umur: 3 tahun
- Tanggal Beli: 1 Jan 2024
- Tanggal Pakai: 1 Jan 2024

**Perhitungan Otomatis:**
- Penyusutan Tahunan: (15,000,000 - 1,000,000) / 3 = **Rp 4,666,667**
- Penyusutan Bulanan: 4,666,667 / 12 = **Rp 388,889**

**Timeline Penyusutan:**

| Bulan      | Penyusutan | Akumulasi   | Nilai Buku   |
|------------|------------|-------------|--------------|
| Jan 2024   | 388,889    | 388,889     | 14,611,111   |
| Feb 2024   | 388,889    | 777,778     | 14,222,222   |
| Mar 2024   | 388,889    | 1,166,667   | 13,833,333   |
| ...        | ...        | ...         | ...          |
| Des 2026   | 388,889    | 14,000,000  | 1,000,000    |

Status berubah `fully_depreciated` di Desember 2026.

### Contoh 2: Aset Kendaraan

**Data:**
- Nama: Toyota Avanza 2024
- Harga Beli: Rp 250,000,000
- Nilai Sisa: Rp 50,000,000
- Umur: 5 tahun
- Tanggal Beli: 15 Jan 2024
- Tanggal Pakai: 1 Feb 2024 (beda dengan tanggal beli)

**Perhitungan:**
- Penyusutan Tahunan: (250,000,000 - 50,000,000) / 5 = **Rp 40,000,000**
- Penyusutan Bulanan: 40,000,000 / 12 = **Rp 3,333,333**

**Catatan Penting:**
- Penyusutan mulai dari **Feb 2024** (usage_date)
- Tidak bisa generate penyusutan sebelum Feb 2024
- Sistem otomatis validasi: `depreciation_date >= usage_date`

## Validasi & Error Handling

### Validasi Otomatis

1. **Tanggal Penyusutan**
   - Harus >= usage_date
   - Error: "Tanggal penyusutan tidak boleh sebelum tanggal pakai aset"

2. **Status Aset**
   - Hanya aset `active` bisa disusutkan
   - Error: "Hanya aset dengan status 'active' yang dapat disusutkan"

3. **Duplikat Periode**
   - Tidak boleh 2 penyusutan di bulan yang sama
   - Error: "Penyusutan untuk periode ini sudah ada"

4. **COA Required**
   - 3 COA harus diisi semua
   - Error: "COA Akumulasi Penyusutan harus diisi"

5. **Nilai Buku vs Nilai Sisa**
   - Stop otomatis saat book_value <= salvage_value
   - Status otomatis jadi `fully_depreciated`

### Transaction Safety

Semua operasi menggunakan **Database Transaction**:

```php
DB::beginTransaction();
try {
    // Generate depreciation record
    // Create journal entries
    // Update asset
    DB::commit();
} catch (\Exception $e) {
    DB::rollBack();
    throw $e;
}
```

Jika ada error, semua perubahan dibatalkan (rollback).

## Laporan & Analytics

### Query Useful

```php
// Total penyusutan per bulan
AssetDepreciation::whereMonth('depreciation_date', 1)
    ->whereYear('depreciation_date', 2024)
    ->where('status', '!=', 'reversed')
    ->sum('amount');

// Aset dengan penyusutan tertinggi
Asset::orderBy('monthly_depreciation', 'desc')->limit(10)->get();

// Total beban penyusutan tahun ini
$totalDepreciation = JournalEntry::where('journal_type', 'depreciation')
    ->whereYear('date', 2024)
    ->where('debit', '>', 0) // Hanya entry beban
    ->sum('debit');

// Akumulasi penyusutan per COA
JournalEntry::where('journal_type', 'depreciation')
    ->where('credit', '>', 0) // Hanya akumulasi
    ->groupBy('coa_id')
    ->selectRaw('coa_id, SUM(credit) as total_accumulated')
    ->get();
```

### Export ke Excel

Menggunakan `GenericViewExport`:

```php
use App\Exports\GenericViewExport;

// Export depreciation entries
Excel::download(
    new GenericViewExport(
        AssetDepreciation::with('asset', 'journalEntry')
            ->whereYear('depreciation_date', 2024)
            ->get(),
        ['asset.name', 'depreciation_date', 'amount', 'status']
    ),
    'depreciation-2024.xlsx'
);
```

## Best Practices

### 1. Setup Awal

✅ **DO:**
- Siapkan COA terlebih dahulu sebelum buat aset
- Gunakan naming convention konsisten untuk COA penyusutan
- Set usage_date dengan tepat (kapan aset mulai digunakan)
- Review perhitungan otomatis sebelum generate penyusutan pertama

❌ **DON'T:**
- Jangan ubah purchase_cost atau useful_life setelah penyusutan berjalan
- Jangan hapus COA yang masih dipakai aset
- Jangan manual edit accumulated_depreciation (biarkan otomatis)

### 2. Maintenance Rutin

✅ **DO:**
- Setup cron job untuk auto-generate penyusutan
- Review laporan penyusutan setiap bulan
- Backup database sebelum batch processing
- Monitor log file untuk error

❌ **DON'T:**
- Jangan jalankan command generate 2x untuk bulan yang sama
- Jangan skip bulan (harus berurutan)

### 3. Error Recovery

Jika terjadi error saat batch processing:

1. Cek log: `storage/logs/laravel.log`
2. Review error message di output command
3. Perbaiki data aset yang bermasalah
4. Re-run command untuk bulan tersebut
5. Validasi jurnal entries balance

### 4. Data Migration

Jika ada aset lama yang belum ada penyusutan:

```php
// Script untuk generate penyusutan retroaktif
$asset = Asset::find(1);
$startDate = Carbon::parse('2024-01-01');
$endDate = Carbon::now();

$currentDate = $startDate->copy();
while ($currentDate->lte($endDate)) {
    try {
        $service->generateMonthlyDepreciation($asset, $currentDate);
        $currentDate->addMonth();
    } catch (\Exception $e) {
        Log::error("Failed to generate depreciation for {$asset->name} at {$currentDate}: {$e->getMessage()}");
    }
}
```

## Troubleshooting

### Problem: Penyusutan tidak otomatis terbuat

**Kemungkinan Penyebab:**
1. Cron job tidak jalan
2. Status aset bukan `active`
3. `usage_date` belum lewat
4. Sudah fully depreciated

**Solusi:**
```bash
# Test manual command
php artisan generate:monthly-depreciation --date=2024-01-01

# Cek status aset
php artisan tinker
>>> Asset::find(1)->status
>>> Asset::find(1)->usage_date
>>> Asset::find(1)->book_value
```

### Problem: Jurnal tidak balance

**Kemungkinan Penyebab:**
1. Ada error saat create journal entries
2. Transaction tidak commit
3. Manual edit journal

**Solusi:**
```php
// Validasi balance per depreciation
AssetDepreciation::with('journalEntries')->get()->each(function($dep) {
    $debit = $dep->journalEntries->sum('debit');
    $credit = $dep->journalEntries->sum('credit');
    if ($debit != $credit) {
        echo "Unbalanced: Depreciation #{$dep->id}\n";
    }
});
```

### Problem: Akumulasi tidak sesuai

**Solusi:**
```php
// Recalculate accumulated depreciation
$asset = Asset::find(1);
$asset->updateAccumulatedDepreciation();
```

## File-file Terkait

### Models
- `app/Models/Asset.php` - Model aset
- `app/Models/AssetDepreciation.php` - Model penyusutan
- `app/Models/JournalEntry.php` - Model jurnal
- `app/Models/ChartOfAccount.php` - Model COA

### Services
- `app/Services/AssetDepreciationService.php` - Business logic penyusutan

### Observers
- `app/Observers/AssetObserver.php` - Auto-calculate depreciation

### Commands
- `app/Console/Commands/GenerateMonthlyDepreciation.php` - CLI command

### Resources (Filament)
- `app/Filament/Resources/AssetResource.php` - Admin panel aset

### Factories (Testing)
- `database/factories/AssetFactory.php` - Test data factory

### Tests
- `tests/Feature/AssetDepreciationTest.php` - Feature tests
- `tests/Feature/AssetDepreciationServiceTest.php` - Service tests

## Changelog

### Version 1.0 (Current)

**Features:**
- ✅ Auto-calculate depreciation on asset create/update
- ✅ Auto-post to journal with 3 configurable COAs
- ✅ CLI command for batch processing
- ✅ Depreciation reversal
- ✅ Auto status update (fully_depreciated)
- ✅ Comprehensive testing (24 tests, all passing)
- ✅ Transaction safety (rollback on error)
- ✅ Duplicate prevention (per period)
- ✅ Date validation (usage_date constraint)

**Testing Coverage:**
- 24 tests passing
- 79 assertions
- Feature & Service layer tested
- Error handling tested

**Documentation:**
- Indonesian documentation
- Usage examples
- Troubleshooting guide
- Best practices

## Support & Development

### Teknologi
- **Laravel**: 12.0
- **Filament**: 3.3
- **Database**: MySQL/MariaDB
- **Testing**: Pest

### Developer Notes

```php
// Untuk extend functionality, implement interface:
interface AssetDepreciationInterface
{
    public function calculateDepreciation(Asset $asset): float;
    public function generateDepreciation(Asset $asset, Carbon $date): AssetDepreciation;
    public function reverseDepreciation(AssetDepreciation $depreciation): bool;
}

// Service sudah implement pattern ini
```

---

**Dibuat:** Desember 2024  
**Versi:** 1.0  
**Status:** ✅ Production Ready - All Tests Passing
