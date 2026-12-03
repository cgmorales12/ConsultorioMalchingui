<?php
/**
 * Endpoint de Consulta de Versión del Sistema
 * Consultorio Médico Luz y Vida
 *
 * Devuelve la versión actual del backend/sistema para permitir que
 * la aplicación web verifique en segundo plano si existe una actualización
 * y evitar que se quede pegada código viejo en la memoria caché del navegador.
 */

// Encabezados HTTP estrictos para impedir almacenamiento en caché
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
header('Cache-Control: no-cache, no-store, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

$infoVersion = [
    'status' => 'success',
    'sistema' => 'Consultorio Médico Luz y Vida',
    'version' => '2.5.2',
    'etiqueta' => 'v2.5.2',
    'compilacion' => '20261203.1',
    'fecha_compilacion' => '02/10/2026 - 10:20',
    'descripcion' => 'Biometría dual interactiva (huella táctil y facial), control de versiones en todas las pantallas y limpiador de caché',
    'entorno' => 'Producción',
    'timestamp_servidor' => time()
];

echo json_encode($infoVersion, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
exit();
