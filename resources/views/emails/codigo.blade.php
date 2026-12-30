<!DOCTYPE html>
<html lang="es" xmlns:v="urn:schemas-microsoft-com:vml" xmlns:o="urn:schemas-microsoft-com:office:office">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="x-apple-disable-message-reformatting" />
  <meta name="format-detection" content="telephone=no, date=no, address=no, email=no" />
  <meta name="color-scheme" content="light dark" />
  <meta name="supported-color-schemes" content="light dark" />
  <title>Código para cambiar tu contraseña — LaU</title>
  <!--[if mso]>
  <xml><o:OfficeDocumentSettings><o:AllowPNG/><o:PixelsPerInch>96</o:PixelsPerInch></o:OfficeDocumentSettings></xml>
  <style>table, td { border-collapse: collapse; mso-table-lspace: 0pt; mso-table-rspace: 0pt; }</style>
  <![endif]-->
  <style>
    @import url('https://fonts.googleapis.com/css2?family=Gabarito:wght@700;800&family=Righteous&display=swap');

    .t-titulo, .titulo {
      font-family: 'Gabarito', 'Righteous', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
    }
    .page, body {
      font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
    }
    body { margin: 0; padding: 0; -webkit-text-size-adjust: 100%; -ms-text-size-adjust: 100%; }
    img { -ms-interpolation-mode: bicubic; }
    @media (prefers-color-scheme: dark) {
      .page { background-color: #0F0B1E !important; }
      .notch { background-color: #0F0B1E !important; }
      .t-titulo, .fuera-fuerte { color: #FFFFFF !important; }
      .t-sub, .fuera { color: #C4B5FD !important; }
      .t-etiqueta, .fuera-marca { color: #A78BFA !important; }
      .card-pasos { background-color: #1A1233 !important; border-color: #2E2150 !important; }
      .paso-num { background-color: #3A1380 !important; color: #EDE9FE !important; }
      .paso-txt { color: #DDD6FE !important; }
      .alerta { background-color: #2A1D08 !important; border-color: #6B4A11 !important; color: #FDE68A !important; }
      .chip-top { background-color: #241645 !important; border-color: #3B266D !important; color: #DDD6FE !important; }
    }
    @media only screen and (max-width: 480px) {
      .wrap { padding: 20px 10px !important; }
      .pad { padding-left: 20px !important; padding-right: 20px !important; }
      .col { display: block !important; width: 100% !important; }
      .col-texto { padding: 0 0 18px 0 !important; }
      .col-img { text-align: center !important; padding: 0 !important; }
      .logo-img { height: 34px !important; }
      .titulo { font-size: 28px !important; }
      .hero-img { width: 190px !important; height: 190px !important; margin: 0 auto !important; }
      .peek-img { width: 104px !important; height: 104px !important; }
      .codigo { font-size: 44px !important; letter-spacing: 4px !important; }
      .pantalla { padding: 20px 8px !important; }
      .notch { width: 10px !important; }
      .vence { font-size: 21px !important; white-space: nowrap !important; }
      .col-av { width: 112px !important; }
      .talon-img { width: 108px !important; height: 108px !important; }
    }
  </style>
</head>
<body class="page" style="margin:0;padding:0;background-color:#0F0B1E;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#FFFFFF;">
  @php
    // Biblioteca de avatares de LaU (Cloudinary)
    $avatares = [
      'v1798593154/descarga_8_czpn8y.png',
      'v1798593154/descarga_10_vudcz4.png',
      'v1798593154/descarga_7_wmmu1m.png',
      'v1798593154/descarga_9_sx1at6.png',
      'v1798593154/descarga_6_ocpmd9.png',
      'v1798593160/descarga_2_y83xss.png',
      'v1798593160/descarga_5_yrkzsq.png',
      'v1798593160/descarga_4_q8kth2.png',
      'v1798593162/descarga_3_ky8zwo.png',
      'v1798593167/descarga_rj1htk.png',
      'v1798593166/descarga_1_sqzfg6.png',
    ];
    shuffle($avatares);
    $cdnBase = 'https://res.cloudinary.com/dtmemrt1j/image/upload/';
    $avatarHero  = $cdnBase . 'f_png,w_420,h_420,c_pad,g_south/' . $avatares[0];
    $avatarPeek  = $cdnBase . 'f_png,w_260,h_260,c_pad,g_south/' . $avatares[1];
    $avatarTalon = $cdnBase . 'f_png,w_300,h_300,c_pad,g_south/' . $avatares[2];

    // Datos dinámicos con fallback seguro
    $codigoLimpio = preg_replace('/\D/', '', (string) ($codigo ?? $code ?? '842716'));
    $codigoFormateado = strlen($codigoLimpio) === 6
      ? substr($codigoLimpio, 0, 3) . '&nbsp;' . substr($codigoLimpio, 3, 3)
      : e($codigoLimpio);
    $minutos = (int) ($expiresIn ?? $minutos ?? 15);
  @endphp

  <!-- Texto de vista previa (se ve en la bandeja de entrada) -->
  <div style="display:none;max-height:0;overflow:hidden;opacity:0;font-size:1px;line-height:1px;color:#0F0B1E;">
    Tu código para cambiar la contraseña de LaU vence en {{ $minutos }} minutos. Si no fuiste vos, ignorá este correo.&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;
  </div>

  <div role="article" aria-roledescription="email" aria-label="Código para cambiar tu contraseña en LaU" lang="es">
  <table class="page" role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#0F0B1E" style="background-color:#0F0B1E;">
    <tr>
      <td class="wrap" align="center" style="padding:36px 16px 40px 16px;">

        <!--[if mso]><table role="presentation" width="560" align="center" cellpadding="0" cellspacing="0" border="0"><tr><td><![endif]-->

        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:560px;">

          <!-- Barra superior -->
          <tr>
            <td class="pad" style="padding:0 6px 22px 6px;">
              <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                <tr>
                  <td align="left" valign="middle" style="line-height:0;">
                    <img class="logo-img" src="https://res.cloudinary.com/dtmemrt1j/image/upload/v1798595709/lau_e5vkh0.png" height="40" alt="LaU" style="display:block;height:40px;width:auto;border:0;outline:none;" />
                  </td>
                  <td align="right" valign="middle">
                    <span class="chip-top t-etiqueta" style="display:inline-block;padding:6px 12px;background-color:#241645;border:1px solid #3B266D;border-radius:999px;font-size:11px;font-weight:800;letter-spacing:0.12em;text-transform:uppercase;color:#DDD6FE;">
                      Seguridad
                    </span>
                  </td>
                </tr>
              </table>
            </td>
          </tr>

          <!-- Título + personaje aleatorio grande de pie sobre el borde del ticket -->
          <tr>
            <td style="padding:0 6px 0 6px;">
              <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                <tr>
                  <td class="col col-texto" width="58%" valign="middle" style="padding:0 8px 26px 0;">
                    <h1 class="titulo t-titulo" style="margin:0 0 10px 0;font-size:34px;line-height:1.1;font-weight:800;color:#FFFFFF;">
                      Recuperá tu cuenta
                    </h1>
                    <p class="t-sub" style="margin:0;font-size:16px;line-height:1.55;color:#C4B5FD;">
                      Usá este código para poner una contraseña nueva.
                    </p>
                  </td>
                  <td class="col col-img" width="42%" valign="bottom" align="right" style="padding:0 26px 0 0;font-size:0;line-height:0;">
                    <img class="hero-img" src="{{ $avatarHero }}" width="210" height="210" alt="" style="display:block;margin-left:auto;width:210px;height:210px;border:0;outline:none;object-fit:contain;" />
                  </td>
                </tr>
              </table>
            </td>
          </tr>

          <!-- ===== TICKET ===== -->
          <tr>
            <td>
              <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#2E1065" style="background-color:#2E1065;background-image:linear-gradient(165deg,#3F1491 0%,#2E1065 58%);border-radius:28px;overflow:hidden;box-shadow:0 20px 44px rgba(46,16,101,0.22);">

                <!-- Franja de acento -->
                <tr>
                  <td height="5" bgcolor="#7C3AED" style="height:5px;font-size:0;line-height:0;background-color:#7C3AED;background-image:linear-gradient(90deg,#C4B5FD 0%,#7C3AED 50%,#A78BFA 100%);">&nbsp;</td>
                </tr>

                <!-- Saludo + personaje aleatorio asomado sobre el código -->
                <tr>
                  <td class="pad" style="padding:26px 28px 0 28px;">
                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                      <tr>
                        <td width="140" valign="bottom" align="left" style="font-size:0;line-height:0;">
                          <img class="peek-img" src="{{ $avatarPeek }}" width="130" height="130" alt="" style="display:block;width:130px;height:130px;border:0;outline:none;object-fit:contain;" />
                        </td>
                        <td valign="middle" style="padding:0 0 18px 8px;font-size:17px;line-height:1.45;color:#EDE9FE;">
                          Hola, <strong style="color:#FFFFFF;">{{ $nombre ?? $name ?? 'estudiante' }}</strong>.<br />Recibimos una solicitud para cambiar tu clave.
                        </td>
                      </tr>
                      <tr>
                        <td colspan="2" class="pantalla" align="center" bgcolor="#240F52" style="background-color:#240F52;border:1px solid #5B21B6;border-radius:22px;padding:26px 12px 22px 12px;">
                          <div class="codigo" aria-label="Código: {{ $codigoLimpio }}" style="font-family:ui-monospace,'SF Mono','SFMono-Regular',Menlo,Consolas,'Roboto Mono','Liberation Mono',monospace;font-size:64px;line-height:1.05;font-weight:800;letter-spacing:8px;color:#FFFFFF;white-space:nowrap;">{!! $codigoFormateado !!}</div>
                          <p style="margin:14px 0 0 0;font-size:12px;line-height:1.4;color:#A78BFA;">Mantené presionado el código para copiarlo</p>
                        </td>
                      </tr>
                    </table>
                  </td>
                </tr>

                <!-- Datos del pase -->
                <tr>
                  <td class="pad" style="padding:20px 28px 0 28px;">
                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                      <tr>
                        <td width="50%" valign="top" style="padding:0 8px 0 0;">
                          <p style="margin:0 0 4px 0;font-size:11px;font-weight:800;letter-spacing:0.12em;text-transform:uppercase;color:#A78BFA;">Emitido</p>
                          <p style="margin:0;font-size:15px;line-height:1.3;font-weight:700;color:#FFFFFF;">{{ $emitido ?? now()->format('d M, g:i a') }}</p>
                        </td>
                        <td width="50%" valign="top" style="padding:0 0 0 16px;border-left:1px solid #5B21B6;">
                          <p style="margin:0 0 4px 0;font-size:11px;font-weight:800;letter-spacing:0.12em;text-transform:uppercase;color:#A78BFA;">Válido hasta</p>
                          <p style="margin:0;font-size:15px;line-height:1.3;font-weight:700;color:#FFFFFF;">{{ $expira ?? now()->addMinutes($minutos)->format('g:i a') }}</p>
                        </td>
                      </tr>
                    </table>
                  </td>
                </tr>

                <!-- Perforación con muescas (del color del fondo) -->
                <tr>
                  <td style="padding:24px 0 0 0;font-size:0;line-height:0;">
                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                      <tr>
                        <td class="notch page" width="14" height="28" bgcolor="#0F0B1E" style="width:14px;height:28px;background-color:#0F0B1E;border-radius:0 14px 14px 0;font-size:0;line-height:0;">&nbsp;</td>
                        <td valign="middle" style="padding:0 10px;">
                          <div style="border-top:2px dashed #6D28D9;height:0;font-size:0;line-height:0;">&nbsp;</div>
                        </td>
                        <td class="notch page" width="14" height="28" bgcolor="#0F0B1E" style="width:14px;height:28px;background-color:#0F0B1E;border-radius:14px 0 0 14px;font-size:0;line-height:0;">&nbsp;</td>
                      </tr>
                    </table>
                  </td>
                </tr>

                <!-- Talón: vigencia + personaje aleatorio de pie sobre el borde inferior -->
                <tr>
                  <td class="pad" bgcolor="#3A1380" style="background-color:#3A1380;padding:0 26px 0 32px;">
                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                      <tr>
                        <td valign="middle" style="padding:22px 12px 22px 0;">
                          <p style="margin:0 0 6px 0;font-size:12px;font-weight:800;letter-spacing:0.12em;text-transform:uppercase;color:#A78BFA;">Vence en</p>
                          <p class="vence" style="margin:0 0 14px 0;font-size:26px;line-height:1.1;font-weight:800;color:#FFFFFF;">{{ $minutos }} minutos</p>
                          <p style="margin:0 0 16px 0;font-size:13px;line-height:1.5;color:#C4B5FD;">
                            Al cambiar la clave se cierran las otras sesiones de<br />
                            <strong style="color:#FFFFFF;word-break:break-word;">{{ $email ?? '' }}</strong>
                          </p>
                          <table role="presentation" cellpadding="0" cellspacing="0" border="0" aria-hidden="true"><tr><td width="3" height="22" bgcolor="#6D28D9" style="width:3px;height:22px;background-color:#6D28D9;font-size:0;line-height:0;">&nbsp;</td><td width="2" style="width:2px;font-size:0;line-height:0;">&nbsp;</td><td width="1" height="22" bgcolor="#6D28D9" style="width:1px;height:22px;background-color:#6D28D9;font-size:0;line-height:0;">&nbsp;</td><td width="2" style="width:2px;font-size:0;line-height:0;">&nbsp;</td><td width="2" height="22" bgcolor="#6D28D9" style="width:2px;height:22px;background-color:#6D28D9;font-size:0;line-height:0;">&nbsp;</td><td width="1" style="width:1px;font-size:0;line-height:0;">&nbsp;</td><td width="1" height="22" bgcolor="#6D28D9" style="width:1px;height:22px;background-color:#6D28D9;font-size:0;line-height:0;">&nbsp;</td><td width="3" style="width:3px;font-size:0;line-height:0;">&nbsp;</td><td width="3" height="22" bgcolor="#6D28D9" style="width:3px;height:22px;background-color:#6D28D9;font-size:0;line-height:0;">&nbsp;</td><td width="2" style="width:2px;font-size:0;line-height:0;">&nbsp;</td><td width="2" height="22" bgcolor="#6D28D9" style="width:2px;height:22px;background-color:#6D28D9;font-size:0;line-height:0;">&nbsp;</td><td width="1" style="width:1px;font-size:0;line-height:0;">&nbsp;</td><td width="1" height="22" bgcolor="#6D28D9" style="width:1px;height:22px;background-color:#6D28D9;font-size:0;line-height:0;">&nbsp;</td><td width="2" style="width:2px;font-size:0;line-height:0;">&nbsp;</td><td width="3" height="22" bgcolor="#6D28D9" style="width:3px;height:22px;background-color:#6D28D9;font-size:0;line-height:0;">&nbsp;</td><td width="2" style="width:2px;font-size:0;line-height:0;">&nbsp;</td><td width="1" height="22" bgcolor="#6D28D9" style="width:1px;height:22px;background-color:#6D28D9;font-size:0;line-height:0;">&nbsp;</td><td width="3" style="width:3px;font-size:0;line-height:0;">&nbsp;</td><td width="2" height="22" bgcolor="#6D28D9" style="width:2px;height:22px;background-color:#6D28D9;font-size:0;line-height:0;">&nbsp;</td><td width="1" style="width:1px;font-size:0;line-height:0;">&nbsp;</td><td width="1" height="22" bgcolor="#6D28D9" style="width:1px;height:22px;background-color:#6D28D9;font-size:0;line-height:0;">&nbsp;</td><td width="2" style="width:2px;font-size:0;line-height:0;">&nbsp;</td><td width="3" height="22" bgcolor="#6D28D9" style="width:3px;height:22px;background-color:#6D28D9;font-size:0;line-height:0;">&nbsp;</td><td width="2" style="width:2px;font-size:0;line-height:0;">&nbsp;</td><td width="2" height="22" bgcolor="#6D28D9" style="width:2px;height:22px;background-color:#6D28D9;font-size:0;line-height:0;">&nbsp;</td><td width="1" style="width:1px;font-size:0;line-height:0;">&nbsp;</td><td width="1" height="22" bgcolor="#6D28D9" style="width:1px;height:22px;background-color:#6D28D9;font-size:0;line-height:0;">&nbsp;</td><td width="3" style="width:3px;font-size:0;line-height:0;">&nbsp;</td><td width="2" height="22" bgcolor="#6D28D9" style="width:2px;height:22px;background-color:#6D28D9;font-size:0;line-height:0;">&nbsp;</td><td width="2" style="width:2px;font-size:0;line-height:0;">&nbsp;</td><td width="3" height="22" bgcolor="#6D28D9" style="width:3px;height:22px;background-color:#6D28D9;font-size:0;line-height:0;">&nbsp;</td></tr></table>
                        </td>
                        <td class="col-av" width="170" valign="bottom" align="right" style="font-size:0;line-height:0;">
                          <img class="talon-img" src="{{ $avatarTalon }}" width="150" height="150" alt="" style="display:block;margin-left:auto;width:150px;height:150px;border:0;outline:none;object-fit:contain;" />
                        </td>
                      </tr>
                    </table>
                  </td>
                </tr>

              </table>
            </td>
          </tr>

          <!-- Cómo usar el código -->
          <tr>
            <td style="padding:22px 0 0 0;">
              <table class="card-pasos" role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#1A1233" style="background-color:#1A1233;border:1px solid #2E2150;border-radius:20px;">
                <tr>
                  <td colspan="3" class="t-etiqueta" style="padding:18px 22px 4px 22px;font-size:12px;font-weight:800;letter-spacing:0.12em;text-transform:uppercase;color:#A78BFA;">Cómo cambiar tu contraseña</td>
                </tr>
                <tr>
                  <td width="33%" valign="top" align="center" style="padding:10px 6px 20px 6px;"><div class="paso-num" style="width:34px;height:34px;line-height:34px;border-radius:50%;background-color:#3A1380;color:#EDE9FE;font-size:15px;font-weight:800;text-align:center;margin:0 auto 8px auto;">1</div><div class="paso-txt" style="font-size:13px;line-height:1.35;font-weight:600;color:#DDD6FE;">Abrí la app</div></td>
                  <td width="33%" valign="top" align="center" style="padding:10px 6px 20px 6px;"><div class="paso-num" style="width:34px;height:34px;line-height:34px;border-radius:50%;background-color:#3A1380;color:#EDE9FE;font-size:15px;font-weight:800;text-align:center;margin:0 auto 8px auto;">2</div><div class="paso-txt" style="font-size:13px;line-height:1.35;font-weight:600;color:#DDD6FE;">Ingresá el código</div></td>
                  <td width="33%" valign="top" align="center" style="padding:10px 6px 20px 6px;"><div class="paso-num" style="width:34px;height:34px;line-height:34px;border-radius:50%;background-color:#3A1380;color:#EDE9FE;font-size:15px;font-weight:800;text-align:center;margin:0 auto 8px auto;">3</div><div class="paso-txt" style="font-size:13px;line-height:1.35;font-weight:600;color:#DDD6FE;">Elegí tu nueva clave</div></td>
                </tr>
              </table>
            </td>
          </tr>

          <!-- Alerta de seguridad -->
          <tr>
            <td style="padding:16px 0 0 0;">
              <table class="alerta" role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#2A1D08" style="background-color:#2A1D08;border:1px solid #6B4A11;border-left:4px solid #D97706;border-radius:14px;">
                <tr>
                  <td style="padding:14px 18px;font-size:13px;line-height:1.55;color:#FDE68A;">
                    <strong>¿No pediste este cambio?</strong> Ignorá este correo. Tu contraseña actual seguirá igual y nadie podrá entrar sin este código.
                  </td>
                </tr>
              </table>
            </td>
          </tr>

          <!-- Aviso y pie -->
          <tr>
            <td class="fuera" align="center" style="padding:22px 16px 0 16px;font-size:14px;line-height:1.6;color:#C4B5FD;">
              <strong class="fuera-fuerte" style="color:#FFFFFF;">No compartas este código con nadie.</strong>
              El equipo de LaU nunca te lo va a pedir.
            </td>
          </tr>
          <tr>
            <td class="fuera" align="center" style="padding:18px 16px 0 16px;font-size:12px;color:#A78BFA;">
              <strong class="fuera-marca" style="color:#C4B5FD;">LaU</strong> · Comunidad universitaria de El Salvador
            </td>
          </tr>

        </table>

        <!--[if mso]></td></tr></table><![endif]-->

      </td>
    </tr>
  </table>
  </div>
</body>
</html>


