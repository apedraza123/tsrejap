<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Generando ficha...</title>
</head>
<body style="font-family: Arial, sans-serif; text-align:center; margin-top:80px;">

    <h2>Su reserva fue creada correctamente</h2>

    <p>Se está descargando su ficha de reserva...</p>

    <script>
        // Descargar el PDF
        window.location.href = @json($pdfUrl);

        // Regresar al formulario después de 2 segundos
        setTimeout(function () {
            window.location.href = @json(route('reserva.index'));
        }, 2000);
    </script>

</body>
</html>