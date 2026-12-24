<?php

namespace App\Http\Controllers;

use App\Models\AsalBarang;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AsalBarangController extends Controller
{
    public function index(): View
    {
        return view('admin.asalbarang', ['daftarAsal' => $this->getDaftarAsal()]);
    }

    public function edit(AsalBarang $asalBarang): View
    {
        return view('admin.asalbarang', [
            'daftarAsal' => $this->getDaftarAsal(),
            'asalToEdit' => $asalBarang,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        AsalBarang::create($this->validateAsal($request));

        return redirect()->route('admin.asalbarang')->with('success', 'Asal barang berhasil ditambahkan.');
    }

    public function update(Request $request, AsalBarang $asalBarang): RedirectResponse
    {
        $asalBarang->update($this->validateAsal($request, $asalBarang));

        return redirect()->route('admin.asalbarang')->with('success', 'Asal barang berhasil diperbarui.');
    }

    public function destroy(AsalBarang $asalBarang): RedirectResponse
    {
        $jumlahBarang = $asalBarang->barang()->count();

        if ($jumlahBarang > 0) {
            return redirect()->route('admin.asalbarang')->with(
                'error',
                'Asal barang masih dipakai '.$jumlahBarang.' barang, jadi tidak bisa dihapus.',
            );
        }

        $asalBarang->delete();

        return redirect()->route('admin.asalbarang')->with('success', 'Asal barang berhasil dihapus.');
    }

    /**
     * @return Collection<int, AsalBarang>
     */
    private function getDaftarAsal(): Collection
    {
        return AsalBarang::query()
            ->withCount('barang')
            ->orderBy('jenis_asal')
            ->orderBy('asal_negara')
            ->orderBy('sumber_lokal')
            ->get();
    }

    /**
     * @return array{kode_asal: string, nama_asal: string, negara_asal?: string|null, kontak?: string|null, alamat?: string|null}
     */
    private function validateAsal(Request $request, ?AsalBarang $asalBarang = null): array
    {
        return $request->validate([
            'kode_asal' => [
                'required',
                'string',
                'max:50',
                'alpha_dash:ascii',
                Rule::unique('asal_barang', 'kode_asal')->ignore($asalBarang),
            ],
            'nama_asal' => ['required', 'string', 'max:150'],
            'negara_asal' => ['nullable', 'string', 'max:100'],
            'kontak' => ['nullable', 'string', 'max:50'],
            'alamat' => ['nullable', 'string', 'max:1000'],
        ]);
    }
}
