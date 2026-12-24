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
            $table->string('jenis_asal', 20)->nullable();
            $table->string('asal_negara', 100)->nullable();
            $table->string('sumber_lokal', 150)->nullable();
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
