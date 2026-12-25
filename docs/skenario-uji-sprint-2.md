# Skenario Uji Sprint 2: Aplikasi Stok Opname

Item: S2-07. Penyusun: Putri Fatimah Azzahra, bersama Bima Yudha Pratama untuk pelaksanaan.
Status awal semua skenario: belum diuji. Kolom "Hasil sebenarnya" diisi setelah dicoba.

| No | Langkah | Data | Hasil yang diharapkan | Hasil sebenarnya | Status | Tanggal | Penguji |
|----|---------|------|-----------------------|------------------|--------|---------|---------|
| 1 | Login Admin, buat sesi opname, hitung satu barang, selesaikan sesi (PR #1) | Stok sistem 10, hitung fisik 12 | Cadangan stok bernilai 10, stok barang menjadi 12 | | Belum diuji | | |
| 2 | Admin membuat akun baru, logout, lalu login dengan akun itu (PR #3) | Akun Karyawan uji | Akun bisa login, kata sandi asli tidak tampil di halaman akun | | Belum diuji | | |
| 3 | Admin menambah, mengubah, mencari, dan menghapus Asal Barang (PR #6) | Satu asal kosong dan satu asal yang dipakai barang | Tambah, ubah, cari berhasil; asal kosong terhapus; asal yang dipakai ditolak | | Belum diuji | | |
| 4 | Ambil barang lewat tombol Ambil Barang di Daftar Barang dengan jumlah melebihi stok | TESTING3 (BRG-077328), stok 10, ambil 11 | Transaksi ditolak, muncul pesan, stok tetap 10 | Ditolak, muncul pesan "Jumlah yang diambil melebihi stok tersedia (10)", stok tetap 10 | Lulus | 25-12-2026 | Putri |
| 5 | Login Karyawan, buka alamat /laporan lalu /opname | Akun Karyawan uji | Kedua halaman tidak bisa diakses | Keduanya menampilkan 403 Forbidden | Lulus | 25-12-2026 | Putri |