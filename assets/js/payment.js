'use strict';

/**
 * CONVERA 2026 — Countdown Timer & Payment Simulation Interaction (Vanilla JS)
 */
(function () {
    const countdownEl = document.getElementById('paymentCountdown');
    if (countdownEl) {
        const expiresTimestamp = Number(countdownEl.dataset.expiresTs || 0) * 1000;

        function updateTimer() {
            const diff = expiresTimestamp - Date.now();
            if (diff <= 0) {
                countdownEl.textContent = '00:00:00 (Kedaluwarsa)';
                countdownEl.classList.remove('text-warning');
                countdownEl.classList.add('text-danger');
                return false;
            }
            const totalSec = Math.floor(diff / 1000);
            const hrs = Math.floor(totalSec / 3600);
            const mins = Math.floor((totalSec % 3600) / 60);
            const secs = totalSec % 60;
            countdownEl.textContent =
                String(hrs).padStart(2, '0') + ':' +
                String(mins).padStart(2, '0') + ':' +
                String(secs).padStart(2, '0');
            return true;
        }

        if (updateTimer()) {
            const timerId = setInterval(function () {
                if (!updateTimer()) {
                    clearInterval(timerId);
                }
            }, 1000);
        }
    }

    const proofInput = document.getElementById('proofFileInput');
    if (proofInput) {
        proofInput.addEventListener('change', function () {
            const file = proofInput.files && proofInput.files[0];
            if (!file) {
                return;
            }
            const maxBytes = 2 * 1024 * 1024;
            const allowedTypes = ['image/jpeg', 'image/png', 'application/pdf'];
            if (file.size > maxBytes) {
                proofInput.value = '';
                showSweetToast('error', 'Ukuran file bukti maksimal 2 MB.');
                return;
            }
            if (!allowedTypes.includes(file.type)) {
                proofInput.value = '';
                showSweetToast('error', 'Format bukti hanya mendukung JPG, PNG, atau PDF.');
            }
        });
    }

    const modeButtons = document.querySelectorAll('.js-sim-submit');
    const simModeField = document.getElementById('simulationModeField');
    const simForm = document.getElementById('paymentSimulationForm');

    if (modeButtons.length > 0 && simModeField && simForm) {
        modeButtons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                const mode = btn.dataset.mode || 'verify';
                simModeField.value = mode;

                const senderInput = document.getElementById('senderNameInput');
                if (senderInput && senderInput.value.trim().length < 2) {
                    senderInput.classList.add('is-invalid');
                    showSweetToast('warning', 'Masukkan nama pengirim simulasi terlebih dahulu.');
                    return;
                }

                const title = mode === 'instant'
                    ? 'Simulasi Bayar Lunas Instan?'
                    : 'Kirim Konfirmasi ke Antrean Admin?';
                const text = mode === 'instant'
                    ? 'Mode simulasi instan akan langsung menandai pembayaran lunas dan menerbitkan E-Ticket QR.'
                    : 'Status pesanan akan masuk ke Admin Dashboard untuk disetujui atau ditolak oleh Administrator.';

                Swal.fire({
                    icon: 'question',
                    title: title,
                    text: text,
                    showCancelButton: true,
                    confirmButtonText: mode === 'instant' ? 'Ya, Simulasikan Lunas' : 'Ya, Ajukan Verifikasi',
                    cancelButtonText: 'Periksa Lagi',
                    confirmButtonColor: '#3F359A'
                }).then(function (result) {
                    if (result.isConfirmed) {
                        simForm.submit();
                    }
                });
            });
        });
    }
})();
