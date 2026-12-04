<?php
/**
 * descomprimir.php
 * Extractor automático en un clic para InfinityFree (Consultorio Luz y Vida).
 * Sube este archivo junto con htdocs_para_infinityfree.zip a la carpeta htdocs/
 * y abre https://consultorioluzyvidaec.site.je/descomprimir.php en tu navegador.
 */

$versionDespliegue = 'v2.5.2';
$fechaDespliegue   = '04/12/2026 11:37';
$archivoZip        = __DIR__ . '/htdocs_para_infinityfree.zip';

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Despliegue Consultorio Luz y Vida - <?php echo htmlspecialchars($versionDespliegue); ?></title>
  <style>
    body { font-family: Arial, sans-serif; background: #f4f7f9; color: #222; padding: 30px; }
    .card { max-width: 640px; margin: 0 auto; background: #fff; border-radius: 10px; padding: 24px; box-shadow: 0 4px 12px rgba(0,0,0,0.08); }
    .ok { color: #1b7e3c; font-weight: bold; }
    .err { color: #b91c1c; font-weight: bold; }
    .meta { color: #555; font-size: 0.95em; margin-bottom: 16px; }
  </style>
</head>
<body>
  <div class="card">
    <h2>Despliegue Automático - Consultorio Luz y Vida</h2>
    <div class="meta">
      Versión: <strong><?php echo htmlspecialchars($versionDespliegue); ?></strong> |
      Empaquetado: <strong><?php echo htmlspecialchars($fechaDespliegue); ?></strong>
    </div>
    <?php
    if (!file_exists($archivoZip)) {
        echo '<p class="err">Error: No se encontró el archivo htdocs_para_infinityfree.zip en esta carpeta.</p>';
    } else {
        $zip = new ZipArchive();
        if ($zip->open($archivoZip) === true) {
            $total = $zip->numFiles;
            $zip->extractTo(__DIR__);
            $zip->close();
            echo '<p class="ok">¡Despliegue completado! Se extrajeron ' . intval($total) . ' archivos correctamente en htdocs/.</p>';
        } else {
            echo '<p class="err">Error: No se pudo abrir htdocs_para_infinityfree.zip.</p>';
        }
    }
    ?>
  </div>
</body>
</html>

