@extends('admin.main')

@section('title', isset($asalToEdit) ? 'Edit Asal Barang' : 'Asal Barang')

@section('styles')
    <link rel="stylesheet" href="{{ asset('tambahbarang.css') }}">
    <style>
        .asal-list {
            width: min(100%, 860px);
            margin-top: 24px;
        }
    </style>
@endsection

@section('content')
    <section class="form-card">
        <h2>{{ isset($asalToEdit) ? 'Edit Asal Barang' : 'Tambah Asal Barang' }}</h2>

        <form action="{{ isset($asalToEdit) ? route('admin.asalbarang.update', $asalToEdit) : route('admin.asalbarang.store') }}" method="post">
            @csrf
            @if (isset($asalToEdit))
                @method('PUT')
            @endif

            <div class="field">
                <label for="jenis_asal">Jenis Asal</label>
                <select id="jenis_asal" name="jenis_asal" required>
                    <option value="">Pilih jenis asal</option>
                    @foreach (['impor' => 'Impor', 'lokal' => 'Lokal', 'ekspor' => 'Ekspor'] as $nilai => $teks)
                        <option value="{{ $nilai }}" @selected(old('jenis_asal', $asalToEdit->jenis_asal ?? '') === $nilai)>{{ $teks }}</option>
                    @endforeach
                </select>
                @error('jenis_asal')
                    <p role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="field">
                <label for="asal_negara">Negara Asal</label>
                <input type="text" id="asal_negara" name="asal_negara" value="{{ old('asal_negara', $asalToEdit->asal_negara ?? '') }}" maxlength="100" placeholder="Contoh: China, Taiwan">
                @error('asal_negara')
                    <p role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="field">
                <label for="sumber_lokal">Sumber Lokal / Supplier</label>
                <input type="text" id="sumber_lokal" name="sumber_lokal" value="{{ old('sumber_lokal', $asalToEdit->sumber_lokal ?? '') }}" maxlength="150" placeholder="Contoh: Kelontong, marketplace, supplier lokal">
                @error('sumber_lokal')
                    <p role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-card__actions">
                <button type="submit">{{ isset($asalToEdit) ? 'Simpan Perubahan' : 'Tambah Asal' }}</button>
                @if (isset($asalToEdit))
                    <a href="{{ route('admin.asalbarang') }}">Batal</a>
                @endif
            </div>
        </form>
    </section>

    <section class="form-card asal-list">
        <h2>Daftar Asal Barang</h2>

        @if ($daftarAsal->isEmpty())
            <p>Belum ada asal barang. Tambahkan lewat formulir di atas.</p>
        @else
            <div class="user-table-wrap">
                <table class="user-table" aria-label="Daftar asal barang">
                    <thead>
                        <tr>
                            <th>Jenis</th>
                            <th>Negara</th>
                            <th>Sumber</th>
                            <th>Jumlah Barang</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($daftarAsal as $asal)
                            <tr>
                                <td data-label="Jenis">{{ $asal->jenis_asal ? ucfirst($asal->jenis_asal) : '-' }}</td>
                                <td data-label="Negara">{{ $asal->asal_negara ?? '-' }}</td>
                                <td data-label="Sumber">{{ $asal->sumber_lokal ?? '-' }}</td>
                                <td data-label="Jumlah Barang">{{ $asal->barang_count }}</td>
                                <td data-label="Aksi">
                                    <div class="user-table__actions">
                                        <a href="{{ route('admin.asalbarang.edit', $asal) }}">Edit</a>
                                        <form class="form-hapus-asal" action="{{ route('admin.asalbarang.destroy', $asal) }}" method="post">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection

@section('scripts')
    <script>
        @if (session('success'))
            Swal.fire({
                title: 'Berhasil',
                text: @js(session('success')),
                icon: 'success',
                confirmButtonText: 'OK',
            });
        @elseif (session('error'))
            Swal.fire({
                title: 'Tidak bisa dihapus',
                text: @js(session('error')),
                icon: 'error',
                confirmButtonText: 'OK',
            });
        @endif

        document.querySelectorAll('.form-hapus-asal').forEach((form) => {
            form.addEventListener('submit', async (event) => {
                event.preventDefault();

                const hasilKonfirmasi = await Swal.fire({
                    title: 'Hapus asal barang?',
                    text: 'Apakah Anda yakin ingin menghapus asal barang ini?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#b42318',
                    cancelButtonColor: '#6b7280',
                    confirmButtonText: 'Ya, hapus',
                    cancelButtonText: 'Batal',
                });

                if (hasilKonfirmasi.isConfirmed) {
                    // submit() tidak memicu event submit lagi, jadi konfirmasi tidak berulang.
                    form.submit();
                }
            });
        });
    </script>
@endsection
