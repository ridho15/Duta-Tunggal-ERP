<?php

namespace Database\Seeders;

use App\Models\Cabang;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class CabangSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create cabangs with unique kode values using updateOrCreate
        $created = 0;
        $attempts = 0;
        $maxAttempts = 100; // Prevent infinite loops

        while ($created < 20 && $attempts < $maxAttempts) {
            $attempts++;

            // Generate fake data
            $kode = 'CBG-' . fake()->unique()->numerify('###');
            $nama = 'Cabang ' . fake()->city;
            $alamat = fake()->address;
            $telepon = fake()->phoneNumber;
            $kenaikan_harga = fake()->randomFloat(2, 0, 20);
            $status = fake()->boolean(50);
            $warna_background = fake()->safeHexColor;
            $tipe_penjualan = fake()->randomElement(['Semua', 'Pajak', 'Non Pajak']);
            $kode_invoice_pajak = 'INV-PJK-' . fake()->unique()->numerify('###');
            $kode_invoice_non_pajak = 'INV-NPJK-' . fake()->unique()->numerify('###');
            $kode_invoice_pajak_walkin = 'INV-WPJK-' . fake()->unique()->numerify('###');
            $nama_kwitansi = 'Kwitansi ' . fake()->company;
            $label_invoice_pajak = 'Pajak ' . fake()->word;
            $label_invoice_non_pajak = 'Non Pajak ' . fake()->word;
            $lihat_stok_cabang_lain = fake()->boolean;

            // Try to create or update cabang
            $cabang = \App\Models\Cabang::updateOrCreate(
                ['kode' => $kode],
                [
                    'nama' => $nama,
                    'alamat' => $alamat,
                    'telepon' => $telepon,
                    'kenaikan_harga' => $kenaikan_harga,
                    'status' => $status,
                    'warna_background' => $warna_background,
                    'tipe_penjualan' => $tipe_penjualan,
                    'kode_invoice_pajak' => $kode_invoice_pajak,
                    'kode_invoice_non_pajak' => $kode_invoice_non_pajak,
                    'kode_invoice_pajak_walkin' => $kode_invoice_pajak_walkin,
                    'nama_kwitansi' => $nama_kwitansi,
                    'label_invoice_pajak' => $label_invoice_pajak,
                    'label_invoice_non_pajak' => $label_invoice_non_pajak,
                    'logo_invoice_non_pajak' => null,
                    'lihat_stok_cabang_lain' => $lihat_stok_cabang_lain,
                ]
            );

            // If this is a new record (not updated), count it
            if ($cabang->wasRecentlyCreated) {
                $created++;
            }
        }

        $this->command->info("Created/updated {$created} cabang records after {$attempts} attempts.");
    }
}
