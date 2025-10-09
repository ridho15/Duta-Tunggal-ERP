# Fitur Buku Besar (General Ledger)

## 📋 Deskripsi
Fitur Buku Besar menampilkan detail transaksi untuk setiap akun COA (Chart of Account) dengan perhitungan saldo berjalan (running balance).

## 🎯 Fitur Utama

### 1. **Informasi Akun**
- Kode Akun
- Nama Akun
- Tipe Akun (Asset, Liability, Equity, Revenue, Expense, Contra Asset)
- Sifat Normal (Debit/Kredit)
- Rumus Perhitungan Saldo
- Induk Akun (Parent Account)
- Saldo Awal, Total Debit, Total Kredit, Saldo Akhir

### 2. **Filter Periode**
- **Tanggal Dari**: Tanggal awal periode
- **Tanggal Sampai**: Tanggal akhir periode
- Default: Bulan berjalan

### 3. **Tampilan Buku Besar**
Tabel dengan kolom:
- **Tanggal**: Tanggal transaksi (format: dd/mm/yyyy)
- **Tipe Transaksi**: Jenis transaksi (Kas dan Bank, Penjualan, dll)
- **No Transaksi**: Nomor referensi transaksi
- **Keterangan**: Deskripsi detail transaksi
- **Debit**: Jumlah debit (jika ada)
- **Kredit**: Jumlah kredit (jika ada)
- **Saldo**: Saldo berjalan setelah transaksi

### 4. **Perhitungan Saldo**

#### Untuk Asset dan Expense:
```
Saldo Berjalan = Saldo Sebelumnya + Debit - Kredit
```

#### Untuk Liability, Equity, Revenue, dan Contra Asset:
```
Saldo Berjalan = Saldo Sebelumnya - Debit + Kredit
```

### 5. **Saldo Awal**
Dihitung dari:
- Opening Balance (dari tabel chart_of_accounts)
- Plus/Minus semua transaksi sebelum tanggal mulai periode

### 6. **Saldo Akhir**
Ditampilkan di baris terakhir dengan total:
- Total Debit periode
- Total Kredit periode
- Saldo akhir periode

## 📊 Contoh Tampilan

```
Kode: 1112.01
Nama: BANK BCA

Tanggal       Tipe Transaksi  No Transaksi  Keterangan              Debit        Kredit       Saldo
-------------------------------------------------------------------------------------------------
              Saldo Awal                                                                    20,000,000

1/10/2025     Kas dan Bank    BOY-001       Pembelian ATK                        500,000    19,500,000

3/10/2025     Penjualan       BIV-001       Pembayaran Piutang PT.X 3,000,000               22,500,000

              Saldo Akhir                                           3,000,000    500,000    22,500,000
```

## 🔧 Cara Akses

### Melalui Detail COA:
1. Buka menu **Finance** > **Chart of Accounts**
2. Klik tombol **View Details** atau **Buku Besar** pada akun yang ingin dilihat
3. Scroll ke bagian **Buku Besar (General Ledger)**
4. Pilih periode tanggal yang diinginkan
5. Klik **Tampilkan**

### Aksi Tersedia:
- **Print**: Cetak buku besar
- **Export Excel**: Export ke format Excel (to be implemented)

## 💾 Data Sample

### Testing Data:
```php
// Bank BCA Account
Code: 1112.01
Opening Balance: Rp 20,000,000

// Journal Entries:
1. 01/10/2025 - BOY-001 - Pembelian ATK - Kredit: Rp 500,000
2. 03/10/2025 - BIV-001 - Pembayaran Piutang PT. X - Debit: Rp 3,000,000
```

## 📁 File yang Dimodifikasi/Dibuat

1. **app/Filament/Resources/ChartOfAccountResource/Pages/ViewChartOfAccount.php**
   - Menambahkan infolist dengan section Buku Besar
   - Filter tanggal default bulan berjalan

2. **resources/views/filament/components/chart-of-account-ledger.blade.php**
   - View untuk menampilkan tabel buku besar
   - Logika perhitungan saldo berjalan
   - Filter periode
   - Print dan export functionality

3. **app/Filament/Resources/ChartOfAccountResource.php**
   - Menambahkan action "Buku Besar" di tabel

## 🎨 Fitur UI

- **Responsive Design**: Mendukung tampilan mobile dan desktop
- **Dark Mode**: Mendukung dark mode
- **Color Coding**:
  - Saldo Awal: Background kuning
  - Saldo Akhir: Background biru
  - Hover effect pada baris transaksi

## 🔄 Integrasi dengan Model

### ChartOfAccount Model:
- `opening_balance`: Saldo awal akun
- `debit`: Total debit (auto-calculated)
- `credit`: Total kredit (auto-calculated)
- `ending_balance`: Saldo akhir (auto-calculated)
- `normal_balance`: Sifat normal akun (debit/credit)
- `balance_formula`: Rumus perhitungan saldo

### JournalEntry Model:
- `coa_id`: Relasi ke Chart of Account
- `date`: Tanggal transaksi
- `reference`: Nomor referensi transaksi
- `description`: Keterangan transaksi
- `debit`: Jumlah debit
- `credit`: Jumlah kredit
- `journal_type`: Tipe jurnal transaksi

## 🚀 Next Steps / Future Enhancements

1. **Export to Excel**: Implementasi export ke Excel dengan formatting
2. **PDF Export**: Export ke PDF dengan logo dan header perusahaan
3. **Multi-Account View**: Tampilan buku besar untuk multiple akun sekaligus
4. **Comparative Period**: Perbandingan antar periode
5. **Chart Visualization**: Grafik visual untuk trend saldo
6. **Email Report**: Kirim laporan buku besar via email
7. **Scheduled Reports**: Penjadwalan laporan otomatis

## 📝 Notes

- Fitur ini real-time, data langsung dari database
- Perhitungan saldo otomatis sesuai tipe akun
- Mendukung semua tipe akun termasuk Contra Asset
- Filter tanggal dapat disesuaikan sesuai kebutuhan

## ✅ Testing Checklist

- [x] Create sample journal entries
- [x] Test opening balance calculation
- [x] Test running balance for Asset accounts
- [x] Test running balance for Liability accounts
- [x] Test date filtering
- [x] Test view integration
- [x] Responsive design check
- [ ] Export to Excel implementation
- [ ] Print styling optimization

---

**Created**: 7 October 2025
**Version**: 1.0
**Status**: ✅ Active & Working
