<!doctype html>
<html lang="id">
<head><meta charset="utf-8"><title>E-Ticket TIKETIN</title></head>
<body style="margin:0;background:#F1F5F9;font-family:Arial,Helvetica,sans-serif;color:#12233b;">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#F1F5F9;padding:24px 0;">
    <tr><td align="center">
        <table width="560" cellpadding="0" cellspacing="0" style="background:#ffffff;border-radius:12px;overflow:hidden;">
            <tr><td style="background:#123B72;color:#ffffff;padding:20px 28px;font-size:20px;font-weight:bold;letter-spacing:2px;">TIKETIN</td></tr>
            <tr><td style="padding:28px;">
                <p style="margin:0 0 12px;">Halo <?= esc($booking['name']) ?>,</p>
                <p style="margin:0 0 16px;line-height:1.5;">Pembayaran booking <strong><?= esc($booking['booking_code']) ?></strong> sudah terverifikasi.
                    E-ticket untuk acara berikut terlampir dalam email ini.</p>
                <table width="100%" cellpadding="0" cellspacing="0" style="background:#F1F5F9;border-radius:8px;margin-bottom:16px;">
                    <tr><td style="padding:14px 16px;line-height:1.6;font-size:14px;">
                        <strong><?= esc($booking['event_name']) ?></strong><br>
                        <?= tanggal_id($booking['event_date']) ?>, <?= waktu_id($booking['start_time']) ?> WIB<br>
                        <?= esc($booking['venue']) ?>
                    </td></tr>
                </table>
                <p style="margin:0 0 8px;font-size:14px;">Tiket terlampir (<?= count($tickets) ?>):</p>
                <ul style="margin:0 0 16px;padding-left:20px;font-size:14px;line-height:1.6;">
                    <?php foreach ($tickets as $ticket): ?>
                        <li><?= esc($ticket['ticket_name']) ?> &middot; <?= esc($ticket['attendee_name']) ?> &middot; <?= esc($ticket['ticket_code']) ?></li>
                    <?php endforeach; ?>
                </ul>
                <p style="margin:0 0 20px;font-size:14px;line-height:1.5;">Tunjukkan QR Code pada e-ticket ke petugas di pintu masuk. Satu QR hanya berlaku untuk satu kali check-in.</p>
                <a href="<?= base_url('customer/tickets') ?>" style="display:inline-block;background:#F59E0B;color:#12233b;text-decoration:none;font-weight:bold;padding:10px 18px;border-radius:8px;">Lihat tiket saya</a>
            </td></tr>
            <tr><td style="padding:16px 28px;color:#4d6382;font-size:12px;border-top:1px solid #e2e8f0;">
                Butuh bantuan? Hubungi <?= esc(tiketin_config()->supportEmail) ?>
            </td></tr>
        </table>
    </td></tr>
</table>
</body>
</html>
