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

        $daftarAsal = DB::table('barang')
            ->select('jenis_asal', 'asal_negara', 'sumber_lokal')
            ->whereNotNull('jenis_asal')
            ->orWhereNotNull('asal_negara')
            ->orWhereNotNull('sumber_lokal')
            ->distinct()
            ->get();

        foreach ($daftarAsal as $asal) {
            $kolomAsal = (array) $asal;

            $idAsal = DB::table('asal_barang')->insertGetId([
                ...$kolomAsal,
                'created_at' => now(),
                'updated_at' => now(),
            ], 'id_asal');

            DB::table('barang')->where($kolomAsal)->update(['id_asal' => $idAsal]);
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
