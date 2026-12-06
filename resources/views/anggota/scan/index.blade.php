@extends('layouts.app')

@section('title', 'Presensi QR Code')
@section('page-title', 'Presensi QR Code')
@section('page-subtitle', 'Pindai QR Code kegiatan lewat kamera HP atau masukkan kode presensi manual')

@section('content')
<div class="row g-4">
    <!-- Kamera QR Scanner -->
    <div class="col-lg-6">
        <div class="pk-card h-100">
            <div class="pk-card-header">
                <div>
                    <h2 class="h6 mb-0"><i class="bi bi-camera-video-fill me-2 text-success"></i>Pindai QR Code Kamera</h2>
                    <div class="small text-secondary">Arahkan kamera ke layar QR Code Pengurus</div>
                </div>
            </div>
            <div class="pk-card-body">
                @error('qr_token')
                    <div class="alert alert-danger small py-2 px-3 rounded-3">{{ $message }}</div>
                @enderror

                <div id="pkQrReader" class="rounded-3 overflow-hidden border bg-dark mb-3" style="min-height:260px;"></div>

                <div class="d-flex gap-2 mb-3">
                    <button type="button" id="btnStartCamera" class="btn btn-emerald flex-fill">
                        <i class="bi bi-camera-fill"></i> Aktifkan Kamera
                    </button>
                    <button type="button" id="btnStopCamera" class="btn btn-outline-secondary d-none">
                        <i class="bi bi-stop-fill"></i> Matikan
                    </button>
                </div>

                <div id="qrCameraStatus" class="small text-secondary text-center">
                    Klik <strong>Aktifkan Kamera</strong> dan izinkan akses kamera pada browser HP Anda.
                </div>

                <form id="qrTokenForm" method="POST" action="{{ route('anggota.scan.qr') }}" class="d-none">
                    @csrf
                    <input type="hidden" name="qr_token" id="qrTokenInput">
                </form>
            </div>
        </div>
    </div>

    <!-- Alternatif Kode Manual -->
    <div class="col-lg-6">
        <div class="pk-card h-100">
            <div class="pk-card-header">
                <div>
                    <h2 class="h6 mb-0"><i class="bi bi-keyboard-fill me-2 text-success"></i>Kode Presensi Manual</h2>
                    <div class="small text-secondary">Gunakan jika kamera HP tidak dapat membaca QR Code</div>
                </div>
            </div>
            <div class="pk-card-body">
                <form method="POST" action="{{ route('anggota.scan.manual') }}">
                    @csrf
                    <div class="mb-3">
                        <label for="manual_code" class="form-label">Masukkan Kode Presensi</label>
                        <input
                            type="text"
                            id="manual_code"
                            name="manual_code"
                            value="{{ old('manual_code') }}"
                            class="form-control form-control-lg font-monospace text-uppercase @error('manual_code') is-invalid @enderror"
                            placeholder="Contoh: PK-XXXX-XXXX"
                            required
                        >
                        @error('manual_code') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <button type="submit" class="btn btn-emerald w-100 py-2">
                        <i class="bi bi-send-check-fill"></i> Kirim Presensi Manual
                    </button>
                </form>

                <div class="mt-4 p-3 rounded-3 border bg-light small text-secondary">
                    <div class="fw-semibold text-dark mb-1"><i class="bi bi-info-circle-fill text-success me-1"></i>Catatan Penting Presensi</div>
                    <ul class="mb-0 ps-3 d-grid gap-1">
                        <li>Presensi yang dikirim akan berstatus <strong>Menunggu Verifikasi</strong>.</li>
                        <li>Poin baru masuk ke akun Anda setelah Pengurus atau Admin Utama menyetujui kehadiran Anda.</li>
                        <li>Satu kader hanya dapat melakukan presensi satu kali per sesi kegiatan.</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const startBtn = document.getElementById('btnStartCamera');
    const stopBtn = document.getElementById('btnStopCamera');
    const statusEl = document.getElementById('qrCameraStatus');
    const tokenForm = document.getElementById('qrTokenForm');
    const tokenInput = document.getElementById('qrTokenInput');

    let scanner = null;
    let submitted = false;

    const stopScanner = async () => {
        if (!scanner) return;
        try {
            await scanner.stop();
            await scanner.clear();
        } catch (e) {}
        scanner = null;
        startBtn.classList.remove('d-none');
        stopBtn.classList.add('d-none');
    };

    startBtn?.addEventListener('click', async () => {
        if (typeof window.Html5Qrcode === 'undefined') {
            statusEl.textContent = 'Pustaka scanner QR belum siap. Silakan gunakan kode presensi manual.';
            return;
        }
        statusEl.textContent = 'Membuka kamera...';
        try {
            scanner = new window.Html5Qrcode('pkQrReader');
            await scanner.start(
                { facingMode: 'environment' },
                { fps: 10, qrbox: { width: 220, height: 220 } },
                async (decodedText) => {
                    if (submitted) return;
                    submitted = true;
                    statusEl.textContent = 'QR Code terbaca! Mengirim presensi...';
                    await stopScanner();
                    tokenInput.value = decodedText;
                    tokenForm.submit();
                }
            );
            startBtn.classList.add('d-none');
            stopBtn.classList.remove('d-none');
            statusEl.textContent = 'Kamera aktif. Arahkan ke QR Code kegiatan.';
        } catch (err) {
            statusEl.textContent = 'Kamera tidak dapat diakses (pastikan izin kamera aktif & HTTPS). Anda tetap dapat memakai Kode Presensi Manual.';
            await stopScanner();
        }
    });

    stopBtn?.addEventListener('click', async () => {
        await stopScanner();
        statusEl.textContent = 'Kamera dimatikan.';
    });
});
</script>
@endpush
