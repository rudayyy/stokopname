<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Sampai migrasi ini dijalankan, formulir barang hanya mengisi kolom asal lama,
     * jadi id_asal disamakan dengan isi kolom tersebut.
     */
    public function up(): void
    {
        $daftarBarang = DB::table('barang')
            ->orderBy('id_barang')
            ->get(['id_barang', 'jenis_asal', 'asal_negara', 'sumber_lokal']);

        foreach ($daftarBarang as $barang) {
            // Data lama tidak punya nama asal, jadi diambil dari isian yang paling spesifik.
            $namaAsal = $barang->sumber_lokal ?: $barang->asal_negara ?: ucfirst($barang->jenis_asal ?? '');

            if ($namaAsal === '') {
                continue;
            }

            $asal = ['nama_asal' => $namaAsal, 'negara_asal' => $barang->asal_negara ?: null];

            $idAsal = DB::table('asal_barang')->where($asal)->value('id_asal')
                ?? DB::table('asal_barang')->insertGetId([
                    'kode_asal' => $this->kodeAsalBerikutnya(),
                    ...$asal,
                    'created_at' => now(),
                    'updated_at' => now(),
                ], 'id_asal');

            DB::table('barang')->where('id_barang', $barang->id_barang)->update(['id_asal' => $idAsal]);
        }
    }

    /**
     * Tidak ada yang dikembalikan karena struktur tabel tidak berubah.
     */
    public function down(): void
    {
        //
    }

    private function kodeAsalBerikutnya(): string
    {
        $nomor = DB::table('asal_barang')->count();

        do {
            $nomor++;
            $kode = sprintf('ASL-%03d', $nomor);
        } while (DB::table('asal_barang')->where('kode_asal', $kode)->exists());

        return $kode;
    }
};
