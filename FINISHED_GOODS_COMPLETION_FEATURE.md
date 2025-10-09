# Fitur Penyelesaian Barang Jadi (Finished Goods Completion)

## Deskripsi
Fitur Penyelesaian Barang Jadi adalah tahap akhir dari proses produksi di mana produk yang sudah selesai diproduksi dipindahkan dari status Work in Process (WIP/BDP) menjadi Finished Goods (Barang Jadi).

## Alur Proses

### 1. Membuat Penyelesaian Barang Jadi
1. Buka menu **Manufacturing Order > Penyelesaian Barang Jadi**
2. Klik tombol **Create** untuk membuat penyelesaian baru
3. Isi form dengan informasi berikut:
   - **Nomor Penyelesaian**: Otomatis dibuat dengan format `FGC-YYYYMMDD-XXXX`
   - **Nomor Rencana Kerja**: Pilih rencana produksi yang sudah dalam proses
   - **Produk yang Selesai**: Otomatis terisi dari rencana kerja yang dipilih
   - **Kuantitas**: Jumlah produk yang diselesaikan
   - **Satuan**: Otomatis terisi dari produk
   - **Total Biaya**: Otomatis dihitung dari total biaya material yang diambil (WIP)
   - **Tanggal Penyelesaian**: Tanggal penyelesaian produk
   - **Gudang**: Lokasi penyimpanan barang jadi
   - **Rak**: Rak penyimpanan (opsional)
   - **Catatan**: Catatan tambahan (opsional)
4. Klik **Create** untuk menyimpan

### 2. Status Penyelesaian
- **Draft**: Penyelesaian masih dalam status draft, belum diproses
- **Completed**: Penyelesaian sudah diproses dan jurnal sudah dibuat
- **Cancelled**: Penyelesaian dibatalkan

### 3. Menyelesaikan Penyelesaian (Proses)
1. Dari daftar penyelesaian, klik tombol **Selesaikan** pada record dengan status Draft
2. Sistem akan:
   - Membuat jurnal otomatis untuk memindahkan biaya dari WIP ke Barang Jadi
   - Menambah stock barang jadi di gudang yang ditentukan
   - Membuat stock movement untuk tracking
   - Mengupdate status menjadi "Completed"

## Jurnal Otomatis

Ketika penyelesaian diproses, sistem akan membuat jurnal otomatis:

```
Dr. 1140.03 Persediaan Barang Jadi        xxx
    Cr. 1140.02 Persediaan BDP            xxx
```

**Penjelasan:**
- **Persediaan Barang Jadi (1140.03)** bertambah karena produk selesai diproduksi
- **Barang Dalam Proses (1140.02)** berkurang karena biaya produksi sudah dialihkan ke barang jadi

## Perhitungan Biaya

Total biaya (Total Cost) dihitung dari:
- Total biaya bahan baku yang diambil melalui Material Issue untuk rencana produksi tersebut
- Biaya ini sudah terakumulasi di akun WIP (1140.02) dari proses Material Issue sebelumnya

## Integrasi dengan Modul Lain

### 1. Rencana Produksi (Production Plan)
- Penyelesaian barang jadi harus memilih rencana produksi yang sudah ada
- Hanya rencana produksi dengan status "In Progress" atau "Scheduled" yang bisa dipilih
- Produk, kuantitas, dan satuan otomatis diambil dari rencana produksi

### 2. Material Issue (Pengambilan Bahan Baku)
- Total biaya dihitung dari semua material issue yang terkait dengan rencana produksi
- Hanya material issue dengan tipe "Issue" dan status "Completed" yang dihitung

### 3. Inventory (Persediaan)
- Setelah diproses, stock barang jadi akan bertambah di gudang yang ditentukan
- Stock movement tercatat untuk tracking

### 4. Journal Entry (Jurnal)
- Jurnal otomatis dibuat dengan tipe "finished_goods_completion"
- Jurnal terhubung ke record penyelesaian melalui source_type dan source_id

## Fitur Tambahan

### 1. Filter
- Filter berdasarkan status (Draft/Completed/Cancelled)
- Filter berdasarkan tanggal penyelesaian (dari - sampai)
- Filter untuk melihat data yang sudah dihapus (soft delete)

### 2. Kolom Tabel
- Nomor Penyelesaian
- No. Rencana Kerja
- Produk (dengan SKU)
- Kuantitas (dengan satuan)
- Total Biaya (dalam IDR)
- Tanggal Selesai
- Gudang
- Status (dengan badge berwarna)
- Tanggal Dibuat

### 3. Aksi
- **Edit**: Mengubah penyelesaian (hanya untuk status Draft)
- **Selesaikan**: Memproses penyelesaian dan membuat jurnal otomatis
- **Delete**: Menghapus penyelesaian (soft delete)

## Validasi

### 1. Saat Membuat
- Nomor rencana kerja wajib diisi
- Produk wajib diisi (otomatis dari rencana kerja)
- Kuantitas harus lebih besar dari 0
- Tanggal penyelesaian wajib diisi

### 2. Saat Memproses
- Status harus "Draft"
- Total biaya harus lebih besar dari 0
- Harus ada COA untuk 1140.02 (BDP) dan 1140.03 (Barang Jadi)

## Tips Penggunaan

1. **Pastikan Material Sudah Diambil**: Sebelum membuat penyelesaian, pastikan semua material sudah diambil melalui Material Issue
2. **Cek Total Biaya**: Total biaya yang ditampilkan adalah akumulasi dari semua material yang diambil
3. **Tentukan Gudang**: Pilih gudang penyimpanan untuk barang jadi agar stock terupdate dengan benar
4. **Proses Segera**: Setelah membuat penyelesaian dalam status Draft, segera proses dengan klik "Selesaikan"
5. **Cek Jurnal**: Setelah diproses, cek jurnal untuk memastikan pencatatan sudah benar

## Troubleshooting

### Total Biaya Nol atau Tidak Sesuai
- Pastikan Material Issue sudah dibuat dan berstatus "Completed"
- Pastikan Material Issue terkait dengan Production Plan yang sama
- Cek apakah biaya material sudah diisi dengan benar

### Tidak Bisa Memproses
- Pastikan status masih "Draft"
- Pastikan COA 1140.02 dan 1140.03 sudah ada di Chart of Accounts
- Pastikan total biaya lebih besar dari 0

### Stock Tidak Bertambah
- Pastikan gudang sudah dipilih saat membuat penyelesaian
- Cek di menu Inventory > Stock Movement untuk melihat pergerakan stock
- Pastikan proses "Selesaikan" sudah dilakukan (status = Completed)

## Contoh Kasus

### Kasus 1: Produksi Kursi
1. Production Plan: RP-20251008-0001 untuk 10 unit Kursi Kayu
2. Material Issue: MI-20251008-0001 dengan total biaya Rp 500,000
3. Material Issue: MI-20251008-0002 dengan total biaya Rp 300,000
4. Total biaya WIP: Rp 800,000
5. Finished Goods Completion:
   - Nomor: FGC-20251008-0001
   - Produk: Kursi Kayu
   - Kuantitas: 10 unit
   - Total Biaya: Rp 800,000 (otomatis)
   - Biaya per unit: Rp 80,000
6. Jurnal:
   ```
   Dr. 1140.03 Persediaan Barang Jadi    Rp 800,000
       Cr. 1140.02 Persediaan BDP        Rp 800,000
   ```
7. Stock barang jadi bertambah 10 unit di gudang yang ditentukan
