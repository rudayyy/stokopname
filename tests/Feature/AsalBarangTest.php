<?php

namespace Tests\Feature;

use App\Models\AsalBarang;
use App\Models\Barang;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AsalBarangTest extends TestCase
{
    use RefreshDatabase;

    private const TAIWAN = ['kode_asal' => 'ASL-101', 'nama_asal' => 'Taiwan Bearing Co', 'negara_asal' => 'Taiwan'];

    public function test_migrasi_memindahkan_asal_lama_tanpa_duplikat(): void
    {
        $migration = require database_path('migrations/2026_12_24_095619_add_id_asal_to_barang_table.php');
        $migration->down();

        $this->insertBarangLama('BRG-A', 'impor', 'Taiwan', null);
        $this->insertBarangLama('BRG-B', 'impor', 'Taiwan', null);
        $this->insertBarangLama('BRG-C', 'lokal', 'Indonesia', 'Toko Teknik Cirebon');
        $this->insertBarangLama('BRG-D', null, null, null);
        $this->insertBarangLama('BRG-E', 'lokal', null, null);

        $migration->up();

        $barang = Barang::with('asalBarang')->get()->keyBy('kode_barang');

        $this->assertSame(['ASL-001', 'ASL-002', 'ASL-003'], AsalBarang::orderBy('id_asal')->pluck('kode_asal')->all());
        $this->assertSame('Taiwan', $barang['BRG-A']->asalBarang->nama_asal);
        $this->assertSame($barang['BRG-A']->id_asal, $barang['BRG-B']->id_asal);
        $this->assertSame('Toko Teknik Cirebon', $barang['BRG-C']->asalBarang->nama_asal);
        $this->assertSame('Indonesia', $barang['BRG-C']->asalBarang->negara_asal);
        $this->assertNull($barang['BRG-D']->id_asal);
        $this->assertSame('Lokal', $barang['BRG-E']->asalBarang->nama_asal);
        $this->assertSame('Taiwan', $barang['BRG-A']->asal_negara);
    }

    public function test_database_menolak_hapus_asal_yang_masih_dipakai(): void
    {
        $asal = AsalBarang::create(self::TAIWAN);
        Barang::create([
            'kode_barang' => 'BRG-E',
            'nama_barang' => 'Bearing',
            'id_asal' => $asal->id_asal,
        ]);

        $this->assertSame('BRG-E', $asal->barang()->sole()->kode_barang);
        $this->expectException(QueryException::class);

        $asal->delete();
    }

    private function insertBarangLama(string $kode, ?string $jenis, ?string $negara, ?string $sumber): void
    {
        DB::table('barang')->insert([
            'kode_barang' => $kode,
            'nama_barang' => 'Barang '.$kode,
            'jenis_asal' => $jenis,
            'asal_negara' => $negara,
            'sumber_lokal' => $sumber,
        ]);
    }
}
