<!DOCTYPE html>
<html lang="es">
<head><meta charset="UTF-8"></head>
<body style="margin:0;padding:24px;background:#f4f4f7;font-family:Arial,Helvetica,sans-serif;">
  <table align="center" width="100%" style="max-width:480px;background:#ffffff;border-radius:12px;padding:32px;">
    <tr><td style="text-align:center;">
      <h2 style="margin:0 0 8px;color:#8A2BE2;">LaU</h2>
      <p style="color:#333;font-size:16px;">Hola {{ $user->name }}, usa este código para verificar tu correo:</p>
      <p style="font-size:36px;letter-spacing:8px;font-weight:bold;color:#222;margin:24px 0;">{{ $code }}</p>
      <p style="color:#666;font-size:14px;">El código vence en {{ $minutes }} minutos.</p>
      <p style="color:#999;font-size:12px;">Si no creaste una cuenta en LaU, ignora este mensaje.</p>
    </td></tr>
  </table>
</body>
</html>