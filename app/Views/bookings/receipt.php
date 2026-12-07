<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Bukti Transaksi <?= esc($booking['booking_code']) ?></title>
<style>
    @page { margin: 30px 36px; }
    * { box-sizing: border-box; }
    body { font-family: 'DejaVu Sans', sans-serif; color: #12233b; font-size: 10.5px; margin: 0; }
    table { width: 100%; border-collapse: collapse; }
    td, th { vertical-align: top; }
    .brand { color: #123B72; font-weight: bold; font-size: 20px; letter-spacing: 2px; }
    .muted { color: #4d6382; }
    .title { font-size: 15px; font-weight: bold; margin: 0 0 2px; }
    .stamp { display: inline-block; padding: 5px 14px; border-radius: 12px; font-weight: bold; font-size: 11px; letter-spacing: 1px; }
    .stamp-paid { background: #d7f5e8; color: #0c6b4d; }
    .stamp-refunded { background: #fdf0d5; color: #8a5a00; }
    .rule { border-top: 2px solid #123B72; margin: 14px 0 12px; }
    .label { color: #4d6382; font-size: 8.5px; text-transform: uppercase; letter-spacing: 1px; }
    .value { font-size: 11px; font-weight: bold; }
    .mono { font-family: 'DejaVu Sans Mono', monospace; font-size: 10px; }
    .section { font-size: 11px; font-weight: bold; color: #123B72; margin: 16px 0 6px; }
    .grid th { background: #123B72; color: #ffffff; font-size: 9px; text-align: left; padding: 6px 8px; }
    .grid td { padding: 6px 8px; border-bottom: 1px solid #e3eaf3; }
    .grid tr:nth-child(even) td { background: #f6f9fc; }
    .right, .grid th.right { text-align: right; }
    .center, .grid th.center { text-align: center; }
    .totals td { padding: 3px 8px; }
    .totals .grand td { border-top: 1px solid #123B72; font-size: 12px; font-weight: bold; color: #123B72; padding-top: 6px; }
    .footer { margin-top: 22px; color: #4d6382; font-size: 8.5px; text-align: center; border-top: 1px dashed #c8d6e8; padding-top: 8px; }
</style>
</head>
<body>
    <table>
        <tr>
            <td>
                <div class="brand"><?= esc(strtoupper($config->appName)) ?></div>
                <div class="muted">Sistem Pemesanan Tiket Online &middot; <?= esc($config->supportEmail) ?></div>
            </td>
            <td class="right">
                <div class="title">BUKTI TRANSAKSI</div>
                <div class="mono"><?= esc($booking['booking_code']) ?></div>
                <div style="margin-top:6px">
                    <?php if ($booking['status'] === 'refunded'): ?>
                        <span class="stamp stamp-refunded">DIKEMBALIKAN</span>
                    <?php else: ?>
                        <span class="stamp stamp-paid">LUNAS</span>
                    <?php endif; ?>
                </div>
            </td>
        </tr>
    </table>

    <div class="rule"></div>

    <table>
        <tr>
            <td width="50%">
                <div class="label">Pemesan</div>
                <div class="value"><?= esc($booking['customer_name'] ?? '-') ?></div>
                <div class="muted"><?= esc($booking['customer_email'] ?? '-') ?></div>
            </td>
            <td width="50%">
                <div class="label">Acara</div>
                <div class="value"><?= esc($booking['event_name']) ?></div>
                <div class="muted">
                    <?= tanggal_id($booking['event_date']) ?> &middot; <?= waktu_id($booking['start_time']) ?> WIB<br>
                    <?= esc($booking['venue']) ?>
                </div>
            </td>
        </tr>
        <tr><td colspan="2" style="height:10px"></td></tr>
        <tr>
            <td>
                <div class="label">Tanggal Pemesanan</div>
                <div><?= tanggal_waktu_id($booking['booking_date']) ?> WIB</div>
            </td>
            <td>
                <div class="label">Tanggal Pembayaran</div>
                <div><?= ! empty($payment['paid_at'] ?? $booking['paid_at']) ? tanggal_waktu_id($payment['paid_at'] ?? $booking['paid_at']) . ' WIB' : '-' ?></div>
            </td>
        </tr>
        <?php if ($payment !== null): ?>
            <tr><td colspan="2" style="height:10px"></td></tr>
            <tr>
                <td>
                    <div class="label">Metode Pembayaran</div>
                    <div><?= esc(payment_method_label($payment['payment_method'])) ?></div>
                </td>
                <td>
                    <div class="label">Referensi Pembayaran</div>
                    <div class="mono"><?= esc($payment['payment_reference']) ?></div>
                </td>
            </tr>
        <?php endif; ?>
    </table>

    <div class="section">Rincian Pembelian</div>
    <table class="grid">
        <thead>
            <tr><th>Kategori Tiket</th><th class="right">Harga</th><th class="center">Jumlah</th><th class="right">Subtotal</th></tr>
        </thead>
        <tbody>
        <?php foreach ($booking['items'] as $item): ?>
            <tr>
                <td><?= esc($item['ticket_name']) ?></td>
                <td class="right"><?= rupiah($item['unit_price']) ?></td>
                <td class="center"><?= (int) $item['quantity'] ?></td>
                <td class="right"><?= rupiah($item['subtotal']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <table class="totals" style="margin-top:6px">
        <tr><td width="65%"></td><td class="muted">Subtotal</td><td class="right"><?= rupiah($booking['subtotal']) ?></td></tr>
        <tr><td></td><td class="muted">Biaya admin</td><td class="right"><?= rupiah($booking['admin_fee']) ?></td></tr>
        <?php if ((float) $booking['discount'] > 0): ?>
            <tr><td></td><td class="muted">Diskon</td><td class="right">- <?= rupiah($booking['discount']) ?></td></tr>
        <?php endif; ?>
        <tr class="grand"><td></td><td>Total Dibayar</td><td class="right"><?= rupiah($booking['total_amount']) ?></td></tr>
    </table>

    <?php if ($tickets !== []): ?>
        <div class="section">E-Ticket Diterbitkan</div>
        <table class="grid">
            <thead>
                <tr><th>Kode Tiket</th><th>Peserta</th><th>Kategori</th><th>Status</th></tr>
            </thead>
            <tbody>
            <?php foreach ($tickets as $ticket): ?>
                <tr>
                    <td class="mono"><?= esc($ticket['ticket_code']) ?></td>
                    <td><?= esc($ticket['attendee_name']) ?><?= ! empty($ticket['attendee_email']) ? '<br><span class="muted">' . esc($ticket['attendee_email']) . '</span>' : '' ?></td>
                    <td><?= esc($ticket['ticket_name']) ?></td>
                    <td><?= esc(status_label($ticket['status'])) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <div class="footer">
        Dokumen ini dibuat otomatis oleh sistem <?= esc($config->appName) ?> pada <?= tanggal_waktu_id(date('Y-m-d H:i:s')) ?> WIB dan sah tanpa tanda tangan.<br>
        E-ticket dapat diunduh dari menu Tiket Saya. Simpan bukti ini sebagai referensi transaksi.
    </div>
</body>
</html>
