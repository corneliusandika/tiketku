<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Laporan <?= esc($title) ?></title>
<style>
    @page { margin: 26px 30px; }
    * { box-sizing: border-box; }
    body { font-family: 'DejaVu Sans', sans-serif; color: #12233b; font-size: 9.5px; margin: 0; }
    h1 { font-size: 16px; color: #123B72; margin: 0 0 2px; }
    .sub { color: #4d6382; font-size: 9px; margin-bottom: 12px; }
    .brand { color: #123B72; font-weight: bold; letter-spacing: 2px; font-size: 13px; }
    .meta-table { width: 100%; margin-bottom: 12px; }
    .meta-table td { padding: 2px 0; font-size: 9px; color: #4d6382; }
    table.data { width: 100%; border-collapse: collapse; }
    table.data th {
        background: #123B72; color: #ffffff; font-size: 8.5px; text-align: left;
        padding: 6px 7px; text-transform: uppercase; letter-spacing: .5px;
    }
    table.data td { padding: 5px 7px; border-bottom: 1px solid #e3ebf5; font-size: 8.8px; }
    table.data tr:nth-child(even) td { background: #f6f9fd; }
    .empty { padding: 20px; text-align: center; color: #4d6382; }
    table.summary { width: 100%; border-collapse: separate; border-spacing: 6px 0; margin: 0 -6px 12px; }
    table.summary td { background: #F1F5F9; border-radius: 6px; padding: 7px 9px; }
    .s-label { font-size: 8px; color: #4d6382; text-transform: uppercase; letter-spacing: .5px; }
    .s-value { font-size: 12px; font-weight: bold; color: #123B72; }
    .footer { margin-top: 14px; font-size: 8px; color: #6b7f99; text-align: center; }
</style>
</head>
<body>
    <div class="brand">TIKETIN</div>
    <h1>Laporan <?= esc($title) ?></h1>
    <div class="sub">
        Dicetak <?= esc($printed) ?> WIB oleh <?= esc($printedBy) ?>
        &middot; Periode <?= ! empty($filters['date_from']) ? tanggal_id($filters['date_from'], false) : 'awal' ?> s/d <?= ! empty($filters['date_to']) ? tanggal_id($filters['date_to'], false) : 'sekarang' ?>
        &middot; <?= $eventName ? 'Acara: ' . esc($eventName) : 'Semua acara' ?>
    </div>

    <?php if (! empty($summary)): ?>
        <table class="summary">
            <tr>
                <?php foreach ($summary as $label => $value): ?>
                    <td><div class="s-label"><?= esc($label) ?></div><div class="s-value"><?= esc($value) ?></div></td>
                <?php endforeach; ?>
            </tr>
        </table>
    <?php endif; ?>

    <table class="data">
        <thead>
            <tr>
                <?php foreach ($headers as $i => $header): ?>
                    <th style="text-align:<?= $aligns[$i] ?? 'left' ?>"><?= esc($header) ?></th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
            <?php if ($rows === []): ?>
                <tr><td colspan="<?= count($headers) ?>" class="empty">Tidak ada data pada periode ini.</td></tr>
            <?php endif; ?>
            <?php foreach ($rows as $row): ?>
                <tr>
                    <?php foreach ($row as $i => $cell): ?>
                        <td style="text-align:<?= $aligns[$i] ?? 'left' ?>"><?= esc((string) $cell) ?></td>
                    <?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="footer">Laporan dibuat otomatis oleh sistem TIKETIN</div>
</body>
</html>
