<?= $this->extend('layouts/app') ?>

<?= $this->section('content') ?>
<div class="page-head mb-4">
    <div>
        <div class="eyebrow">Validasi</div>
        <h1 class="mb-1">Scan Tiket</h1>
        <p class="text-muted-strong mb-0">Pindai QR Code atau masukkan token tiket secara manual.</p>
    </div>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-soft btn-sm" id="soundToggle" aria-pressed="true">
            <i class="bi bi-volume-up me-1"></i><span>Suara aktif</span>
        </button>
        <a href="<?= base_url('officer/history') ?>" class="btn btn-soft btn-sm"><i class="bi bi-clock-history me-1"></i>Riwayat check-in</a>
    </div>
</div>

<div class="scan-flash" id="scanFlash" role="status" aria-live="assertive" hidden>
    <div class="scan-flash-inner">
        <div class="scan-flash-icon"><i class="bi" id="flashIcon"></i></div>
        <div class="scan-flash-title" id="flashTitle"></div>
        <div class="scan-flash-name" id="flashName"></div>
    </div>
</div>

<?php if ($events === []): ?>
    <div class="alert alert-warning">
        <i class="bi bi-exclamation-triangle me-1"></i>
        Anda belum ditugaskan pada acara mana pun. Hubungi organizer untuk penugasan.
    </div>
<?php endif; ?>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-camera me-1"></i> Pemindai Kamera</div>
            <div class="card-body">
                <label class="form-label" for="event_id">Acara</label>
                <select class="form-select mb-3" id="event_id">
                    <option value="">Semua acara yang ditugaskan</option>
                    <?php foreach ($events as $event): ?>
                        <option value="<?= $event['id'] ?>"><?= esc($event['event_name']) ?> &middot; <?= tanggal_id($event['event_date'], false) ?></option>
                    <?php endforeach; ?>
                </select>

                <div class="scanner-frame mb-3" id="scannerFrame">
                    <div id="qr-reader" style="width:100%"></div>
                </div>

                <div class="d-flex gap-2">
                    <button class="btn btn-primary flex-grow-1" id="startScan"><i class="bi bi-camera-video me-1"></i>Mulai kamera</button>
                    <button class="btn btn-soft" id="stopScan" disabled><i class="bi bi-stop-circle"></i></button>
                </div>
                <div class="form-text mt-2">Jika kamera tidak tersedia, gunakan input token manual di samping.</div>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-keyboard me-1"></i> Input Manual</div>
            <div class="card-body">
                <form id="manualForm" autocomplete="off">
                    <label class="form-label" for="tokenInput">Token tiket</label>
                    <div class="input-group mb-2">
                        <input type="text" class="form-control mono" id="tokenInput" placeholder="Tempel token QR tiket" required>
                        <button class="btn btn-primary">Validasi</button>
                    </div>
                    <div class="form-text">Token QR bersifat rahasia dan hanya berlaku untuk satu tiket.</div>
                </form>
            </div>
        </div>

        <div class="validation-result" id="resultBox">
            <div class="d-flex gap-3 align-items-start">
                <div class="stat-icon" id="resultIcon"><i class="bi bi-check2-circle"></i></div>
                <div class="flex-grow-1">
                    <div class="fw-bold" id="resultTitle">-</div>
                    <div class="small text-muted-strong mb-2" id="resultMessage">-</div>
                    <div id="resultDetail"></div>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/vendor/html5-qrcode.min.js') ?>"></script>
<script>
(function () {
    const csrfName = '<?= csrf_token() ?>';
    let csrfHash = '<?= csrf_hash() ?>';
    let scanner = null;
    let lastScan = '';
    let lastScanAt = 0;

    const resultBox = document.getElementById('resultBox');
    const resultTitle = document.getElementById('resultTitle');
    const resultMessage = document.getElementById('resultMessage');
    const resultDetail = document.getElementById('resultDetail');
    const resultIcon = document.getElementById('resultIcon');
    const tokenInput = document.getElementById('tokenInput');
    const eventSelect = document.getElementById('event_id');
    const flash = document.getElementById('scanFlash');
    const flashIcon = document.getElementById('flashIcon');
    const flashTitle = document.getElementById('flashTitle');
    const flashName = document.getElementById('flashName');
    const soundToggle = document.getElementById('soundToggle');
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const RESUME_DELAY = 2000;

    let busy = false;
    let flashTimer = null;
    let audioCtx = null;
    let soundOn = localStorage.getItem('tiketin_scan_sound') !== 'off';

    function renderSoundToggle() {
        soundToggle.setAttribute('aria-pressed', soundOn ? 'true' : 'false');
        soundToggle.querySelector('i').className = 'bi me-1 ' + (soundOn ? 'bi-volume-up' : 'bi-volume-mute');
        soundToggle.querySelector('span').textContent = soundOn ? 'Suara aktif' : 'Suara mati';
    }

    soundToggle.addEventListener('click', function () {
        soundOn = !soundOn;
        localStorage.setItem('tiketin_scan_sound', soundOn ? 'on' : 'off');
        renderSoundToggle();
        unlockAudio();
    });

    renderSoundToggle();

    // Browser hanya mengizinkan audio setelah ada interaksi pengguna.
    function unlockAudio() {
        const Ctx = window.AudioContext || window.webkitAudioContext;

        if (!Ctx) return;
        if (!audioCtx) audioCtx = new Ctx();
        if (audioCtx.state === 'suspended') audioCtx.resume();
    }

    function tone(freq, start, duration, type, volume) {
        const osc = audioCtx.createOscillator();
        const gain = audioCtx.createGain();
        const t = audioCtx.currentTime + start;

        osc.type = type;
        osc.frequency.setValueAtTime(freq, t);
        gain.gain.setValueAtTime(0.0001, t);
        gain.gain.exponentialRampToValueAtTime(volume, t + 0.015);
        gain.gain.exponentialRampToValueAtTime(0.0001, t + duration);
        osc.connect(gain).connect(audioCtx.destination);
        osc.start(t);
        osc.stop(t + duration + 0.02);
    }

    function feedback(kind) {
        if (soundOn && audioCtx) {
            if (kind === 'success') {
                tone(880, 0, 0.12, 'sine', 0.25);
                tone(1320, 0.11, 0.18, 'sine', 0.25);
            } else if (kind === 'warning') {
                tone(560, 0, 0.14, 'triangle', 0.3);
                tone(560, 0.2, 0.14, 'triangle', 0.3);
            } else {
                tone(190, 0, 0.38, 'sawtooth', 0.18);
            }
        }

        if (navigator.vibrate) {
            navigator.vibrate(kind === 'success' ? 70 : (kind === 'warning' ? [90, 60, 90] : [220, 80, 220]));
        }
    }

    function showFlash(kind, title, name) {
        const icons = { success: 'bi-check-lg', warning: 'bi-exclamation-lg', error: 'bi-x-lg' };

        flash.className = 'scan-flash is-' + kind;
        flashIcon.className = 'bi ' + icons[kind];
        flashTitle.textContent = title;
        flashName.textContent = name || '';
        flash.hidden = false;

        // Paksa reflow supaya animasi diputar ulang pada scan berikutnya.
        void flash.offsetWidth;
        flash.classList.add('is-visible');

        window.clearTimeout(flashTimer);
        flashTimer = window.setTimeout(hideFlash, kind === 'success' ? 1200 : 1700);
    }

    function hideFlash() {
        flash.classList.remove('is-visible');
        window.setTimeout(function () {
            if (!flash.classList.contains('is-visible')) flash.hidden = true;
        }, reduceMotion.matches ? 0 : 320);
    }

    flash.addEventListener('click', hideFlash);

    async function validateToken(token) {
        if (!token) return;

        const body = new FormData();
        body.append(csrfName, csrfHash);
        body.append('token', token);
        body.append('event_id', eventSelect ? eventSelect.value : '');

        resultBox.className = 'validation-result show';
        resultTitle.textContent = 'Memeriksa tiket...';
        resultMessage.textContent = token.substring(0, 10) + '...';
        resultDetail.innerHTML = '';
        resultIcon.innerHTML = '<i class="bi bi-hourglass-split"></i>';

        try {
            const response = await fetch('<?= base_url('officer/validate') ?>', {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: body
            });
            const data = await response.json();
            if (data.csrf) csrfHash = data.csrf;

            const success = data.status === 'success';
            const warning = ['used', 'unpaid', 'forbidden', 'wrong_event'].includes(data.status);
            const titles = {
                success: 'Tiket valid, check-in berhasil',
                used: 'Tiket sudah dipakai',
                unpaid: 'Pembayaran belum lunas',
                cancelled: 'Tiket dibatalkan',
                wrong_event: 'Tiket untuk acara lain',
                forbidden: 'Di luar penugasan Anda',
                invalid: 'Tiket tidak dikenali'
            };

            const kind = success ? 'success' : (warning ? 'warning' : 'error');

            resultBox.className = 'validation-result show is-' + kind;
            resultTitle.textContent = titles[data.status] || 'Tiket ditolak';
            feedback(kind);
            showFlash(kind, titles[data.status] || 'Tiket ditolak', data.ticket ? data.ticket.attendee_name : '');
            resultMessage.textContent = data.message;
            resultIcon.innerHTML = '<i class="bi bi-' + (success ? 'check2-circle' : (warning ? 'exclamation-triangle' : 'x-octagon')) + '"></i>';

            if (data.ticket) {
                const t = data.ticket;
                resultDetail.innerHTML =
                    '<div class="border rounded-3 p-2 small">' +
                    '<div class="d-flex justify-content-between gap-3 py-1"><span class="text-muted-strong flex-shrink-0">Peserta</span><span class="fw-semibold">' + escapeHtml(t.attendee_name) + '</span></div>' +
                    '<div class="d-flex justify-content-between gap-3 py-1"><span class="text-muted-strong flex-shrink-0">Acara</span><span class="fw-semibold text-end">' + escapeHtml(t.event_name) + '</span></div>' +
                    '<div class="d-flex justify-content-between gap-3 py-1"><span class="text-muted-strong flex-shrink-0">Kategori</span><span>' + escapeHtml(t.ticket_name) + '</span></div>' +
                    '<div class="d-flex justify-content-between gap-3 py-1"><span class="text-muted-strong flex-shrink-0">Jadwal</span><span class="text-end">' + escapeHtml(t.event_date) + '</span></div>' +
                    '<div class="d-flex justify-content-between gap-3 py-1"><span class="text-muted-strong flex-shrink-0">Kode tiket</span><span class="mono">' + escapeHtml(t.ticket_code) + '</span></div>' +
                    '</div>';
            } else {
                resultDetail.innerHTML = '';
            }
        } catch (error) {
            resultBox.className = 'validation-result show is-error';
            resultTitle.textContent = 'Gagal memvalidasi';
            resultMessage.textContent = 'Periksa koneksi lalu coba lagi.';
            resultIcon.innerHTML = '<i class="bi bi-wifi-off"></i>';
            feedback('error');
            showFlash('error', 'Gagal memvalidasi', 'Periksa koneksi');
        }
    }

    function escapeHtml(value) {
        return String(value === null || value === undefined ? '' : value)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }

    // Input manual: di layar kecil kartu hasil bisa ada di bawah layar, jadi digulir ke sana.
    // Mode kamera tidak digulir supaya kamera tetap terlihat untuk tiket berikutnya.
    function revealResult() {
        const rect = resultBox.getBoundingClientRect();
        if (rect.top >= 0 && rect.bottom <= window.innerHeight) return;
        const smooth = !window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        resultBox.scrollIntoView({ behavior: smooth ? 'smooth' : 'auto', block: 'nearest' });
    }

    document.getElementById('manualForm').addEventListener('submit', function (event) {
        event.preventDefault();
        unlockAudio();
        validateToken(tokenInput.value.trim()).then(revealResult);
        tokenInput.value = '';
    });

    document.getElementById('startScan').addEventListener('click', async function () {
        if (scanner) return;

        unlockAudio();
        scanner = new Html5Qrcode('qr-reader');

        try {
            await scanner.start(
                { facingMode: 'environment' },
                { fps: 10, qrbox: { width: 230, height: 230 } },
                async function (decodedText) {
                    const now = Date.now();

                    if (busy || (decodedText === lastScan && now - lastScanAt < 4000)) return;

                    busy = true;
                    lastScan = decodedText;
                    lastScanAt = now;

                    try { scanner.pause(true); } catch (e) { /* kamera sudah berhenti */ }
                    document.getElementById('scannerFrame').classList.add('is-paused');

                    await validateToken(decodedText);

                    window.setTimeout(function () {
                        busy = false;
                        document.getElementById('scannerFrame').classList.remove('is-paused');
                        try { if (scanner) scanner.resume(); } catch (e) { /* kamera sudah berhenti */ }
                    }, RESUME_DELAY);
                }
            );

            document.getElementById('scannerFrame').classList.add('is-active');
            document.getElementById('startScan').disabled = true;
            document.getElementById('stopScan').disabled = false;
        } catch (error) {
            document.getElementById('scannerFrame').classList.remove('is-active');
            resultBox.className = 'validation-result show is-error';
            resultTitle.textContent = 'Kamera tidak dapat dimulai';
            resultMessage.textContent = 'Pastikan izin kamera diberikan dan halaman diakses lewat HTTPS atau localhost.';
            resultIcon.innerHTML = '<i class="bi bi-camera-video-off"></i>';
            scanner = null;
        }
    });

    document.getElementById('stopScan').addEventListener('click', async function () {
        if (!scanner) return;

        await scanner.stop();
        await scanner.clear();
        scanner = null;
        document.getElementById('scannerFrame').classList.remove('is-active');
        document.getElementById('startScan').disabled = false;
        this.disabled = true;
    });
})();
</script>
<?= $this->endSection() ?>
