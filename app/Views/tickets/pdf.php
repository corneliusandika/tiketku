<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>E-Ticket <?= esc($ticket['ticket_code']) ?></title>
<style>
    @page { margin: 28px 32px; }
    * { box-sizing: border-box; }
    body { font-family: 'DejaVu Sans', sans-serif; color: #12233b; font-size: 11px; margin: 0; }
    .brand { color: #123B72; font-weight: bold; font-size: 18px; letter-spacing: 2px; }
    .sub { color: #4d6382; font-size: 10px; }
    .head { background: #123B72; color: #ffffff; padding: 18px 22px; border-radius: 10px; }
    .head h1 { color: #ffffff; font-size: 19px; margin: 4px 0; }
    .head .meta { color: #dce6f5; font-size: 10px; }
    .badge { display: inline-block; padding: 3px 10px; border-radius: 10px; font-size: 9px; font-weight: bold; }
    .badge-valid { background: #d7f5e8; color: #0c6b4d; }
    .badge-used { background: #e7ecf3; color: #445368; }
    .badge-cancelled { background: #fbe3e1; color: #8c1d16; }
    .body { border: 1px solid #dfe7f1; border-top: 0; border-radius: 0 0 10px 10px; padding: 18px 22px; }
    table { width: 100%; border-collapse: collapse; }
    td { vertical-align: top; padding: 3px 0; }
    .label { color: #4d6382; font-size: 9px; text-transform: uppercase; letter-spacing: 1px; }
    .value { font-size: 12px; font-weight: bold; }
    .mono { font-family: 'DejaVu Sans Mono', monospace; font-size: 10px; }
    .qr { text-align: center; }
    .qr img { width: 190px; height: 190px; }
    .dashed { border-top: 1px dashed #c8d6e8; margin: 14px 0; }
    .note { color: #4d6382; font-size: 9px; }
    .footer { margin-top: 16px; color: #4d6382; font-size: 9px; text-align: center; }
</style>
</head>
<body>
    <div class="head">
        <table>
            <tr>
                <td>
                    <div class="brand">TIKETIN</div>
                    <div class="sub" style="color:#dce6f5">E-Ticket &middot; <?= esc($ticket['ticket_code']) ?></div>
                    <h1><?= esc($ticket['event_name']) ?></h1>
                    <div class="meta">
                        <?= tanggal_id($ticket['event_date']) ?> &middot; <?= waktu_id($ticket['start_time']) ?>-<?= waktu_id($ticket['end_time']) ?> WIB<br>
                        <?= esc($ticket['venue']) ?>
                    </div>
                </td>
                <td style="text-align:right;">
                    <?php $badgeClass = $ticket['status'] === 'valid' ? 'badge-valid' : ($ticket['status'] === 'used' ? 'badge-used' : 'badge-cancelled'); ?>
                    <span class="badge <?= $badgeClass ?>"><?= strtoupper(status_label($ticket['status'])) ?></span>
                </td>
            </tr>
        </table>
    </div>

    <div class="body">
        <table>
            <tr>
                <td width="62%">
                    <table>
                        <tr>
                            <td width="50%"><div class="label">Nama Peserta</div><div class="value"><?= esc($ticket['attendee_name']) ?></div></td>
                            <td><div class="label">Kategori Tiket</div><div class="value"><?= esc($ticket['ticket_name']) ?></div></td>
                        </tr>
                        <tr><td colspan="2" style="height:10px"></td></tr>
                        <tr>
                            <td><div class="label">Kode Booking</div><div class="mono"><?= esc($ticket['booking_code']) ?></div></td>
                            <td><div class="label">Kode Tiket</div><div class="mono"><?= esc($ticket['ticket_code']) ?></div></td>
                        </tr>
                        <tr><td colspan="2" style="height:10px"></td></tr>
                        <tr>
                            <td colspan="2"><div class="label">Email Peserta</div><div class="mono"><?= esc($ticket['attendee_email'] ?? '-') ?></div></td>
                        </tr>
                    </table>
                </td>
                <td class="qr">
                    <img src="<?= $qr ?>" alt="QR Code">
                    <div class="note">Tunjukkan QR ini ke petugas</div>
                </td>
            </tr>
        </table>

        <div class="dashed"></div>
        <div class="note">
            Tiket ini berlaku untuk satu peserta dan satu kali check-in. QR Code bersifat rahasia, jangan dibagikan.
            Validasi dilakukan dengan memindai QR Code di pintu masuk acara.
        </div>
    </div>

    <div class="footer">Diterbitkan <?= tanggal_waktu_id($ticket['issued_at']) ?> WIB &middot; TIKETIN Online Ticket Booking</div>
</body>
</html>
