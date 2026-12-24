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
     * @return array{jenis_asal: string, asal_negara: string|null, sumber_lokal: string|null}
     */
    private function validateAsal(Request $request, ?AsalBarang $asalBarang = null): array
    {
        $validated = $request->validate([
            'jenis_asal' => ['required', Rule::in(['impor', 'lokal', 'ekspor'])],
            'asal_negara' => ['nullable', 'string', 'max:100'],
            'sumber_lokal' => ['nullable', 'string', 'max:150'],
        ]);

        $asal = [
            'jenis_asal' => $validated['jenis_asal'],
            'asal_negara' => $validated['asal_negara'] ?? null,
            'sumber_lokal' => $validated['sumber_lokal'] ?? null,
        ];

        // Rule::unique tidak dipakai karena negara dan sumber boleh kosong (NULL).
        $sudahAda = AsalBarang::query()
            ->where($asal)
            ->when($asalBarang, fn ($query) => $query->whereKeyNot($asalBarang->getKey()))
            ->exists();

        if ($sudahAda) {
            throw ValidationException::withMessages([
                'jenis_asal' => 'Asal barang dengan data yang sama sudah ada.',
            ]);
        }

        return $asal;
    }
}
