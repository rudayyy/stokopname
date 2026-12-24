@extends('admin.main')

@section('title', isset($asalToEdit) ? 'Edit Asal Barang' : 'Tambah Asal Barang')

@section('styles')
    <link rel="stylesheet" href="{{ asset('tambahbarang.css') }}">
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
                <label for="kode_asal">Kode Asal</label>
                <input type="text" id="kode_asal" name="kode_asal" value="{{ old('kode_asal', $asalToEdit->kode_asal ?? '') }}" maxlength="50" placeholder="Contoh: ASL-001" required>
                @error('kode_asal')
                    <p role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="field">
                <label for="nama_asal">Nama Asal / Pemasok</label>
                <input type="text" id="nama_asal" name="nama_asal" value="{{ old('nama_asal', $asalToEdit->nama_asal ?? '') }}" maxlength="150" placeholder="Contoh: PT Sinar Mesin" required>
                @error('nama_asal')
                    <p role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="field">
                <label for="negara_asal">Negara Asal</label>
                <input type="text" id="negara_asal" name="negara_asal" value="{{ old('negara_asal', $asalToEdit->negara_asal ?? '') }}" maxlength="100" placeholder="Diisi untuk barang impor">
                @error('negara_asal')
                    <p role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="field">
                <label for="kontak">Kontak</label>
                <input type="text" id="kontak" name="kontak" value="{{ old('kontak', $asalToEdit->kontak ?? '') }}" maxlength="50" placeholder="Contoh: 0812-3456-7890">
                @error('kontak')
                    <p role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="field">
                <label for="alamat">Alamat</label>
                <textarea id="alamat" name="alamat" rows="3" maxlength="1000">{{ old('alamat', $asalToEdit->alamat ?? '') }}</textarea>
                @error('alamat')
                    <p role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-card__actions">
                <button type="submit">{{ isset($asalToEdit) ? 'Simpan Perubahan' : 'Simpan Asal' }}</button>
                <a href="{{ route('admin.asalbarang') }}">Batal</a>
            </div>
        </form>
    </section>
@endsection
