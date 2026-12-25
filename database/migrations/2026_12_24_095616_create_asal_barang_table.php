<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('asal_barang', function (Blueprint $table) {
            $table->id('id_asal');
            $table->string('kode_asal', 50)->unique();
            $table->string('nama_asal', 150);
            $table->string('negara_asal', 100)->nullable();
            $table->string('kontak', 50)->nullable();
            $table->text('alamat')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('asal_barang');
    }
};
