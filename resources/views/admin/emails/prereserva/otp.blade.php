<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Código OTP</title>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333333; background-color: #f4f4f4; margin: 0; padding: 20px; }
        .container { max-width: 600px; margin: 0 auto; background-color: #ffffff; padding: 30px; border-radius: 8px; border-top: 5px solid #004a99; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .header { text-align: center; margin-bottom: 20px; border-bottom: 1px solid #eeeeee; padding-bottom: 15px; }
        .header h2 { color: #004a99; margin: 0 0 5px 0; font-size: 22px; }
        .header h3 { color: #555555; margin: 0; font-size: 16px; font-weight: normal; }
        .otp-box { text-align: center; margin: 30px 0; padding: 20px; background-color: #f0f7ff; border-radius: 6px; border: 1px dashed #004a99; }
        .otp-code { font-size: 42px; font-weight: bold; letter-spacing: 8px; color: #004a99; margin: 0; }
        .footer { margin-top: 30px; padding-top: 20px; border-top: 1px solid #eeeeee; text-align: center; font-size: 12px; color: #777777; }
        .warning { color: #d9534f; font-weight: bold; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2>Consejo de la Magistratura</h2>
            <h3>Estado Plurinacional de Bolivia</h3>
        </div>
        
        <p>Estimado/a <strong>{{ $preReserva->nombre }} {{ $preReserva->apellido_paterno }}</strong>,</p>
        
        <p>Hemos recibido una solicitud para pre-reservar una ficha para la fecha <strong>{{ $fechaFormateada }}</strong>.</p>
        
        <p>Para continuar y confirmar su solicitud, introduzca el siguiente código de seguridad (OTP) en el sistema:</p>
        
        <div class="otp-box">
            <p class="otp-code">{{ $codigoPlano }}</p>
        </div>
        
        <p class="warning">Este código tiene una vigencia de {{ $ttlOtp }} minutos.</p>
        
        <p><strong>Importante:</strong> No comparta este código con terceros. Si usted no inició este trámite, simplemente ignore este mensaje.</p>
        
        <div class="footer">
            <p>&copy; {{ date('Y') }} Consejo de la Magistratura. Todos los derechos reservados.</p>
        </div>
    </div>
</body>
</html>