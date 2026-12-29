<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Código de recuperación - LaU</title>
</head>
<body style="margin: 0; padding: 24px; background-color: #f4f4f6; font-family: Arial, sans-serif; color: #1c1c1e;">
  <table cellpadding="0" cellspacing="0" width="100%" style="max-width: 520px; margin: 0 auto; background-color: #ffffff; border-radius: 12px; border: 1px solid #e5e5ea; padding: 32px 24px;">
    <tr>
      <td align="center">
        <h2 style="margin: 0 0 12px 0; font-size: 20px; color: #1c1c1e;">Recuperación de contraseña</h2>
        <p style="margin: 0 0 24px 0; font-size: 15px; line-height: 1.5; color: #4a4a4f;">
          Usa el siguiente código para restablecer tu contraseña en <strong>LaU</strong>:
        </p>

        <div style="display: inline-block; background-color: #8A2BE2; color: #ffffff; font-size: 28px; font-weight: bold; letter-spacing: 6px; padding: 14px 28px; border-radius: 10px; margin-bottom: 24px;">
          {{ $codigo }}
        </div>

        <p style="margin: 0 0 8px 0; font-size: 13px; color: #6e6e73;">
          No compartas este código con nadie.
        </p>
        <p style="margin: 0 0 20px 0; font-size: 13px; color: #6e6e73;">
          Si no solicitaste este cambio, puedes ignorar este correo.
        </p>

        @isset($email)
          <hr style="border: none; border-top: 1px solid #e5e5ea; margin: 20px 0;">
          <p style="margin: 0; font-size: 12px; color: #8e8e93;">
            Enviado a {{ $email }}
          </p>
        @endisset
      </td>
    </tr>
  </table>
</body>
</html>
