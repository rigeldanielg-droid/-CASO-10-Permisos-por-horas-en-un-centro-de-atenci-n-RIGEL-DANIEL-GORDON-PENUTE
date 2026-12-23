<!DOCTYPE html><html lang="es"><head><meta charset="utf-8"><title>Resumen por Sede - Caso 10</title><link rel="stylesheet" href="estilos.css"></head>
<body><main>
<h1>Resumen de Minutos — Sede <?= htmlspecialchars($cuenta->sedeNombre) ?></h1>
<p>Cuenta activa: <strong><?= htmlspecialchars($cuenta->nombreCompleto) ?></strong> (<?= htmlspecialchars($cuenta->rol->value) ?>)</p>
<form method="GET" action="index.php">
  <input type="hidden" name="ruta" value="resumen">
  Desde: <input type="date" name="desde" value="<?= htmlspecialchars($desde) ?>">
  Hasta: <input type="date" name="hasta" value="<?= htmlspecialchars($hasta) ?>">
  <button class="btn" type="submit">Filtrar</button>
  <a href="index.php?ruta=csv&desde=<?= urlencode($desde) ?>&hasta=<?= urlencode($hasta) ?>">Exportar CSV</a>
</form>
<?= $tablaHtml ?>
<h2>Expedientes de la sede</h2>
<table class="tabla-datos"><thead><tr><th>ID</th><th>Asesor</th><th>Fecha</th><th>Horario</th><th>Min</th><th>Estado</th><th>Ver.</th><th>Acción</th></tr></thead><tbody>
<?php foreach ($expedientes as $e): ?>
<tr>
  <td>#<?= (int)$e['id'] ?></td>
  <td><?= htmlspecialchars((string)$e['solicitante']) ?></td>
  <td><?= htmlspecialchars((string)$e['fecha_permiso']) ?></td>
  <td><?= htmlspecialchars(substr((string)$e['hora_inicio'], 0, 5) . ' - ' . substr((string)$e['hora_fin'], 0, 5)) ?></td>
  <td class="num"><?= (int)$e['minutos_solicitados'] ?></td>
  <td><?= htmlspecialchars((string)$e['estado']) ?></td>
  <td class="num">v<?= (int)$e['version'] ?></td>
  <td><a href="index.php?ruta=expediente&id=<?= (int)$e['id'] ?>">Ver expediente</a></td>
</tr>
<?php endforeach; ?>
</tbody></table>
</main></body></html>
