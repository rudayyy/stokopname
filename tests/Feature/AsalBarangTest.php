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

    public function test_migrasi_memindahkan_asal_lama_tanpa_duplikat(): void
    {
        $migration = require database_path('migrations/2026_12_24_095619_add_id_asal_to_barang_table.php');
        $migration->down();

        $this->insertBarangLama('BRG-A', 'impor', 'Taiwan', null);
        $this->insertBarangLama('BRG-B', 'impor', 'Taiwan', null);
        $this->insertBarangLama('BRG-C', 'lokal', 'Indonesia', 'Toko Teknik Cirebon');
        $this->insertBarangLama('BRG-D', null, null, null);

        $migration->up();

        $barang = Barang::with('asalBarang')->get()->keyBy('kode_barang');

        $this->assertSame(2, AsalBarang::count());
        $this->assertSame('Taiwan', $barang['BRG-A']->asalBarang->asal_negara);
        $this->assertSame($barang['BRG-A']->id_asal, $barang['BRG-B']->id_asal);
        $this->assertSame('Toko Teknik Cirebon', $barang['BRG-C']->asalBarang->sumber_lokal);
        $this->assertNull($barang['BRG-D']->id_asal);
        $this->assertSame('Taiwan', $barang['BRG-A']->asal_negara);
    }

    public function test_migrasi_sinkron_menghubungkan_barang_setelah_t3(): void
    {
        $taiwan = AsalBarang::create(['jenis_asal' => 'impor', 'asal_negara' => 'Taiwan']);
        $this->insertBarangLama('BRG-G', 'impor', 'Taiwan', null);
        $this->insertBarangLama('BRG-H', 'lokal', null, 'Toko Teknik Cirebon');
        $this->insertBarangLama('BRG-I', 'impor', 'China', null);
        Barang::where('kode_barang', 'BRG-I')->update(['id_asal' => $taiwan->id_asal]);

        $migration = require database_path('migrations/2026_12_24_101353_sync_id_asal_on_barang_table.php');
        $migration->up();

        $barang = Barang::with('asalBarang')->get()->keyBy('kode_barang');

        $this->assertSame(3, AsalBarang::count());
        $this->assertSame($taiwan->id_asal, $barang['BRG-G']->id_asal);
        $this->assertSame('Toko Teknik Cirebon', $barang['BRG-H']->asalBarang->sumber_lokal);
        $this->assertSame('China', $barang['BRG-I']->asalBarang->asal_negara);
    }

    public function test_halaman_asal_barang_kosong_lalu_menampilkan_daftar(): void
    {
        $this->actingAs($this->createUserWithRole('Admin'));

        $this->get(route('admin.asalbarang'))
            ->assertOk()
            ->assertSee('Belum ada asal barang.');

        $asal = AsalBarang::create(['jenis_asal' => 'impor', 'asal_negara' => '<b>Taiwan</b>']);
        Barang::create(['kode_barang' => 'BRG-J', 'nama_barang' => 'Bearing', 'id_asal' => $asal->id_asal]);

        $this->get(route('admin.asalbarang'))
            ->assertOk()
            ->assertSee('<b>Taiwan</b>')
            ->assertDontSee('<b>Taiwan</b>', false)
            ->assertSee('<td data-label="Jumlah Barang">1</td>', false);
        $this->get(route('admin.asalbarang.edit', $asal))
            ->assertOk()
            ->assertSee('action="'.route('admin.asalbarang.update', $asal).'"', false)
            ->assertSee('value="impor" selected', false);
    }

    public function test_database_menolak_hapus_asal_yang_masih_dipakai(): void
    {
        $asal = AsalBarang::create(['jenis_asal' => 'impor', 'asal_negara' => 'China']);
        Barang::create([
            'kode_barang' => 'BRG-E',
            'nama_barang' => 'Bearing',
            'id_asal' => $asal->id_asal,
        ]);

        $this->assertSame('BRG-E', $asal->barang()->sole()->kode_barang);
        $this->expectException(QueryException::class);

        $asal->delete();
    }

    public function test_admin_dapat_menambah_asal_barang(): void
    {
        $response = $this->actingAs($this->createUserWithRole('Admin'))
            ->post(route('admin.asalbarang.store'), [
                'jenis_asal' => 'impor',
                'asal_negara' => 'Taiwan',
                'sumber_lokal' => '',
            ]);

        $response->assertRedirect()->assertSessionHas('success');
        $this->assertDatabaseHas('asal_barang', [
            'jenis_asal' => 'impor',
            'asal_negara' => 'Taiwan',
            'sumber_lokal' => null,
        ]);
    }

    public function test_asal_barang_yang_sama_ditolak_saat_tambah_dan_ubah(): void
    {
        $this->actingAs($this->createUserWithRole('Admin'));
        $taiwan = ['jenis_asal' => 'impor', 'asal_negara' => 'Taiwan'];
        AsalBarang::create($taiwan);
        $china = AsalBarang::create(['jenis_asal' => 'impor', 'asal_negara' => 'China']);

        $this->post(route('admin.asalbarang.store'), $taiwan)
            ->assertSessionHasErrors('jenis_asal');
        $this->put(route('admin.asalbarang.update', $china), $taiwan)
            ->assertSessionHasErrors('jenis_asal');

        $this->assertSame(2, AsalBarang::count());
        $this->assertSame('China', $china->fresh()->asal_negara);
    }

    public function test_jenis_asal_wajib_dan_harus_dikenal(): void
    {
        $this->actingAs($this->createUserWithRole('Admin'));

        $this->post(route('admin.asalbarang.store'), ['asal_negara' => 'Taiwan'])
            ->assertSessionHasErrors('jenis_asal');
        $this->post(route('admin.asalbarang.store'), ['jenis_asal' => 'planet'])
            ->assertSessionHasErrors('jenis_asal');

        $this->assertDatabaseCount('asal_barang', 0);
    }

    public function test_admin_dapat_mengubah_dan_menyimpan_ulang_asal_barang(): void
    {
        $this->actingAs($this->createUserWithRole('Admin'));
        $asal = AsalBarang::create(['jenis_asal' => 'lokal']);
        $dataBaru = ['jenis_asal' => 'lokal', 'sumber_lokal' => 'Toko Teknik Cirebon'];

        $this->put(route('admin.asalbarang.update', $asal), $dataBaru)
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');
        $this->put(route('admin.asalbarang.update', $asal), $dataBaru)
            ->assertSessionHasNoErrors();

        $this->assertSame('Toko Teknik Cirebon', $asal->fresh()->sumber_lokal);
    }

    public function test_hapus_asal_ditolak_bila_dipakai_dan_berhasil_bila_tidak(): void
    {
        $this->actingAs($this->createUserWithRole('Admin'));
        $dipakai = AsalBarang::create(['jenis_asal' => 'impor', 'asal_negara' => 'Taiwan']);
        $tidakDipakai = AsalBarang::create(['jenis_asal' => 'impor', 'asal_negara' => 'China']);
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
        $asal = AsalBarang::create(['jenis_asal' => 'impor', 'asal_negara' => 'Taiwan']);
        $data = ['jenis_asal' => 'lokal'];

        $this->post(route('admin.asalbarang.store'), $data)->assertRedirect(route('login'));

        $this->actingAs($this->createUserWithRole('Karyawan'));
        $this->get(route('admin.asalbarang'))->assertForbidden();
        $this->post(route('admin.asalbarang.store'), $data)->assertForbidden();
        $this->put(route('admin.asalbarang.update', $asal), $data)->assertForbidden();
        $this->delete(route('admin.asalbarang.destroy', $asal))->assertForbidden();

        $this->assertDatabaseCount('asal_barang', 1);
        $this->assertSame('impor', $asal->fresh()->jenis_asal);
    }

    public function test_panjang_negara_dan_sumber_dibatasi(): void
    {
        $this->actingAs($this->createUserWithRole('Admin'));

        $this->post(route('admin.asalbarang.store'), [
            'jenis_asal' => 'lokal',
            'asal_negara' => str_repeat('a', 101),
            'sumber_lokal' => str_repeat('b', 151),
        ])->assertSessionHasErrors(['asal_negara', 'sumber_lokal']);
        $this->assertDatabaseCount('asal_barang', 0);

        $this->post(route('admin.asalbarang.store'), [
            'jenis_asal' => 'lokal',
            'asal_negara' => str_repeat('a', 100),
            'sumber_lokal' => str_repeat('b', 150),
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('asal_barang', 1);
    }

    public function test_tamu_diarahkan_ke_login_untuk_semua_rute_asal_barang(): void
    {
        $asal = AsalBarang::create(['jenis_asal' => 'impor', 'asal_negara' => 'Taiwan']);
        $login = route('login');

        $this->get(route('admin.asalbarang'))->assertRedirect($login);
        $this->get(route('admin.asalbarang.edit', $asal))->assertRedirect($login);
        $this->put(route('admin.asalbarang.update', $asal), ['jenis_asal' => 'lokal'])->assertRedirect($login);
        $this->delete(route('admin.asalbarang.destroy', $asal))->assertRedirect($login);

        $this->assertSame('impor', $asal->fresh()->jenis_asal);
    }

    public function test_karyawan_tidak_dapat_membuka_halaman_edit_asal(): void
    {
        $asal = AsalBarang::create(['jenis_asal' => 'impor', 'asal_negara' => 'Taiwan']);

        $this->actingAs($this->createUserWithRole('Karyawan'))
            ->get(route('admin.asalbarang.edit', $asal))
            ->assertForbidden();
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
