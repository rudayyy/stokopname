@extends('admin.main')

@section('title', 'Scan Barang Keluar')

@section('styles')
    <link rel="stylesheet" href="{{ asset('scan-barang.css') }}">
    <style>
        /* === Panel Kontrol Kamera === */
        .camera-control-panel {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 20px;
            padding: 12px 16px;
            background: #f7f9fc;
            border: 1px solid #e3e8f0;
            border-radius: 10px;
        }

        /* === Indikator Status Kamera === */
        .camera-status {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 0.875rem;
            font-weight: 700;
            color: #17663a;
            transition: color 0.3s ease;
        }

        .status-dot {
            width: 10px;
            height: 10px;
            background-color: #22c55e;
            border-radius: 50%;
            box-shadow: 0 0 0 0 rgba(34, 197, 94, 0.7);
            animation: pulse-green 1.5s infinite;
        }

        @keyframes pulse-green {
            0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(34, 197, 94, 0.7); }
            70% { transform: scale(1); box-shadow: 0 0 0 8px rgba(34, 197, 94, 0); }
            100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(34, 197, 94, 0); }
        }

        .camera-status.inactive { color: #a12622; }
        .status-dot.inactive {
            background-color: #ef4444;
            box-shadow: none;
            animation: none;
        }

        .toggle-camera-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 14px;
            border: 1px solid #d7deea;
            background: #fff;
            color: #34425c;
            border-radius: 8px;
            font-size: 0.875rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .toggle-camera-btn:hover { background: #f7f9fc; border-color: #aab9d4; }
        .toggle-camera-btn.danger { border-color: #f2c8c8; color: #b42318; }
        .toggle-camera-btn.danger:hover { background: #fff5f5; border-color: #e7a4a4; }

        /* Tambahan: Kelas untuk menyembunyikan preview saat kamera mati */
        .scanner-frame.camera-off {
            background-color: #1a1a1a; /* Latar hitam */
            min-height: 250px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #6c757d;
            font-weight: 500;
        }
        .scanner-frame.camera-off #barang-keluar-reader {
            display: none; /* Sembunyikan elemen video asli */
        }
    </style>
@endsection

@section('content')
    <section
        class="scanner-card"
        id="barang-keluar-scanner"
        data-withdrawal-url="{{ route('barang.keluar.store') }}"
        data-csrf-token="{{ csrf_token() }}"
        aria-labelledby="scanner-title"
    >
        <header class="scanner-card__header">
            <span class="scanner-card__eyebrow">Barang Keluar</span>
            <h2 id="scanner-title">Scan Barang</h2>
            <p>Scan QR Code barang, lalu masukkan jumlah yang akan diambil.</p>
        </header>

        <!-- === PANEL KONTROL KAMERA === -->
        <div class="camera-control-panel">
            <div class="camera-status" id="cameraStatus">
                <span class="status-dot" id="statusDot"></span>
                <span id="statusText">Kamera Aktif</span>
            </div>
            
            <button type="button" class="toggle-camera-btn" id="toggleCameraBtn" onclick="toggleCamera()">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path>
                    <circle cx="12" cy="13" r="4"></circle>
                </svg>
                <span id="btnText">Nonaktifkan Kamera</span>
            </button>
        </div>

        <div class="scanner-frame" id="scannerFrame">
            <div id="barang-keluar-reader" aria-label="Kamera scanner QR"></div>
            <div id="camera-off-message" hidden>
                <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-bottom: 8px;"><path d="M16 16v1a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2h2m5.66 0H14a2 2 0 0 1 2 2v3.34l1 1L23 7v10"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>
                <br>Kamera Nonaktif
            </div>
        </div>

        <p id="barang-keluar-status" class="scanner-status" role="status" aria-live="polite">
            Menyiapkan kamera...
        </p>

        <button id="barang-keluar-retry" class="scanner-button" type="button" hidden>
            Coba Aktifkan Kamera Kembali
        </button>

        <div class="scanner-upload">
            <label for="barang-keluar-file">Atau pilih gambar QR dari perangkat</label>
            <input type="file" id="barang-keluar-file" accept="image/*" capture="environment" aria-label="Unggah gambar QR Code">
            <button id="barang-keluar-file-scan" class="scanner-button scanner-button--secondary" type="button">
                Scan dari Gambar
            </button>
        </div>

        <p id="barang-keluar-result" class="scanner-result" aria-live="polite" hidden></p>
    </section>
@endsection

@section('scripts')
    @vite('resources/js/app.js')
    <script>
        // Status awal kamera
        let isCameraActive = true; 

        function toggleCamera() {
            const statusDot = document.getElementById('statusDot');
            const statusText = document.getElementById('statusText');
            const btnText = document.getElementById('btnText');
            const toggleBtn = document.getElementById('toggleCameraBtn');
            const cameraStatus = document.getElementById('cameraStatus');
            const scannerFrame = document.getElementById('scannerFrame');
            const cameraOffMessage = document.getElementById('camera-off-message');
            const statusMessage = document.getElementById('barang-keluar-status');

            // Balik status
            isCameraActive = !isCameraActive;

            if (isCameraActive) {
                // --- LOGIKA MENYALAKAN KAMERA ---
                statusDot.classList.remove('inactive');
                statusText.textContent = 'Kamera Aktif';
                cameraStatus.classList.remove('inactive');
                btnText.textContent = 'Nonaktifkan Kamera';
                toggleBtn.classList.remove('danger');
                
                // Tampilkan kembali frame kamera, sembunyikan pesan mati
                scannerFrame.classList.remove('camera-off');
                cameraOffMessage.hidden = true;
                statusMessage.textContent = 'Menyalakan kamera...';

                // Panggil fungsi start dari library (Contoh menggunakan html5-qrcode)
                if (window.html5QrCode) {
                    window.html5QrCode.start(
                        { facingMode: "environment" }, 
                        { fps: 10, qrbox: { width: 250, height: 250 } },
                        (decodedText) => {
                            console.log("QR Terdeteksi:", decodedText);
                            // Panggil fungsi handle scan sukses kamu di sini
                        },
                        (errorMessage) => {
                            // console.log(errorMessage); // Abaikan error frame biasa
                        }
                    ).then(() => {
                        statusMessage.textContent = 'Kamera siap. Arahkan ke QR Code.';
                    }).catch((err) => {
                        console.error("Gagal menyalakan kamera:", err);
                        statusMessage.textContent = 'Gagal mengaktifkan kamera. Periksa izin browser.';
                    });
                } else {
                    console.warn("Variabel window.html5QrCode tidak ditemukan. Pastikan app.js sudah menginisialisasinya.");
                }

            } else {
                // --- LOGIKA MEMATIKAN KAMERA ---
                statusDot.classList.add('inactive');
                statusText.textContent = 'Kamera Nonaktif';
                cameraStatus.classList.add('inactive');
                btnText.textContent = 'Aktifkan Kamera';
                toggleBtn.classList.add('danger');
                statusMessage.textContent = 'Kamera telah dimatikan untuk menghemat baterai.';

                // Panggil fungsi stop dari library
                if (window.html5QrCode) {
                    window.html5QrCode.stop().then(() => {
                        console.log("Kamera berhasil dimatikan.");
                        // Buat layar menjadi hitam/mati secara visual
                        scannerFrame.classList.add('camera-off');
                        cameraOffMessage.hidden = false;
                    }).catch((err) => {
                        console.error("Gagal mematikan kamera:", err);
                    });
                } else {
                    // Fallback jika kamu menggunakan native WebRTC (getUserMedia) secara manual
                    if (window.currentCameraStream) {
                        window.currentCameraStream.getTracks().forEach(track => track.stop());
                        window.currentCameraStream = null;
                        scannerFrame.classList.add('camera-off');
                        cameraOffMessage.hidden = false;
                    }
                }
            }
        }

        // Opsional: Matikan kamera otomatis saat halaman ditinggalkan (untuk menghemat resource)
        window.addEventListener('beforeunload', () => {
            if (isCameraActive && window.html5QrCode) {
                window.html5QrCode.stop().catch(() => {});
            }
        });
    </script>
@endsection