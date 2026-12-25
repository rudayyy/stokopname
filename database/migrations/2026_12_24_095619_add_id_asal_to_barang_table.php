<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Kolom asal yang lama tidak dihapus karena formulir barang masih memakainya.
     */
    public function up(): void
    {
        Schema::table('barang', function (Blueprint $table) {
            $table->foreignId('id_asal')
                ->nullable()
                ->constrained('asal_barang', 'id_asal')
                ->restrictOnDelete();
        });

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
                    'kode_asal' => sprintf('ASL-%03d', DB::table('asal_barang')->count() + 1),
                    ...$asal,
                    'created_at' => now(),
                    'updated_at' => now(),
                ], 'id_asal');

            DB::table('barang')->where('id_barang', $barang->id_barang)->update(['id_asal' => $idAsal]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('barang', function (Blueprint $table) {
            $table->dropConstrainedForeignId('id_asal');
        });
    }
};
