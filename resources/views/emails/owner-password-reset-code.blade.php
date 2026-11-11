<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kode Pemulihan Password</title>
</head>
<body style="margin:0;padding:32px 16px;background:#f3f6fb;font-family:Arial,sans-serif;color:#172033">
    <table role="presentation" style="width:100%;max-width:560px;margin:0 auto;border-collapse:collapse;background:#fff;border:1px solid #e0e7f1;border-radius:16px">
        <tr><td style="padding:32px">
            <p style="margin:0 0 8px;color:#2563eb;font-size:12px;font-weight:bold;letter-spacing:1px;text-transform:uppercase">Presensi Pintar · Owner</p>
            <h1 style="margin:0 0 14px;font-size:22px">Kode pemulihan password</h1>
            <p style="margin:0 0 20px;color:#5e6d83;font-size:14px;line-height:1.7">Halo {{ $ownerName }}, gunakan kode berikut untuk mengatur ulang password akun Owner Anda.</p>
            <p style="margin:0 0 20px;padding:16px;border-radius:12px;background:#eff5ff;color:#1749c5;text-align:center;font-size:32px;font-weight:bold;letter-spacing:8px">{{ $code }}</p>
            <p style="margin:0;color:#71819b;font-size:13px;line-height:1.7">Kode berlaku selama 10 menit dan hanya dapat digunakan satu kali. Jika Anda tidak meminta pemulihan password, abaikan email ini.</p>
        </td></tr>
    </table>
</body>
</html>
