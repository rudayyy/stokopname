<?php

namespace App\Http\Controllers;

use App\Models\AsalBarang;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AsalBarangController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        AsalBarang::create($this->validateAsal($request));

        return back()->with('success', 'Asal barang berhasil ditambahkan.');
    }

    public function update(Request $request, AsalBarang $asalBarang): RedirectResponse
    {
        $asalBarang->update($this->validateAsal($request, $asalBarang));

        return back()->with('success', 'Asal barang berhasil diperbarui.');
    }

    public function destroy(AsalBarang $asalBarang): RedirectResponse
    {
        $jumlahBarang = $asalBarang->barang()->count();

        if ($jumlahBarang > 0) {
            return back()->with(
                'error',
                'Asal barang masih dipakai '.$jumlahBarang.' barang, jadi tidak bisa dihapus.',
            );
        }

        $asalBarang->delete();

        return back()->with('success', 'Asal barang berhasil dihapus.');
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
