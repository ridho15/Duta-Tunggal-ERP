# 📖 Quick Guide: Cara Menggunakan Fitur Buku Besar

## 🎯 Tujuan
Fitur Buku Besar memungkinkan Anda melihat detail transaksi untuk setiap akun dengan perhitungan saldo otomatis.

## 🚀 Langkah-langkah Penggunaan

### 1. Akses Buku Besar
```
Menu → Finance → Chart of Accounts
```

### 2. Pilih Akun
- Cari akun yang ingin dilihat (contoh: "BANK BCA")
- Klik tombol **Actions** (⋮) di sebelah kanan
- Pilih **"Buku Besar"** atau **"View Details"**

### 3. Filter Periode
Di bagian atas halaman, Anda akan melihat:
- **Tanggal / Periode Dari**: Pilih tanggal mulai
- **Sampai**: Pilih tanggal akhir
- Klik **Tampilkan** untuk melihat transaksi

### 4. Membaca Laporan

#### Header Informasi:
```
Kode: 1112.01
Nama: BANK BCA
```

#### Tabel Transaksi:
| Kolom | Keterangan |
|-------|------------|
| **Tanggal** | Tanggal transaksi terjadi |
| **Tipe Transaksi** | Jenis transaksi (Kas dan Bank, Penjualan, dll) |
| **No Transaksi** | Nomor referensi dokumen |
| **Keterangan** | Deskripsi detail transaksi |
| **Debit** | Jumlah yang menambah saldo (untuk Asset/Expense) |
| **Kredit** | Jumlah yang mengurangi saldo (untuk Asset/Expense) |
| **Saldo** | Saldo setelah transaksi ini |

#### Baris Khusus:
- **Saldo Awal** (Background Kuning): Saldo di awal periode
- **Saldo Akhir** (Background Biru): Saldo di akhir periode

### 5. Export & Print

#### Print:
1. Klik tombol **Print** di bagian bawah
2. Atur setting printer Anda
3. Klik **Print** di dialog browser

#### Export Excel:
1. Klik tombol **Export Excel**
2. File akan otomatis terdownload

## 📊 Contoh Praktis

### Skenario: Cek Transaksi Bank BCA Bulan Oktober

1. **Buka Buku Besar Bank BCA**
   - Code: 1112.01
   - Name: BANK BCA

2. **Set Periode**
   - Dari: 01/10/2025
   - Sampai: 31/10/2025

3. **Hasil:**
```
Saldo Awal                                                      Rp 20.000.000

01/10/2025  Kas dan Bank  BOY-001  Pembelian ATK          500.000  19.500.000

03/10/2025  Penjualan     BIV-001  Pembayaran Piutang  3.000.000  22.500.000
                                   PT. X

Saldo Akhir                                 3.000.000    500.000  22.500.000
```

### Interpretasi:
- **Saldo Awal**: Rp 20.000.000
- **Transaksi 1**: Keluar Rp 500.000 (Pembelian ATK)
- **Transaksi 2**: Masuk Rp 3.000.000 (Pelunasan piutang)
- **Saldo Akhir**: Rp 22.500.000

## 💡 Tips & Trik

### Tip 1: Periode Default
- Sistem otomatis set periode ke bulan berjalan
- Anda bisa ubah sesuai kebutuhan

### Tip 2: Memahami Saldo
- **Asset (1xxx)**: Debit menambah, Kredit mengurangi
- **Liability (2xxx)**: Kredit menambah, Debit mengurangi
- **Equity (3xxx)**: Kredit menambah, Debit mengurangi
- **Revenue (4xxx, 7xxx)**: Kredit menambah, Debit mengurangi
- **Expense (5xxx-9xxx)**: Debit menambah, Kredit mengurangi
- **Contra Asset (1220)**: Kredit menambah, Debit mengurangi

### Tip 3: Mencari Transaksi Spesifik
- Gunakan Ctrl+F (Cmd+F di Mac) untuk search di halaman
- Cari berdasarkan: tanggal, nomor transaksi, atau keterangan

### Tip 4: Verifikasi Saldo
```
Saldo Akhir = Saldo Awal + Total Debit - Total Kredit (Asset/Expense)
Saldo Akhir = Saldo Awal - Total Debit + Total Kredit (Liability/Equity/Revenue)
```

## ❓ FAQ (Frequently Asked Questions)

### Q1: Saldo tidak sesuai, apa yang salah?
**A:** Pastikan:
- Periode tanggal sudah benar
- Opening balance sudah di-set
- Semua transaksi sudah tercatat di jurnal

### Q2: Bagaimana cara melihat transaksi tahun lalu?
**A:** 
- Set "Tanggal Dari": 01/01/2024
- Set "Sampai": 31/12/2024
- Klik Tampilkan

### Q3: Kenapa kolom Debit/Kredit kosong?
**A:** 
- Transaksi hanya punya satu sisi (debit ATAU kredit)
- Yang kosong berarti nilai = 0

### Q4: Bisa export ke PDF tidak?
**A:** 
- Saat ini gunakan fungsi Print
- Browser akan menampilkan preview
- Bisa save as PDF dari situ

### Q5: Bagaimana cara membuat transaksi baru?
**A:** 
- Transaksi dibuat dari modul lain (Penjualan, Pembelian, dll)
- Sistem otomatis mencatat ke Journal Entry
- Journal Entry akan muncul di Buku Besar

## 📞 Bantuan

Jika ada pertanyaan atau masalah:
1. Check dokumentasi lengkap: `LEDGER_BOOK_FEATURE.md`
2. Hubungi IT Support
3. Atau kirim screenshot issue ke tim developer

---

**Update Terakhir**: 7 Oktober 2025
**Versi**: 1.0
**Status**: ✅ Aktif

