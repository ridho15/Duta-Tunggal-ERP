# Fitur Laporan Laba Rugi (Income Statement)

## Deskripsi
Laporan Laba Rugi (Income Statement) adalah laporan keuangan yang menampilkan kinerja perusahaan dalam periode tertentu dengan struktur 5 tingkat perhitungan sesuai standar akuntansi.

## Struktur Laporan

### 1. Pendapatan Usaha (Sales Revenue)
- **Kode Akun**: `4-xxxx`
- **Tipe COA**: Revenue
- **Deskripsi**: Pendapatan dari kegiatan usaha utama perusahaan
- **Perhitungan**: Credit - Debit

### 2. Harga Pokok Penjualan (COGS - Cost of Goods Sold)
- **Kode Akun**: `5-1xxx`
- **Tipe COA**: Expense
- **Deskripsi**: Biaya langsung yang terkait dengan produksi barang yang dijual
- **Perhitungan**: Debit - Credit

### 3. Laba Kotor (Gross Profit)
- **Formula**: `Pendapatan Usaha - Harga Pokok Penjualan`
- **Margin**: `(Laba Kotor / Pendapatan Usaha) × 100%`

### 4. Beban Operasional (Operating Expenses)
- **Kode Akun**: `6-xxxx`
- **Tipe COA**: Expense
- **Deskripsi**: Beban yang dikeluarkan untuk menjalankan operasional perusahaan
- **Contoh**: Gaji, sewa, listrik, telepon, depresiasi

### 5. Laba Operasional (Operating Profit)
- **Formula**: `Laba Kotor - Beban Operasional`
- **Margin**: `(Laba Operasional / Pendapatan Usaha) × 100%`

### 6. Pendapatan/Beban Lain-lain (Other Income/Expense)
- **Kode Akun**: `7-xxxx`
- **Tipe COA**: Revenue atau Expense
- **Deskripsi**: Pendapatan atau beban di luar kegiatan usaha utama
- **Contoh**: Bunga bank, keuntungan/kerugian penjualan aset

### 7. Laba Sebelum Pajak (Profit Before Tax)
- **Formula**: `Laba Operasional + Pendapatan Lain - Beban Lain`

### 8. Pajak Penghasilan (Tax Expense)
- **Kode Akun**: `8-xxxx`
- **Tipe COA**: Expense
- **Deskripsi**: Beban pajak penghasilan

### 9. Laba Bersih (Net Profit)
- **Formula**: `Laba Sebelum Pajak - Pajak Penghasilan`
- **Margin**: `(Laba Bersih / Pendapatan Usaha) × 100%`

## Fitur-Fitur

### A. Filter Periode ✅
**Lokasi**: Bagian atas halaman

**Fungsi**: Memilih rentang tanggal untuk laporan

**Cara Penggunaan**:
1. Pilih "Dari Tanggal" (tanggal awal periode)
2. Pilih "Sampai Tanggal" (tanggal akhir periode)
3. Klik tombol "Tampilkan Laporan"

**Default**: Bulan berjalan (1 s/d akhir bulan)

**Contoh**:
```
Dari Tanggal: 01/10/2025
Sampai Tanggal: 31/10/2025
```

### B. Filter Cabang ✅
**Lokasi**: Bagian atas halaman (sebelah filter periode)

**Fungsi**: Memfilter laporan berdasarkan cabang tertentu

**Cara Penggunaan**:
1. Pilih cabang dari dropdown
2. Pilih "Semua Cabang" untuk melihat gabungan semua cabang
3. Klik tombol "Tampilkan Laporan"

**Default**: Semua Cabang

### C. Perbandingan Periode ✅
**Lokasi**: Toggle di bawah filter tanggal

**Fungsi**: Membandingkan performa periode berjalan dengan periode sebelumnya

**Cara Penggunaan**:
1. Centang checkbox "Tampilkan Perbandingan Periode"
2. Pilih "Periode Pembanding - Dari" dan "Periode Pembanding - Sampai"
3. Klik tombol "Tampilkan Laporan"

**Metrik yang Dibandingkan**:
- Pendapatan Usaha
- Laba Kotor
- Laba Operasional
- Laba Sebelum Pajak
- Laba Bersih

**Tampilan**:
- Perubahan dalam Rupiah
- Perubahan dalam Persentase
- Warna hijau untuk peningkatan, merah untuk penurunan

**Contoh Output**:
```
Pendapatan Usaha:
  Perubahan: Rp 5.000.000
  Persentase: +15.5%

Laba Bersih:
  Perubahan: Rp 2.500.000
  Persentase: +22.3%
```

### D. Persentase terhadap Pendapatan ✅
**Lokasi**: Kolom terakhir pada tabel laporan

**Fungsi**: Menampilkan setiap pos sebagai persentase dari total pendapatan untuk analisis efisiensi

**Perhitungan**: `(Nilai Pos / Total Pendapatan Usaha) × 100%`

**Manfaat**:
- Analisis efisiensi operasional
- Identifikasi beban yang terlalu besar
- Perbandingan antar periode
- Benchmarking dengan standar industri

**Contoh**:
```
Pendapatan Usaha: Rp 10.000.000 (100.0%)
COGS: Rp 4.000.000 (40.0%)
Beban Gaji: Rp 2.000.000 (20.0%)
Beban Sewa: Rp 500.000 (5.0%)
Laba Bersih: Rp 3.000.000 (30.0%)
```

**Interpretasi**:
- COGS 40% = Margin kotor 60%
- Total beban operasional 25% = Efisien
- Net margin 30% = Sangat baik

### E. Drill Down (Detail Transaksi) ✅
**Lokasi**: Klik pada angka/jumlah di kolom "Jumlah (Rp)"

**Fungsi**: Menampilkan detail jurnal atau transaksi sumber dari setiap akun

**Cara Penggunaan**:
1. Klik pada angka berwarna biru di kolom "Jumlah (Rp)"
2. Modal akan muncul menampilkan detail transaksi
3. Lihat semua journal entry untuk akun tersebut
4. Klik "Tutup" untuk menutup modal

**Informasi yang Ditampilkan**:
- **Header**:
  - Kode dan nama akun
  - Periode laporan
  
- **Tabel Detail**:
  - Tanggal transaksi
  - No. Referensi/Jurnal
  - Keterangan/Deskripsi
  - Cabang
  - Debit
  - Kredit
  
- **Summary**:
  - Total Debit
  - Total Kredit
  - Saldo (sesuai tipe akun)

**Contoh**:
```
Detail Transaksi Akun
4-1000 - Penjualan Produk
Periode: 01 Oct 2025 - 31 Oct 2025

Tanggal    | Referensi | Keterangan        | Cabang | Debit | Kredit
-----------|-----------|-------------------|--------|-------|----------
15/10/2025 | INV-001   | Penjualan Tunai   | JKT    | -     | 5.000.000
20/10/2025 | INV-002   | Penjualan Kredit  | JKT    | -     | 3.000.000
22/10/2025 | RET-001   | Retur Penjualan   | JKT    | 200.000 | -

TOTAL:                                              200.000   8.000.000
SALDO (Revenue):                                              7.800.000
```

**Kegunaan**:
- Audit trail transaksi
- Verifikasi keakuratan data
- Investigasi anomali
- Tracing dokumen sumber

### F. Export / Print ✅
**Lokasi**: Tombol di bagian atas tabel laporan

**Fungsi**: Mengekspor atau mencetak laporan dalam berbagai format

#### 1. Print (Cetak)
**Tombol**: "Print" (abu-abu)

**Fungsi**: Mencetak laporan langsung ke printer atau save as PDF via browser

**Cara Penggunaan**:
1. Klik tombol "Print"
2. Browser akan membuka dialog print
3. Pilih printer atau "Save as PDF"
4. Atur pengaturan cetak (portrait, paper size)
5. Klik "Print" atau "Save"

**Fitur**:
- Print-friendly CSS (elemen navigasi disembunyikan)
- Format yang rapi untuk kertas A4
- Header dan footer otomatis

#### 2. Export PDF
**Tombol**: "Export PDF" (merah)

**Fungsi**: Mengunduh laporan dalam format PDF dengan styling profesional

**Cara Penggunaan**:
1. Klik tombol "Export PDF"
2. File PDF akan terunduh otomatis
3. Nama file: `Laporan_Laba_Rugi_YYYY-MM-DD_HHMMSS.pdf`

**Isi PDF**:
- Header: Judul laporan dan nama cabang
- Info periode dan tanggal cetak
- Tabel lengkap dengan semua akun dan persentase
- Tabel perbandingan periode (jika diaktifkan)
- Color-coded sections untuk kemudahan membaca

**Contoh Nama File**:
```
Laporan_Laba_Rugi_2025-10-29_143022.pdf
```

#### 3. Export Excel
**Tombol**: "Export Excel" (hijau)

**Fungsi**: Mengunduh laporan dalam format Excel (.xlsx) untuk analisis lebih lanjut

**Cara Penggunaan**:
1. Klik tombol "Export Excel"
2. File Excel akan terunduh otomatis
3. Nama file: `Laporan_Laba_Rugi_YYYY-MM-DD_HHMMSS.xlsx`

**Isi Excel**:
- Sheet dengan tabel lengkap
- Format dengan warna sesuai kategori
- Angka dalam format numerik (bisa dihitung ulang)
- Persentase dalam format persen
- Tabel perbandingan periode (jika ada)

**Keunggulan Format Excel**:
- Dapat diedit dan dianalisis lebih lanjut
- Dapat membuat grafik/chart
- Dapat melakukan perhitungan tambahan
- Compatible dengan software spreadsheet lainnya

**Contoh Nama File**:
```
Laporan_Laba_Rugi_2025-10-29_143022.xlsx
```

## Cara Menggunakan Laporan

### Skenario 1: Melihat Laba Rugi Bulan Berjalan
1. Buka menu Finance → Laba Rugi
2. Filter akan otomatis ter-set ke bulan berjalan
3. Klik "Tampilkan Laporan"
4. Analisis summary cards di bagian atas
5. Review detail per akun di tabel

### Skenario 2: Membandingkan dengan Bulan Lalu
1. Set periode utama ke bulan ini (misal: 01/10/2025 - 31/10/2025)
2. Centang "Tampilkan Perbandingan Periode"
3. Set periode pembanding ke bulan lalu (01/09/2025 - 30/09/2025)
4. Klik "Tampilkan Laporan"
5. Review cards perbandingan di bagian bawah
6. Analisis perubahan dan tren

### Skenario 3: Analisis Efisiensi Operasional
1. Generate laporan untuk periode yang diinginkan
2. Fokus pada kolom "% dari Pendapatan"
3. Identifikasi beban yang persentasenya tinggi
4. Klik angka untuk drill-down detail transaksi
5. Investigasi penyebab beban tinggi
6. Export ke Excel untuk analisis lebih detail

### Skenario 4: Laporan untuk Management
1. Set periode yang diminta (misal: Q3 2025)
2. Pilih cabang tertentu atau "Semua Cabang"
3. Aktifkan perbandingan periode (Q2 2025)
4. Klik "Export PDF"
5. Bagikan PDF ke management
6. Atau klik "Print" untuk presentasi

### Skenario 5: Audit Trail Akun Tertentu
1. Generate laporan periode audit
2. Temukan akun yang ingin di-audit
3. Klik angka di kolom "Jumlah (Rp)"
4. Modal akan menampilkan semua transaksi
5. Verifikasi setiap transaksi
6. Cross-check dengan dokumen sumber

## Technical Implementation

### Backend Service
**File**: `app/Services/IncomeStatementService.php`

**Methods**:
- `generate($filters)` - Generate laporan lengkap 5 tingkat
- `getSummary($filters)` - Get ringkasan statistik
- `comparePeriods($period1, $period2, $cabangId)` - Bandingkan 2 periode
- `getAccountJournalEntries($accountId, $startDate, $endDate, $cabangId)` - Get detail transaksi untuk drill-down
- `validateCOAClassification()` - Validasi struktur Chart of Accounts
- `getAccountsByCodePrefix($prefix, $type, ...)` - Filter akun berdasarkan code prefix
- `getAccountsByType($type, ...)` - Get semua akun berdasarkan tipe (backward compatibility)

### Frontend Components
**File**: `resources/views/filament/pages/income-statement-page.blade.php`

**Sections**:
- Filter form (periode, cabang, comparison toggle)
- Summary cards (5 cards untuk setiap tingkat)
- Main table (5 sections dengan color coding)
- Drill-down modal (detail transaksi)
- Comparison cards (ketika comparison aktif)
- Print styles (CSS untuk print)

**File**: `app/Filament/pages/IncomeStatementPage.php`

**Properties**:
- `start_date`, `end_date` - Filter tanggal
- `cabang_id` - Filter cabang
- `show_comparison` - Toggle perbandingan
- `comparison_start_date`, `comparison_end_date` - Tanggal pembanding
- `selected_account_id` - ID akun untuk drill-down
- `show_drill_down` - Toggle modal drill-down

**Methods**:
- `generateReport()` - Trigger generate laporan
- `getIncomeStatementData()` - Get data laporan
- `getComparisonData()` - Get data perbandingan
- `getCabangOptions()` - Get list cabang
- `showAccountDetails($accountId)` - Buka drill-down modal
- `closeDrillDown()` - Tutup drill-down modal
- `getDrillDownData()` - Get data untuk drill-down
- `exportPdf()` - Export ke PDF
- `exportExcel()` - Export ke Excel
- `print()` - Trigger print

### Export Views
**PDF**: `resources/views/filament/exports/income-statement-pdf.blade.php`
- Professional PDF layout dengan CSS styling
- Color-coded sections
- Header dengan periode dan info perusahaan

**Excel**: `resources/views/filament/exports/income-statement-excel.blade.php`
- HTML table untuk Excel export
- Numeric format untuk angka
- Background colors untuk sections

### Testing
**File**: `tests/Feature/IncomeStatementServiceTest.php`

**Test Coverage** (35 tests, 121 assertions):
1. ✅ Basic income statement generation
2. ✅ Revenue calculation from credit entries
3. ✅ Expense calculation from debit entries
4. ✅ Date range filtering
5. ✅ Cabang filtering
6. ✅ Profit calculation
7. ✅ Loss calculation
8. ✅ Summary statistics
9. ✅ Multiple revenue accounts
10. ✅ Multiple expense accounts
11. ✅ Inactive account exclusion
12. ✅ Zero balance filtering
13. ✅ Period comparison
14. ✅ COA classification validation
15. ✅ Missing revenue detection
16. ✅ Missing expense detection
17. ✅ Empty result handling
18. ✅ Parent-child relationships
19. ✅ Complete 5-level structure
20. ✅ Gross profit calculation
21. ✅ Operating profit calculation
22. ✅ Other income/expense handling
23. ✅ Tax expense and net profit
24. ✅ Loss detection
25. ✅ Complete COA validation
26. ✅ Missing COGS detection
27. ✅ Missing operating expense detection
28. ✅ Period comparison (9 metrics)
29. ✅ Zero revenue margin handling
30. ✅ Code prefix filtering
31. ✅ **Percentage of revenue calculation**
32. ✅ **Drill-down journal entries retrieval**
33. ✅ **Drill-down cabang filtering**
34. ✅ **Non-existent account handling**
35. ✅ **Zero revenue percentage handling**

## Chart of Accounts Setup

### Panduan Kode Akun

Untuk laporan berfungsi dengan benar, pastikan Chart of Accounts mengikuti konvensi berikut:

| Kategori | Prefix | Tipe | Contoh |
|----------|--------|------|--------|
| Pendapatan Usaha | 4-xxxx | Revenue | 4-1000, 4-2000 |
| COGS | 5-1xxx | Expense | 5-1000, 5-1100 |
| Beban Operasional | 6-xxxx | Expense | 6-1000, 6-2000 |
| Pendapatan Lain | 7-xxxx | Revenue | 7-1000, 7-2000 |
| Beban Lain | 7-xxxx | Expense | 7-3000, 7-4000 |
| Pajak Penghasilan | 8-xxxx | Expense | 8-1000 |

### Contoh Setup
```
4-1000 | Penjualan Produk | Revenue
4-2000 | Penjualan Jasa | Revenue
5-1000 | HPP Produk | Expense
5-1100 | HPP Jasa | Expense
6-1000 | Beban Gaji | Expense
6-2000 | Beban Sewa | Expense
6-3000 | Beban Listrik | Expense
7-1000 | Pendapatan Bunga | Revenue
7-3000 | Beban Bunga | Expense
8-1000 | Pajak Penghasilan | Expense
```

## Troubleshooting

### Laporan Kosong
**Problem**: Laporan tidak menampilkan data

**Solusi**:
1. Pastikan ada journal entries dalam periode yang dipilih
2. Pastikan akun tidak di-set sebagai inactive
3. Pastikan akun memiliki saldo (tidak 0)
4. Cek filter cabang (set ke "Semua Cabang")

### Struktur Tidak Lengkap
**Problem**: Hanya menampilkan revenue dan expense, tanpa 5 tingkat

**Solusi**:
1. Pastikan COA menggunakan code prefix yang benar (4-, 5-1, 6-, 7-, 8-)
2. Jalankan validasi COA: `$service->validateCOAClassification()`
3. Update kode akun sesuai panduan di atas

### Persentase Salah
**Problem**: Persentase terhadap pendapatan tidak akurat

**Solusi**:
1. Pastikan ada pendapatan usaha (4-xxxx)
2. Jika pendapatan = 0, persentase akan otomatis = 0
3. Cek perhitungan: (Nilai / Total Pendapatan) × 100%

### Drill-Down Tidak Muncul
**Problem**: Modal drill-down tidak terbuka

**Solusi**:
1. Pastikan JavaScript aktif di browser
2. Cek console browser untuk error
3. Pastikan Livewire ter-load dengan benar
4. Clear cache browser

### Export Gagal
**Problem**: Export PDF/Excel error

**Solusi**:
1. Pastikan package DomPDF dan Maatwebsite Excel ter-install
2. Jalankan `composer require barryvdh/laravel-dompdf maatwebsite/excel`
3. Cek permission folder storage
4. Cek log error di `storage/logs/laravel.log`

## Best Practices

### 1. Review Rutin
- Review laporan setiap akhir bulan
- Bandingkan dengan bulan sebelumnya
- Identifikasi tren dan anomali
- Dokumentasikan temuan

### 2. Analisis Ratio
- Gross Profit Margin > 40% = Baik
- Operating Profit Margin > 20% = Baik
- Net Profit Margin > 10% = Baik
- Monitor perubahan ratio dari bulan ke bulan

### 3. Cost Control
- Gunakan kolom % dari Pendapatan
- Identifikasi beban yang > 10%
- Drill-down untuk investigasi
- Cari peluang efisiensi

### 4. Export Regular
- Export Excel setiap bulan untuk archive
- Simpan PDF untuk dokumentasi
- Buat repository laporan bulanan
- Mudah untuk audit dan referensi

### 5. Data Quality
- Pastikan semua transaksi ter-posting
- Review journal entries berkala
- Validasi akun-akun yang aktif
- Hindari duplicate entries

## Changelog

### Version 2.0 (29 Oktober 2025)
✅ **NEW**: Persentase terhadap Pendapatan untuk setiap akun
✅ **NEW**: Drill-down untuk melihat detail transaksi
✅ **NEW**: Export PDF dengan styling profesional
✅ **NEW**: Export Excel untuk analisis lanjutan
✅ **NEW**: Print-friendly CSS
✅ **IMPROVED**: UI dengan 5 tingkat perhitungan lengkap
✅ **IMPROVED**: Summary cards untuk quick insight
✅ **IMPROVED**: Color-coding untuk setiap section
✅ **IMPROVED**: 35 comprehensive tests (121 assertions)

### Version 1.0
- Filter Periode
- Filter Cabang
- Perbandingan Periode
- Struktur 5 tingkat Income Statement
- Backward compatibility dengan struktur lama

## Support

Untuk pertanyaan atau masalah, hubungi:
- Developer: Tim Development
- Documentation: INCOME_STATEMENT_FEATURE.md
- Tests: tests/Feature/IncomeStatementServiceTest.php

---

**Last Updated**: 29 Oktober 2025
**Version**: 2.0
**Status**: Production Ready ✅
