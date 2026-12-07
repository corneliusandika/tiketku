<!doctype html>
<html lang="id">
<head><meta charset="utf-8"><title>Reset Password TIKETIN</title></head>
<body style="margin:0;background:#F1F5F9;font-family:Arial,Helvetica,sans-serif;color:#12233b;">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#F1F5F9;padding:24px 0;">
    <tr><td align="center">
        <table width="560" cellpadding="0" cellspacing="0" style="background:#ffffff;border-radius:12px;overflow:hidden;">
            <tr><td style="background:#123B72;color:#ffffff;padding:20px 28px;font-size:20px;font-weight:bold;letter-spacing:2px;">TIKETIN</td></tr>
            <tr><td style="padding:28px;font-size:14px;line-height:1.6;">
                <p style="margin:0 0 12px;">Halo <?= esc($name) ?>,</p>
                <p style="margin:0 0 20px;">Kami menerima permintaan reset password untuk akun TIKETIN Anda. Klik tombol di bawah untuk membuat password baru. Tautan berlaku 30 menit.</p>
                <a href="<?= esc($link, 'attr') ?>" style="display:inline-block;background:#123B72;color:#ffffff;text-decoration:none;font-weight:bold;padding:10px 18px;border-radius:8px;">Buat password baru</a>
                <p style="margin:20px 0 0;color:#4d6382;font-size:12px;">Abaikan email ini jika Anda tidak meminta reset password.</p>
            </td></tr>
        </table>
    </td></tr>
</table>
</body>
</html>
