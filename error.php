<!DOCTYPE html><html lang="es"><head><meta charset="utf-8"><title>Error</title><link rel="stylesheet" href="estilos.css"></head>
<body><main>
<h1>Operación detenida (HTTP <?= http_response_code() ?>)</h1>
<div class="alerta"><?= htmlspecialchars($mensaje ?? 'Error inesperado') ?></div>
<p><a href="index.php?ruta=resumen">Volver al resumen</a></p>
</main></body></html>
