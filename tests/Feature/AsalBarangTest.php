<?php

namespace Tests\Feature;

use App\Models\AsalBarang;
use App\Models\Barang;
use App\Models\Role;
use App\Models\User;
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

    public function test_migrasi_sinkron_menghubungkan_barang_setelah_t3(): void
    {
        $taiwan = AsalBarang::create(['kode_asal' => 'ASL-002', 'nama_asal' => 'Taiwan', 'negara_asal' => 'Taiwan']);
        $this->insertBarangLama('BRG-G', 'impor', 'Taiwan', null);
        $this->insertBarangLama('BRG-H', 'lokal', null, 'Toko Teknik Cirebon');
        $this->insertBarangLama('BRG-I', 'impor', 'China', null);
        Barang::where('kode_barang', 'BRG-I')->update(['id_asal' => $taiwan->id_asal]);

        $migration = require database_path('migrations/2026_12_24_101353_sync_id_asal_on_barang_table.php');
        $migration->up();

        $barang = Barang::with('asalBarang')->get()->keyBy('kode_barang');

        $this->assertSame(3, AsalBarang::count());
        $this->assertSame($taiwan->id_asal, $barang['BRG-G']->id_asal);
        $this->assertSame('Toko Teknik Cirebon', $barang['BRG-H']->asalBarang->nama_asal);
        $this->assertSame('China', $barang['BRG-I']->asalBarang->nama_asal);
    }

    public function test_halaman_asal_barang_kosong_lalu_menampilkan_daftar(): void
    {
        $this->actingAs($this->createUserWithRole('Admin'));

        $this->get(route('admin.asalbarang'))
            ->assertOk()
            ->assertSee('Belum ada asal barang.');

        $asal = AsalBarang::create([...self::TAIWAN, 'nama_asal' => '<b>Taiwan</b>']);
        Barang::create(['kode_barang' => 'BRG-J', 'nama_barang' => 'Bearing', 'id_asal' => $asal->id_asal]);

        $this->get(route('admin.asalbarang'))
            ->assertOk()
            ->assertSee('<b>Taiwan</b>')
            ->assertDontSee('<b>Taiwan</b>', false)
            ->assertSee('<td data-label="Jumlah Barang">1</td>', false);
    }

    public function test_daftar_asal_dapat_dicari_dengan_nama_atau_kode(): void
    {
        $this->actingAs($this->createUserWithRole('Admin'));
        AsalBarang::create(self::TAIWAN);
        AsalBarang::create(['kode_asal' => 'ASL-102', 'nama_asal' => 'CV Mitra Mesin']);

        $this->get(route('admin.asalbarang', ['cari' => 'mitra']))
            ->assertOk()
            ->assertSee('CV Mitra Mesin')
            ->assertDontSee('Taiwan Bearing Co');
        $this->get(route('admin.asalbarang', ['cari' => 'ASL-101']))
            ->assertSee('Taiwan Bearing Co')
            ->assertDontSee('CV Mitra Mesin');
        $this->get(route('admin.asalbarang', ['cari' => 'tidak ada']))
            ->assertSee('Tidak ada asal barang yang cocok');
    }

    public function test_formulir_tambah_dan_edit_asal_dapat_dibuka(): void
    {
        $this->actingAs($this->createUserWithRole('Admin'));
        $asal = AsalBarang::create(self::TAIWAN);

        $this->get(route('admin.asalbarang.create'))
            ->assertOk()
            ->assertSee('action="'.route('admin.asalbarang.store').'"', false);
        $this->get(route('admin.asalbarang.edit', $asal))
            ->assertOk()
            ->assertSee('action="'.route('admin.asalbarang.update', $asal).'"', false)
            ->assertSee('value="Taiwan Bearing Co"', false);
    }

    public function test_admin_dapat_menambah_asal_barang(): void
    {
        $response = $this->actingAs($this->createUserWithRole('Admin'))
            ->post(route('admin.asalbarang.store'), [
                'kode_asal' => 'ASL-005',
                'nama_asal' => 'PT Sinar Mesin',
                'negara_asal' => '',
                'kontak' => '0812-3456-7890',
                'alamat' => 'Jl. Industri No. 5, Cirebon',
            ]);

        $response->assertRedirect()->assertSessionHas('success');
        $this->assertDatabaseHas('asal_barang', [
            'kode_asal' => 'ASL-005',
            'nama_asal' => 'PT Sinar Mesin',
            'negara_asal' => null,
            'kontak' => '0812-3456-7890',
            'alamat' => 'Jl. Industri No. 5, Cirebon',
        ]);
    }

    public function test_kode_asal_yang_sama_ditolak_saat_tambah_dan_ubah(): void
    {
        $this->actingAs($this->createUserWithRole('Admin'));
        AsalBarang::create(self::TAIWAN);
        $lain = AsalBarang::create(['kode_asal' => 'ASL-102', 'nama_asal' => 'CV Mitra Mesin']);

        $this->post(route('admin.asalbarang.store'), self::TAIWAN)
            ->assertSessionHasErrors('kode_asal');
        $this->put(route('admin.asalbarang.update', $lain), self::TAIWAN)
            ->assertSessionHasErrors('kode_asal');

        $this->assertSame(2, AsalBarang::count());
        $this->assertSame('CV Mitra Mesin', $lain->fresh()->nama_asal);
    }

    public function test_kode_dan_nama_asal_wajib_diisi(): void
    {
        $this->actingAs($this->createUserWithRole('Admin'))
            ->post(route('admin.asalbarang.store'), ['negara_asal' => 'Taiwan'])
            ->assertSessionHasErrors(['kode_asal', 'nama_asal']);

        $this->assertDatabaseCount('asal_barang', 0);
    }

    public function test_admin_dapat_mengubah_asal_tanpa_mengganti_kode(): void
    {
        $this->actingAs($this->createUserWithRole('Admin'));
        $asal = AsalBarang::create(self::TAIWAN);

        $this->put(route('admin.asalbarang.update', $asal), [...self::TAIWAN, 'nama_asal' => 'Taiwan Bearing Ltd'])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->assertSame('Taiwan Bearing Ltd', $asal->fresh()->nama_asal);
    }

    public function test_hapus_asal_ditolak_bila_dipakai_dan_berhasil_bila_tidak(): void
    {
        $this->actingAs($this->createUserWithRole('Admin'));
        $dipakai = AsalBarang::create(self::TAIWAN);
        $tidakDipakai = AsalBarang::create(['kode_asal' => 'ASL-102', 'nama_asal' => 'CV Mitra Mesin']);
        Barang::create([
            'kode_barang' => 'BRG-F',
            'nama_barang' => 'Bearing',
            'id_asal' => $dipakai->id_asal,
        ]);

        $this->delete(route('admin.asalbarang.destroy', $dipakai))
            ->assertRedirect()
            ->assertSessionHas('error', 'Asal barang masih dipakai 1 barang, jadi tidak bisa dihapus.');
        $this->delete(route('admin.asalbarang.destroy', $tidakDipakai))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertModelExists($dipakai);
        $this->assertModelMissing($tidakDipakai);
    }

    public function test_tamu_dan_karyawan_tidak_dapat_mengelola_asal_barang(): void
    {
        $asal = AsalBarang::create(self::TAIWAN);
        $data = ['kode_asal' => 'ASL-102', 'nama_asal' => 'CV Mitra Mesin'];

        $this->post(route('admin.asalbarang.store'), $data)->assertRedirect(route('login'));

        $this->actingAs($this->createUserWithRole('Karyawan'));
        $this->get(route('admin.asalbarang'))->assertForbidden();
        $this->post(route('admin.asalbarang.store'), $data)->assertForbidden();
        $this->put(route('admin.asalbarang.update', $asal), $data)->assertForbidden();
        $this->delete(route('admin.asalbarang.destroy', $asal))->assertForbidden();

        $this->assertDatabaseCount('asal_barang', 1);
        $this->assertSame('ASL-101', $asal->fresh()->kode_asal);
    }

    public function test_panjang_dan_format_isian_asal_dibatasi(): void
    {
        $this->actingAs($this->createUserWithRole('Admin'));

        $this->post(route('admin.asalbarang.store'), [
            'kode_asal' => str_repeat('a', 51),
            'nama_asal' => str_repeat('b', 151),
            'negara_asal' => str_repeat('c', 101),
            'kontak' => str_repeat('1', 51),
            'alamat' => str_repeat('d', 1001),
        ])->assertSessionHasErrors(['kode_asal', 'nama_asal', 'negara_asal', 'kontak', 'alamat']);
        $this->post(route('admin.asalbarang.store'), ['kode_asal' => 'ASL 001', 'nama_asal' => 'PT Sinar Mesin'])
            ->assertSessionHasErrors('kode_asal');
        $this->assertDatabaseCount('asal_barang', 0);

        $this->post(route('admin.asalbarang.store'), [
            'kode_asal' => str_repeat('a', 50),
            'nama_asal' => str_repeat('b', 150),
            'negara_asal' => str_repeat('c', 100),
            'kontak' => str_repeat('1', 50),
            'alamat' => str_repeat('d', 1000),
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('asal_barang', 1);
    }

    public function test_tamu_diarahkan_ke_login_untuk_semua_rute_asal_barang(): void
    {
        $asal = AsalBarang::create(self::TAIWAN);
        $login = route('login');

        $this->get(route('admin.asalbarang'))->assertRedirect($login);
        $this->get(route('admin.asalbarang.create'))->assertRedirect($login);
        $this->get(route('admin.asalbarang.edit', $asal))->assertRedirect($login);
        $this->put(route('admin.asalbarang.update', $asal), [...self::TAIWAN, 'nama_asal' => 'Diubah'])->assertRedirect($login);
        $this->delete(route('admin.asalbarang.destroy', $asal))->assertRedirect($login);

        $this->assertSame('Taiwan Bearing Co', $asal->fresh()->nama_asal);
    }

    public function test_karyawan_tidak_dapat_membuka_formulir_asal(): void
    {
        $asal = AsalBarang::create(self::TAIWAN);
        $this->actingAs($this->createUserWithRole('Karyawan'));

        $this->get(route('admin.asalbarang.create'))->assertForbidden();
        $this->get(route('admin.asalbarang.edit', $asal))->assertForbidden();
    }

    private function createUserWithRole(string $namaRole): User
    {
        $role = Role::create(['nama_role' => $namaRole]);

        return User::create([
            'username' => 'uji-'.strtolower($namaRole),
            'name' => 'Uji '.$namaRole,
            'password' => 'password-uji',
            'id_role' => $role->id_role,
        ]);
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
