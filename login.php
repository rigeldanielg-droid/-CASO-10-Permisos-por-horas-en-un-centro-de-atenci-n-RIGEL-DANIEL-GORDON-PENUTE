<!DOCTYPE html><html lang="es"><head><meta charset="utf-8"><title>Ingreso - Caso 10</title><link rel="stylesheet" href="estilos.css"></head>
<body><main>
<h1>Permisos por Horas — Centro de Atención</h1>
<?php if (!empty($error)): ?><div class="alerta"><?= htmlspecialchars($error) ?></div><?php endif; ?>
<form method="POST" action="index.php?ruta=login">
  <label>Usuario: <input name="usuario" required placeholder="sup.centro1"></label><br><br>
  <label>Clave: <input type="password" name="clave" required value="Caso10#2026"></label><br><br>
  <button class="btn" type="submit">Ingresar</button>
</form>
</main></body></html>
