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
        $daftarAsal = DB::table('barang')
            ->select('jenis_asal', 'asal_negara', 'sumber_lokal')
            ->whereNotNull('jenis_asal')
            ->orWhereNotNull('asal_negara')
            ->orWhereNotNull('sumber_lokal')
            ->distinct()
            ->get();

        foreach ($daftarAsal as $asal) {
            $kolomAsal = (array) $asal;

            $idAsal = DB::table('asal_barang')->where($kolomAsal)->value('id_asal')
                ?? DB::table('asal_barang')->insertGetId([
                    ...$kolomAsal,
                    'created_at' => now(),
                    'updated_at' => now(),
                ], 'id_asal');

            DB::table('barang')->where($kolomAsal)->update(['id_asal' => $idAsal]);
        }
    }

    /**
     * Tidak ada yang dikembalikan karena struktur tabel tidak berubah.
     */
    public function down(): void
    {
        //
    }
};
