@extends('admin.main')

@section('title', 'Asal Barang')

@section('styles')
    <link rel="stylesheet" href="{{ asset('tambahbarang.css') }}">
    <style>
        .asal-list {
            width: min(100%, 1000px);
        }

        @media (min-width: 601px) {
            .asal-list th,
            .asal-list td:first-child {
                white-space: nowrap;
            }

            .asal-list .user-table__actions {
                flex-wrap: nowrap;
            }
        }
    </style>
@endsection

@section('content')
    <section class="form-card asal-list">
        <h2>Asal Barang</h2>

        <form action="{{ route('admin.asalbarang') }}" method="get">
            <div class="field">
                <label for="cari">Cari Asal Barang</label>
                <input type="search" id="cari" name="cari" value="{{ $cari }}" maxlength="100" placeholder="Cari nama atau kode asal...">
            </div>

            <div class="form-card__actions">
                <button type="submit">Cari</button>
                <a href="{{ route('admin.asalbarang.create') }}">Tambah Asal</a>
                @if ($cari)
                    <a href="{{ route('admin.asalbarang') }}">Hapus Pencarian</a>
                @endif
            </div>
        </form>

        @if ($daftarAsal->isEmpty())
            <p>{{ $cari ? 'Tidak ada asal barang yang cocok dengan pencarian.' : 'Belum ada asal barang. Tambahkan lewat tombol Tambah Asal.' }}</p>
        @else
            <p>{{ $daftarAsal->count() }} asal {{ $cari ? 'ditemukan' : 'terdaftar' }}</p>

            <div class="user-table-wrap">
                <table class="user-table" aria-label="Daftar asal barang">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Nama</th>
                            <th>Negara</th>
                            <th>Kontak</th>
                            <th>Jumlah Barang</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($daftarAsal as $asal)
                            <tr>
                                <td data-label="Kode">{{ $asal->kode_asal }}</td>
                                <td data-label="Nama">{{ $asal->nama_asal }}</td>
                                <td data-label="Negara">{{ $asal->negara_asal ?? '-' }}</td>
                                <td data-label="Kontak">{{ $asal->kontak ?? '-' }}</td>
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
