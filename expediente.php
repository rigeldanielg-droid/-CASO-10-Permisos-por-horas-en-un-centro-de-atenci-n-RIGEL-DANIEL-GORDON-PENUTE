<!DOCTYPE html><html lang="es"><head><meta charset="utf-8"><title>Expediente #<?= $permiso->id ?></title><link rel="stylesheet" href="estilos.css"></head>
<body><main>
<h1>Expediente de Permiso #<?= $permiso->id ?> (v<?= $permiso->version ?>)</h1>
<p><strong>Sede:</strong> <?= htmlspecialchars($permiso->sedeNombre) ?> | <strong>Solicitante:</strong> <?= htmlspecialchars($permiso->solicitanteNombre) ?> | <strong>Estado:</strong> <?= htmlspecialchars($permiso->estado->value) ?></p>
<p><strong>Fecha:</strong> <?= htmlspecialchars($permiso->fechaPermiso) ?> | <strong>Franja:</strong> <?= htmlspecialchars(substr($permiso->horaInicio, 0, 5) . ' a ' . substr($permiso->horaFin, 0, 5)) ?> (<?= $permiso->minutosSolicitados ?> min)</p>
<?php if ($permiso->estado->value === 'EN_REVISION' && $cuenta->rol->value === 'SUPERVISOR' && $cuenta->id !== $permiso->solicitanteId): ?>
<form method="POST" action="index.php?ruta=aprobar">
  <input type="hidden" name="permiso_id" value="<?= $permiso->id ?>">
  <input type="hidden" name="version" value="<?= $permiso->version ?>">
  <input type="hidden" name="clave_envio" value="<?= htmlspecialchars($claveSugerida) ?>">
  <button class="btn" type="submit">Aprobar permiso (v<?= $permiso->version ?>)</button>
</form><br>
<form method="POST" action="index.php?ruta=devolver">
  <input type="hidden" name="permiso_id" value="<?= $permiso->id ?>">
  <input type="hidden" name="version" value="<?= $permiso->version ?>">
  <input name="motivo_devolucion" required placeholder="Motivo de devolución">
  <button type="submit">Devolver para corrección</button>
</form>
<?php endif; ?>
<h2>Detalle de descuento por bolsa</h2>
<table class="tabla-datos"><thead><tr><th>Bolsa</th><th>Vencimiento</th><th>Minutos usados</th><th>Saldo restante</th></tr></thead><tbody>
<?php foreach ($aplicaciones as $a): ?>
<tr><td><?= htmlspecialchars((string)$a['codigo']) ?></td><td><?= htmlspecialchars((string)$a['fecha_vencimiento']) ?></td><td class="num"><?= (int)$a['minutos_usados'] ?></td><td class="num"><?= (int)$a['saldo_disponible'] ?></td></tr>
<?php endforeach; ?>
</tbody></table>
<h2>Historial de control</h2>
<ul>
<?php foreach ($historial as $h): ?>
<li><strong><?= htmlspecialchars((string)$h['fecha_evento']) ?></strong> — <?= htmlspecialchars((string)$h['accion']) ?> (<?= htmlspecialchars((string)$h['usuario']) ?>): <?= htmlspecialchars((string)$h['detalle']) ?></li>
<?php endforeach; ?>
</ul>
<p><a href="index.php?ruta=resumen">Volver al resumen</a></p>
</main></body></html>
