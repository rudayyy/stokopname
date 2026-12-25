@extends('admin.main')

@section('title', isset($userToEdit) ? 'Edit Akun' : 'Buat Akun')

@section('styles')
    <link rel="stylesheet" href="{{ asset('tambahbarang.css') }}">
    <style>
        /* === Style untuk tombol preview password === */
        .field {
            position: relative;
        }

        .password-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }

        .password-wrapper input {
            padding-right: 45px !important;
            width: 100%;
        }

        .toggle-password {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            background: transparent;
            border: none;
            cursor: pointer;
            padding: 5px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #6b7280;
            transition: color 0.2s ease;
        }

        .toggle-password:hover {
            color: #1f4e79;
        }

        .toggle-password svg {
            width: 20px;
            height: 20px;
            pointer-events: none;
        }

        .toggle-password .icon-eye-off {
            display: none;
        }

        .toggle-password.active .icon-eye {
            display: none;
        }

        .toggle-password.active .icon-eye-off {
            display: block;
        }
    </style>
@endsection

@section('content')
    <section class="form-card">
        <h2>{{ isset($userToEdit) ? 'Edit Akun' : 'Buat Akun' }}</h2>

        <form action="{{ isset($userToEdit) ? route('admin.buatakun.update', $userToEdit) : route('admin.buatakun.store') }}" method="post">
            @csrf
            @if (isset($userToEdit))
                @method('PUT')
            @endif

            <div class="field">
                <label for="username">Username</label>
                <input
                    type="text"
                    id="username"
                    name="username"
                    maxlength="50"
                    value="{{ old('username', $userToEdit->username ?? '') }}"
                    autocomplete="username"
                    required
                >
                @error('username')
                    <p role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="field">
                <label for="password">Password</label>
                @if (isset($userToEdit))
                    <p>Kosongkan jika tidak ingin mengubah password.</p>
                @endif
                <div class="password-wrapper">
                    <input
                        type="password"
                        id="password"
                        name="password"
                        maxlength="255"
                        autocomplete="new-password"
                        @required(! isset($userToEdit))
                    >
                    <button type="button" class="toggle-password" aria-label="Tampilkan password">
                        <!-- Ikon Mata Terbuka -->
                        <svg class="icon-eye" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                        </svg>
                        <!-- Ikon Mata Tertutup -->
                        <svg class="icon-eye-off" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                        </svg>
                    </button>
                </div>
                @error('password')
                    <p role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="field">
                <label for="role">Role</label>
                <select id="role" name="role" required>
                    <option value="" disabled @selected(old('role', $roleAkun ?? '') === '')>Pilih Role</option>
                    <option value="admin" @selected(old('role', $roleAkun ?? '') === 'admin')>Admin</option>
                    <option value="user" @selected(old('role', $roleAkun ?? '') === 'user')>Karyawan</option>
                </select>
                @error('role')
                    <p role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-card__actions">
                <button type="submit">{{ isset($userToEdit) ? 'Simpan Perubahan' : 'Buat Akun' }}</button>
                @if (isset($userToEdit))
                    <a href="{{ route('admin.buatakun') }}">Batal</a>
                @endif
            </div>
        </form>
    </section>
    <section class="form-card">
        <h2>Daftar Akun</h2>

        <div class="user-table-wrap">
            <table class="user-table" aria-label="Daftar akun pengguna">
                <thead>
                    <tr>
                        <th>Username</th>
                        <th>Role</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($users as $user)
                        <tr>
                            <td data-label="Username">{{ $user->username }}</td>
                            <td data-label="Role">{{ $user->role?->nama_role ?? 'Tidak ada role' }}</td>
                            <td data-label="Aksi">
                                <div class="user-table__actions">
                                    <a href="{{ route('admin.buatakun.edit', $user->id) }}">Edit</a>
                                    <form class="form-hapus-akun" action="{{ route('admin.buatakun.destroy', $user->id) }}" method="post">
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
        @endif

        // Toggle show/hide password
        document.querySelectorAll('.toggle-password').forEach(button => {
            button.addEventListener('click', function () {
                const input = this.parentElement.querySelector('input');
                const type = input.getAttribute('type') === 'password' ? 'text' : 'password';
                input.setAttribute('type', type);
                this.classList.toggle('active');
            });
        });

        const formAkunSedangDikonfirmasi = new WeakSet();
        const formAkunSudahDikonfirmasi = new WeakSet();

        document.querySelectorAll('.form-hapus-akun').forEach((form) => {
            form.addEventListener('submit', async (event) => {
                if (formAkunSudahDikonfirmasi.has(form)) {
                    formAkunSudahDikonfirmasi.delete(form);
                    return;
                }

                event.preventDefault();

                if (formAkunSedangDikonfirmasi.has(form)) {
                    return;
                }

                formAkunSedangDikonfirmasi.add(form);
                const hasilKonfirmasi = await Swal.fire({
                    title: 'Hapus akun?',
                    text: 'Apakah Anda yakin ingin menghapus akun ini?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#b42318',
                    cancelButtonColor: '#6b7280',
                    confirmButtonText: 'Ya, hapus',
                    cancelButtonText: 'Batal',
                });
                formAkunSedangDikonfirmasi.delete(form);

                if (hasilKonfirmasi.isConfirmed) {
                    formAkunSudahDikonfirmasi.add(form);
                    form.requestSubmit();
                }
            });
        });
    </script>
@endsection