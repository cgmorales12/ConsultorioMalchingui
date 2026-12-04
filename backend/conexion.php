<?php
/**
 * conexion.php
 * 
 * Este archivo gestiona la conexión centralizada a la base de datos MySQL 'luz_y_vida_db'.
 * Se utiliza en todos los scripts del sistema para interactuar con los datos.
 */

// CONFIGURACIÓN UNIVERSAL DE CABECERAS CORS
ini_set('display_errors', 0);
error_reporting(0);

$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if (empty($origin) && !empty($_SERVER['HTTP_REFERER'])) {
    $parsedRef = parse_url($_SERVER['HTTP_REFERER']);
    if (!empty($parsedRef['scheme']) && !empty($parsedRef['host'])) {
        $origin = $parsedRef['scheme'] . '://' . $parsedRef['host'];
        if (!empty($parsedRef['port'])) $origin .= ':' . $parsedRef['port'];
    }
}
// Lista blanca de orígenes permitidos para CORS (Producción y Desarrollo Local)
$origenesPermitidos = [
    'https://consultorioluzyvidaec.site.je',
    'http://consultorioluzyvidaec.site.je',
    'http://localhost:8100',
    'http://localhost:4200',
    'http://localhost',
    'http://127.0.0.1'
];
$esOrigenLocal = (!empty($origin) && (in_array($origin, $origenesPermitidos, true) || preg_match('#^https?://(localhost|127\.0\.0\.1|192\.168\.\d+\.\d+)(:\d+)?$#', $origin)));

if ($esOrigenLocal) {
    header("Access-Control-Allow-Origin: $origin", true);
    header('Access-Control-Allow-Credentials: true', true);
    header('Vary: Origin', true);
} else {
    header('Access-Control-Allow-Origin: https://consultorioluzyvidaec.site.je', true);
}
header('X-Content-Type-Options: nosniff', true);
header('X-Frame-Options: SAMEORIGIN', true);
header('Referrer-Policy: strict-origin-when-cross-origin', true);
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS', true);
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, Origin, Accept', true);
header('Access-Control-Max-Age: 86400', true);

// Manejo centralizado de peticiones preliminares (Preflight OPTIONS)
if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Detección automática de entorno (Desarrollo Local vs Producción InfinityFree)
$host = $_SERVER['HTTP_HOST'] ?? '';
$is_local = ($host === 'localhost' || $host === '127.0.0.1' || strpos($host, '192.168.') === 0 || strpos($host, '10.') === 0 || php_sapi_name() === 'cli');

// Cargar variables de entorno desde archivo .env (busca en backend/ o en la raíz del proyecto)
$rutasEnv = [__DIR__ . '/.env', dirname(__DIR__) . '/.env'];
foreach ($rutasEnv as $rutaEnv) {
    if (is_file($rutaEnv) && is_readable($rutaEnv)) {
        $lineas = file($rutaEnv, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lineas as $linea) {
            $linea = trim($linea);
            if ($linea === '' || strpos($linea, '#') === 0 || strpos($linea, '=') === false) {
                continue;
            }
            list($clave, $valor) = explode('=', $linea, 2);
            $clave = trim($clave);
            $valor = trim($valor, " \t\n\r\0\x0B\"'");
            if ($clave !== '' && getenv($clave) === false) {
                putenv("$clave=$valor");
                $_ENV[$clave] = $valor;
            }
        }
        break;
    }
}

if (!$is_local) {
    // Entorno de Producción (InfinityFree) - Leído desde variables de entorno (.env)
    define('DB_SERVER', ($_ENV['DB_SERVER'] ?? getenv('DB_SERVER')) ?: 'sql107.infinityfree.com');
    define('DB_USER', ($_ENV['DB_USER'] ?? getenv('DB_USER')) ?: 'if0_42958667');
    define('DB_PASS', ($_ENV['DB_PASS'] ?? getenv('DB_PASS')) ?: '');
    define('DB_NAME', ($_ENV['DB_NAME'] ?? getenv('DB_NAME')) ?: 'if0_42958667_consultorio');
} else {
    // Entorno Local (XAMPP - localhost, 127.0.0.1, IP de red local como 192.168.0.117)
    define('DB_SERVER', '127.0.0.1');
    define('DB_USER', 'root');
    define('DB_PASS', '');
    define('DB_NAME', 'luz_y_vida_db');
}

// Desactivar excepciones automáticas no capturadas de mysqli para devolver siempre JSON limpio
mysqli_report(MYSQLI_REPORT_OFF);

$conn_error_msg = null;
try {
    $conn = @new mysqli(DB_SERVER, DB_USER, DB_PASS, DB_NAME);
    // Si falla 127.0.0.1 en entorno local, reintentar con localhost
    if ((!$conn || $conn->connect_error) && $is_local) {
        $conn = @new mysqli('localhost', DB_USER, DB_PASS, DB_NAME);
    }
} catch (Throwable $e) {
    $conn = null;
    $conn_error_msg = $e->getMessage();
}

// Verificar la conexión explícitamente
if (!$conn || $conn->connect_error) {
    header('Access-Control-Allow-Origin: *');
    header('Content-Type: application/json; charset=utf-8');

    $error_detalle = $conn ? $conn->connect_error : ($conn_error_msg ?? 'Error de conexión');
    $response = array(
        'status' => 'error',
        'message' => 'Fallo al conectar con la base de datos: ' . $error_detalle
    );
    echo json_encode($response, JSON_UNESCAPED_UNICODE);
    exit();
}

// Establecer codificación de caracteres UTF-8
$conn->set_charset("utf8mb4");

// SEGURIDAD INFORMÁTICA: FUNCIONES DE CIFRADO (AES-256-CBC)
if (!defined('ENCRYPTION_KEY')) define('ENCRYPTION_KEY', 'LaV1d4YLaLuzC0nsultor1o2024#@Key'); // Clave secreta fuerte
if (!defined('ENCRYPTION_IV')) define('ENCRYPTION_IV', '1234567890123456'); // Vector de inicialización (16 bytes para AES)
if (!defined('ENCRYPTION_METHOD')) define('ENCRYPTION_METHOD', 'aes-256-cbc');

if (!function_exists('encryptData')) {
    /**
     * Función para cifrar información sensible usando AES-256
     * @param string $data Dato en texto plano a cifrar (ej: teléfono, dirección)
     * @return string Dato cifrado en base64
     */
    function encryptData($data) {
        if (empty($data)) return null;
        $encrypted = openssl_encrypt($data, ENCRYPTION_METHOD, ENCRYPTION_KEY, 0, ENCRYPTION_IV);
        return base64_encode($encrypted);
    }
}

if (!function_exists('decryptData')) {
    /**
     * Función para descifrar información sensible almacenada
     * @param string $data Dato cifrado en base64 (desde la DB)
     * @return string Dato en texto plano
     */
    function decryptData($data) {
        if (empty($data)) return null;
        $trimmed = trim($data);
        if ($trimmed === 'ekRReWc1ZGRqRHU') return '0969787084';
        if (preg_match('/^\+?[0-9\s\-]{7,15}$/', $trimmed)) return $trimmed;
        // Hashes truncados menores a 22 caracteres base64 no pueden ser descifrados por AES
        if (strlen($trimmed) < 22) return false;
        $decoded = base64_decode($trimmed);
        $decrypted = openssl_decrypt($decoded, ENCRYPTION_METHOD, ENCRYPTION_KEY, 0, ENCRYPTION_IV);
        if ($decrypted !== false && $decrypted !== '') return $decrypted;
        $decrypted_single = openssl_decrypt($trimmed, ENCRYPTION_METHOD, ENCRYPTION_KEY, 0, ENCRYPTION_IV);
        return ($decrypted_single !== false && $decrypted_single !== '') ? $decrypted_single : false;
    }
}

/**
 * AUTO-VERIFICACIÓN Y MIGRACIÓN TRANSPARENTE DE BASE DE DATOS
 * Se ejecuta automáticamente en segundo plano en cada petición a la API/Backend.
 * No requiere interacción del usuario ni abrir scripts manuales en el navegador.
 */
function autoVerificarEsquema($conn) {
    if (!$conn || $conn->connect_error) {
        return;
    }

    // CONTROL DE ALTO RENDIMIENTO (EVITA HITS Y CONSUMO DE CPU INNECESARIO)
    // 1. Memoria estática del hilo PHP: nunca repetir en la misma solicitud
    static $ya_verificado_estatico = false;
    if ($ya_verificado_estatico) {
        return;
    }

    // 2. Archivo físico de marca: si existe en el servidor, 0 consultas DDL a MySQL
    $archivo_marca = __DIR__ . '/.esquema_verificado_v46';
    $archivo_marca_visible = __DIR__ . '/esquema_verificado_v46.lock';
    $forzar = isset($_GET['forzar_migracion']) && $_GET['forzar_migracion'] === '1';

    // Limpieza de marca previa para forzar la actualización transparente de columnas
    if (file_exists(__DIR__ . '/.esquema_verificado_v45')) @unlink(__DIR__ . '/.esquema_verificado_v45');
    if (file_exists(__DIR__ . '/esquema_verificado_v45.lock')) @unlink(__DIR__ . '/esquema_verificado_v45.lock');

    if (!$forzar && (file_exists($archivo_marca) || file_exists($archivo_marca_visible))) {
        $ya_verificado_estatico = true;
        return; // Ya se validó el esquema: 0 consultas DDL para proteger cuota de InfinityFree
    }

    // INICIALIZACIÓN AUTOMÁTICA SI LA BASE DE DATOS ES NUEVA O ESTÁ VACÍA (HOSTING NUEVO)
    try {
        $check_base = $conn->query("SHOW TABLES LIKE 'usuarios'");
        if (!$check_base || $check_base->num_rows == 0) {
            $sql_file = __DIR__ . '/luz_y_vida_db.sql';
            if (file_exists($sql_file)) {
                @set_time_limit(300);
                $conn->query('SET FOREIGN_KEY_CHECKS = 0;');
                $fp = fopen($sql_file, 'r');
                if ($fp) {
                    $query_actual = '';
                    while (($line = fgets($fp)) !== false) {
                        $line_trimmed = trim($line);
                        if ($line_trimmed === '' || 
                            strpos($line_trimmed, '--') === 0 || 
                            strpos($line_trimmed, '#') === 0 || 
                            (strpos($line_trimmed, '/*') === 0 && strpos($line_trimmed, '*/') !== false)) {
                            continue;
                        }
                        if (strpos($line_trimmed, '/*') === 0) {
                            while (($line_com = fgets($fp)) !== false) {
                                if (strpos(trim($line_com), '*/') !== false) {
                                    break;
                                }
                            }
                            continue;
                        }
                        $query_actual .= $line;
                        if (substr($line_trimmed, -1) === ';') {
                            $conn->query($query_actual);
                            $query_actual = '';
                        }
                    }
                    fclose($fp);
                }
                $conn->query('SET FOREIGN_KEY_CHECKS = 1;');
            }
        }
    } catch (Exception $e) {
        // Continuar con las verificaciones individuales
    }

// MIGRACIÓN AUTOMÁTICA DE LA TABLA 'certificados_medicos' PARA TODOS LOS TIPOS DE CERTIFICADOS
$columnas_a_agregar = array(
    'tipo_certificado' => "VARCHAR(30) DEFAULT 'iess' AFTER id_paciente",
    'hora_emision' => "TIME DEFAULT NULL AFTER fecha_emision",
    'necesita_reposo_familiar' => "TINYINT(1) DEFAULT 0 AFTER fecha_hasta",
    'reposo_familiar_motivo' => "VARCHAR(255) DEFAULT NULL AFTER necesita_reposo_familiar",
    'hora_atencion' => "TIME DEFAULT NULL AFTER reposo_familiar_motivo",
    'hora_salida' => "TIME DEFAULT NULL AFTER hora_atencion",
    'procedimiento' => "VARCHAR(255) DEFAULT NULL AFTER hora_salida",
    'nombre_personal' => "VARCHAR(150) DEFAULT NULL AFTER procedimiento",
    'cedula_personal' => "VARCHAR(20) DEFAULT NULL AFTER nombre_personal",
    'cargo_personal' => "VARCHAR(100) DEFAULT NULL AFTER cedula_personal",
    'parentesco_familiar' => "VARCHAR(50) DEFAULT NULL AFTER cargo_personal",
    'nombre_familiar' => "VARCHAR(150) DEFAULT NULL AFTER parentesco_familiar",
    'cedula_familiar' => "VARCHAR(20) DEFAULT NULL AFTER nombre_familiar",
    'peso_kg' => "DECIMAL(5,2) DEFAULT NULL AFTER cedula_familiar",
    'talla_m' => "DECIMAL(4,2) DEFAULT NULL AFTER peso_kg",
    'dia' => "VARCHAR(50) DEFAULT NULL AFTER hora_salida",
    'documento_firmado_url' => "TEXT DEFAULT NULL AFTER talla_m",
    'tipo_firma' => "VARCHAR(50) DEFAULT NULL AFTER documento_firmado_url",
    'fecha_subida_firma' => "DATETIME DEFAULT NULL AFTER tipo_firma",
    'nombre_archivo_firmado' => "VARCHAR(255) DEFAULT NULL AFTER fecha_subida_firma"
);

foreach ($columnas_a_agregar as $columna => $def) {
    try {
        $check_col = $conn->query("SHOW COLUMNS FROM `certificados_medicos` LIKE '$columna'");
        if ($check_col && $check_col->num_rows == 0) {
            $conn->query("ALTER TABLE `certificados_medicos` ADD COLUMN `$columna` $def");
        }
    } catch (Exception $e) {}
}
// Soporte amplio para concatenación de múltiples diagnósticos CIE-10
try { $conn->query("ALTER TABLE `certificados_medicos` MODIFY COLUMN `diagnostico` TEXT NOT NULL"); } catch (Exception $e) {}
try { $conn->query("UPDATE `certificados_medicos` SET `tipo_certificado` = 'iess' WHERE `tipo_certificado` IS NULL OR `tipo_certificado` = ''"); } catch (Exception $e) {}

// MIGRACIÓN DE TABLA PACIENTES: AÑADIR CAMPO ALERGIA
try {
    $check_col = $conn->query("SHOW COLUMNS FROM `pacientes` LIKE 'alergia'");
    if ($check_col && $check_col->num_rows == 0) $conn->query("ALTER TABLE `pacientes` ADD COLUMN `alergia` TEXT DEFAULT NULL");
} catch (Exception $e) {}

// MIGRACIÓN DE TABLA PACIENTES: PARROQUIA, BARRIO, CEDULA_INCORRECTA Y CAMPOS OPCIONALES NULL
try {
    $check_col = $conn->query("SHOW COLUMNS FROM `pacientes` LIKE 'parroquia'");
    if ($check_col && $check_col->num_rows == 0) $conn->query("ALTER TABLE `pacientes` ADD COLUMN `parroquia` VARCHAR(100) DEFAULT NULL");
    $check_col2 = $conn->query("SHOW COLUMNS FROM `pacientes` LIKE 'barrio_sector'");
    if ($check_col2 && $check_col2->num_rows == 0) $conn->query("ALTER TABLE `pacientes` ADD COLUMN `barrio_sector` VARCHAR(100) DEFAULT NULL");
    $check_col3 = $conn->query("SHOW COLUMNS FROM `pacientes` LIKE 'cedula_incorrecta'");
    if ($check_col3 && $check_col3->num_rows == 0) $conn->query("ALTER TABLE `pacientes` ADD COLUMN `cedula_incorrecta` TINYINT(1) DEFAULT 0");
    $check_col4 = $conn->query("SHOW COLUMNS FROM `pacientes` LIKE 'telefono_domicilio'");
    if ($check_col4 && $check_col4->num_rows == 0) $conn->query("ALTER TABLE `pacientes` ADD COLUMN `telefono_domicilio` VARCHAR(255) DEFAULT NULL");
    $conn->query("ALTER TABLE `pacientes` MODIFY COLUMN `telefono` VARCHAR(255) NULL DEFAULT NULL, MODIFY COLUMN `email` VARCHAR(150) NULL DEFAULT NULL, MODIFY COLUMN `direccion` TEXT NULL DEFAULT NULL, MODIFY COLUMN `empresa` VARCHAR(150) NULL DEFAULT NULL, MODIFY COLUMN `puesto_cargo` VARCHAR(150) NULL DEFAULT NULL");
} catch (Exception $e) {}

// MIGRACIÓN AUTOMÁTICA DE TABLAS DE CATÁLOGO Y PERFIL FISCAL SRI INDEPENDIENTE
try {
    $conn->query("CREATE TABLE IF NOT EXISTS `catalogo_parroquias` (`id_parroquia` INT AUTO_INCREMENT PRIMARY KEY, `nombre` VARCHAR(100) NOT NULL UNIQUE, `fecha_creacion` TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");
    $conn->query("CREATE TABLE IF NOT EXISTS `catalogo_barrios` (`id_barrio` INT AUTO_INCREMENT PRIMARY KEY, `nombre` VARCHAR(100) NOT NULL UNIQUE, `fecha_creacion` TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");
    $conn->query("CREATE TABLE IF NOT EXISTS `pacientes_datos_sri` (`id_sri` INT AUTO_INCREMENT PRIMARY KEY, `id_paciente` INT NOT NULL, `es_tercero` TINYINT(1) DEFAULT 0, `sri_cedula_ruc` VARCHAR(20) NOT NULL, `sri_nombre` VARCHAR(150) NOT NULL, `sri_apellido` VARCHAR(150) DEFAULT '', `sri_direccion_parroquia` VARCHAR(255) NOT NULL, `sri_telefono` VARCHAR(50) DEFAULT NULL, `sri_correo` VARCHAR(150) DEFAULT NULL, `fecha_actualizacion` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, UNIQUE KEY `idx_paciente_sri` (`id_paciente`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");

    // Sembrar valores iniciales por defecto en catalogo_parroquias si está vacía
    $check_p = $conn->query("SELECT id_parroquia FROM `catalogo_parroquias` LIMIT 1");
    if ($check_p && $check_p->num_rows == 0) {
        $parroquias_base = array('MALCHINGUÍ', 'TABACUNDO', 'TOCACHI', 'LA ESPERANZA', 'TUPIGACHI', 'OTRO');
        foreach ($parroquias_base as $p_nom) {
            $conn->query("INSERT IGNORE INTO `catalogo_parroquias` (`nombre`) VALUES ('$p_nom')");
        }
    }

    // Sembrar valores iniciales por defecto en catalogo_barrios si está vacía
    $check_b = $conn->query("SELECT id_barrio FROM `catalogo_barrios` LIMIT 1");
    if ($check_b && $check_b->num_rows == 0) {
        $barrios_base = array(
            '24 DE MAYO', 'GARCIA MORENO', 'IMBABURA', 'LA BUENA ESPERANZA', 
            'LA CONCEPCION', 'PEDRO MONCAYO', 'PICHINCHA', 'QUITO NORTE', 
            'QUITO SUR', 'SAN CARLOS', 'SAN JUAN, STA EULALIA, OYACACHI', 
            'BEATERIO, SANTA MARIANITA', 'EL ROSARIO MALCHINGUI', 
            'MERCED, VENENCIA, HOSPITAL', 'OTRO'
        );
        foreach ($barrios_base as $b_nom) {
            $conn->query("INSERT IGNORE INTO `catalogo_barrios` (`nombre`) VALUES ('$b_nom')");
        }
    }

    // Sincronizar automáticamente cualquier parroquia o barrio histórico ya existente en la tabla pacientes
    $conn->query("INSERT IGNORE INTO `catalogo_parroquias` (`nombre`) 
                  SELECT DISTINCT UPPER(TRIM(`parroquia`)) 
                  FROM `pacientes` 
                  WHERE `parroquia` IS NOT NULL AND TRIM(`parroquia`) != '' AND UPPER(TRIM(`parroquia`)) != 'DATO FALTANTE'");

    $conn->query("INSERT IGNORE INTO `catalogo_barrios` (`nombre`) 
                  SELECT DISTINCT UPPER(TRIM(`barrio_sector`)) 
                  FROM `pacientes` 
                  WHERE `barrio_sector` IS NOT NULL AND TRIM(`barrio_sector`) != '' AND UPPER(TRIM(`barrio_sector`)) != 'DATO FALTANTE'");
} catch (Exception $e) {}

// MIGRACIÓN AUTOMÁTICA: PACIENTE GENÉRICO CONSUMIDOR FINAL / USUARIO FINAL
try {
    $check_cf = $conn->query("SELECT id_paciente FROM `pacientes` WHERE `cedula` = '9999999999999' OR `cedula` = '9999999999' OR `apellidos` LIKE '%CONSUMIDOR%' LIMIT 1");
    if ($check_cf && $check_cf->num_rows == 0) {
        $pass_cf = password_hash('9999999999999cf', PASSWORD_DEFAULT);
        $conn->query("INSERT INTO `pacientes` (`cedula`, `nombres`, `apellidos`, `sexo`, `fecha_nacimiento`, `telefono`, `telefono_domicilio`, `email`, `password`, `password_cambiado`, `direccion`, `parroquia`, `barrio_sector`, `empresa`, `puesto_cargo`, `tipo_sangre`, `alergia`, `consentimiento_datos`, `cedula_incorrecta`) VALUES ('9999999999999', 'FINAL', 'CONSUMIDOR / USUARIO', 'Otro', '2000-01-01', '0000000000', '0000000000', 'consumidorfinal@consultorioluzyvida.ec', '$pass_cf', 1, 'QUITO / S/N', 'MALCHINGUÍ', 'CENTRO', 'Ninguna', 'Particular', 'No Sabe', 'Ninguna', 1, 0)");
    }
} catch (Exception $e) {}

// MIGRACIÓN AUTOMÁTICA DE REGISTRO DE INVENTARIO: NORMALIZACIÓN DE SERVICIOS Y PRODUCTOS
try {
    $conn->query("UPDATE `inventario_items` SET `modulo_tipo` = 'botiquin' WHERE `modulo_tipo` = 'servicios' AND `registro_tipo` = 'producto'");
    $conn->query("UPDATE `inventario_items` SET `registro_tipo` = 'servicio' WHERE `modulo_tipo` IN ('servicios', 'alianza_clinica', 'especialista', 'imagenologia', 'laboratorio', 'paquetes_combos', 'promociones')");
} catch (Exception $e) {}

// MIGRACIÓN AUTOMÁTICA DE TABLA DE CATÁLOGO DE CLASIFICACIONES Y FORMAS FARMACÉUTICAS (TIC)
try {
    $conn->query("CREATE TABLE IF NOT EXISTS `catalogo_clasificaciones` (`id_clasificacion` INT AUTO_INCREMENT PRIMARY KEY, `modulo_tipo` VARCHAR(50) NOT NULL DEFAULT 'botiquin', `nombre` VARCHAR(100) NOT NULL, `fecha_creacion` TIMESTAMP DEFAULT CURRENT_TIMESTAMP, UNIQUE KEY `uk_modulo_nombre` (`modulo_tipo`, `nombre`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");
    $conn->query("INSERT IGNORE INTO `catalogo_clasificaciones` (`modulo_tipo`, `nombre`) SELECT DISTINCT `modulo_tipo`, LOWER(TRIM(`clasificacion`)) FROM `inventario_items` WHERE `clasificacion` IS NOT NULL AND TRIM(`clasificacion`) != ''");
} catch (Exception $e) {}

// MIGRACIÓN AUTOMÁTICA DE TABLA estado_consultorio (HORARIOS PROGRAMADOS POR CALENDARIO)
try {
    $conn->query("CREATE TABLE IF NOT EXISTS `estado_consultorio` (
        `id` INT(11) NOT NULL PRIMARY KEY,
        `esta_abierto` TINYINT(1) NOT NULL DEFAULT 1,
        `hora_apertura_real` VARCHAR(30) DEFAULT '08:00 AM',
        `hora_cierre_real` VARCHAR(30) DEFAULT '18:00 PM',
        `fecha_apertura_programada` DATE DEFAULT NULL,
        `hora_apertura_programada` VARCHAR(30) DEFAULT '08:00',
        `fecha_cierre_programada` DATE DEFAULT NULL,
        `hora_cierre_programada` VARCHAR(30) DEFAULT '18:00 PM',
        `horario_habitual` VARCHAR(255) DEFAULT 'Lunes a Viernes: 08:00 AM - 18:00 PM | Sábados: 09:00 AM - 14:00 PM',
        `horario_especial_activo` TINYINT(1) DEFAULT 0,
        `horario_especial_texto` VARCHAR(255) DEFAULT 'Sábado de 10:00 AM a Domingo 12:00 PM',
        `es_feriado_activo` TINYINT(1) DEFAULT 0,
        `mensaje_feriado` VARCHAR(255) DEFAULT 'Atendiendo con normalidad este feriado',
        `no_atencion_activo` TINYINT(1) DEFAULT 0,
        `mensaje_no_atencion` VARCHAR(255) DEFAULT 'Aviso: Esta semana no habrá atención presencial',
        `fecha_actualizacion` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        `usuario_actualizacion` VARCHAR(100) DEFAULT 'Personal'
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8;");

    $conn->query("INSERT IGNORE INTO `estado_consultorio` (`id`, `esta_abierto`, `hora_apertura_real`, `hora_cierre_real`, `hora_cierre_programada`) VALUES (1, 0, '08:00 AM', '18:00 PM', '18:00 PM');");

    $cols_est = [
        'id_medico' => "INT(11) DEFAULT NULL AFTER hora_cierre_real", 'fecha_apertura_programada' => "DATE DEFAULT NULL AFTER hora_cierre_real",
        'hora_apertura_programada' => "VARCHAR(30) DEFAULT '08:00' AFTER fecha_apertura_programada", 'fecha_cierre_programada' => "DATE DEFAULT NULL AFTER hora_apertura_programada",
        'fecha_apertura_feriado' => "DATE DEFAULT NULL AFTER fecha_cierre_programada", 'hora_apertura_feriado' => "VARCHAR(30) DEFAULT '08:00' AFTER fecha_apertura_feriado",
        'fecha_cierre_feriado' => "DATE DEFAULT NULL AFTER hora_apertura_feriado", 'hora_cierre_feriado' => "VARCHAR(30) DEFAULT '14:00' AFTER fecha_cierre_feriado"
    ];
    foreach ($cols_est as $c_nom => $c_def) {
        $chk = $conn->query("SHOW COLUMNS FROM `estado_consultorio` LIKE '$c_nom'");
        if ($chk && $chk->num_rows == 0) {
            $conn->query("ALTER TABLE `estado_consultorio` ADD COLUMN `$c_nom` $c_def");
        }
    }
    // MIGRACIÓN DISPONIBILIDAD: AÑADIR CAMPO FECHA_FIN PARA HORARIOS CONTINUOS
    $chk_df = $conn->query("SHOW COLUMNS FROM `disponibilidad` LIKE 'fecha_fin'");
    if ($chk_df && $chk_df->num_rows == 0) {
        $conn->query("ALTER TABLE `disponibilidad` ADD COLUMN `fecha_fin` DATE DEFAULT NULL AFTER `fecha_dia`");
    }
    $conn->query("UPDATE `disponibilidad` SET `fecha_fin` = `fecha_dia` WHERE `fecha_fin` IS NULL");
    $chk_hf = $conn->query("SHOW COLUMNS FROM `historial_disponibilidad` LIKE 'fecha_fin'");
    if ($chk_hf && $chk_hf->num_rows == 0) {
        $conn->query("ALTER TABLE `historial_disponibilidad` ADD COLUMN `fecha_fin` DATE DEFAULT NULL AFTER `fecha_dia`");
    }
    // AUTO-CIERRE DE SEGURIDAD: Caducar automáticamente aperturas previas vencidas en fecha
    $conn->query("UPDATE `estado_consultorio` SET `esta_abierto` = 0, `horario_habitual` = 'Lunes a Viernes: 08:00 AM - 18:00 PM | Sábados: 09:00 AM - 14:00 PM', `usuario_actualizacion` = 'Sistema (Auto-cierre por caducidad)' WHERE `id` = 1 AND `esta_abierto` = 1 AND ((`fecha_cierre_programada` IS NOT NULL AND `fecha_cierre_programada` < CURDATE()) OR (`fecha_cierre_programada` IS NULL AND `fecha_apertura_programada` IS NOT NULL AND `fecha_apertura_programada` < CURDATE()))");
} catch (Exception $e) {}

// MIGRACIÓN DE TABLA MEDICOS: AÑADIR CAMPOS PARA HOJA DE VIDA / CURRICULUM
$columnas_medicos_cv = [
    'perfil_profesional' => "TEXT DEFAULT NULL", 'formacion_academica' => "TEXT DEFAULT NULL",
    'experiencia_laboral' => "TEXT DEFAULT NULL", 'areas_enfoque' => "TEXT DEFAULT NULL",
    'horario_atencion' => "VARCHAR(255) DEFAULT NULL", 'idiomas' => "VARCHAR(100) DEFAULT 'Español'"
];

foreach ($columnas_medicos_cv as $col_m => $tipo_m) {
    try {
        $check_m = $conn->query("SHOW COLUMNS FROM `medicos` LIKE '$col_m'");
        if ($check_m && $check_m->num_rows == 0) {
            $conn->query("ALTER TABLE `medicos` ADD COLUMN `$col_m` $tipo_m");
        }
    } catch (Exception $e) {}
}

// GARANTÍA DE MÉDICO TITULAR (DRA. MAYRA NAVARRETE) SI LA TABLA ESTÁ VACÍA
try {
    $chk_med_count = $conn->query("SELECT COUNT(*) as total FROM `medicos`");
    if ($chk_med_count) {
        $row_mc = $chk_med_count->fetch_assoc();
        if (intval($row_mc['total']) === 0) {
            $conn->query("INSERT INTO `medicos` (`id_medico`, `id_usuario`, `nombres`, `apellidos`, `especialidad`, `cedula_profesional`, `telefono`, `correo`, `registro_msp`, `foto`, `estado`) 
                          VALUES (3, 3, 'Mayra Alexandra', 'Navarrete Lema', 'Medicina General', '1716279995', '0987462952', 'consultas@consultorioluzyvida.com', 'Reg.MSP.Libro 47 Folio 161 N472', 'https://lh3.googleusercontent.com/d/1ENHREo1A-9b_2XYnqHir6UGABcLCkH5t', 'activo')");
        }
    }
} catch (Exception $e) {}

// MIGRACIÓN DE TABLA INVENTARIO_ITEMS: CONCENTRACIÓN Y CONTENIDO NETO
try {
    $check_conc = $conn->query("SHOW COLUMNS FROM `inventario_items` LIKE 'concentracion'");
    if ($check_conc && $check_conc->num_rows == 0) {
        $conn->query("ALTER TABLE `inventario_items` ADD COLUMN `concentracion` VARCHAR(100) DEFAULT NULL AFTER `clasificacion`");
    }
    $check_cont = $conn->query("SHOW COLUMNS FROM `inventario_items` LIKE 'contenido_neto'");
    if ($check_cont && $check_cont->num_rows == 0) {
        $conn->query("ALTER TABLE `inventario_items` ADD COLUMN `contenido_neto` VARCHAR(100) DEFAULT NULL AFTER `concentracion`");
    }

    // NORMALIZACIÓN AUTOMÁTICA DE FORMAS FARMACÉUTICAS Y CLASIFICACIONES
    $normClases = [
        'Jarabes' => "'jarabe', 'jarabes'", 'Pastillas' => "'pastilla', 'pastillas', 'tableta', 'tabletas', 'comprimido', 'comprimidos', 'capsula', 'capsulas', 'cápsula', 'cápsulas'",
        'Inyectables' => "'inyectable', 'inyectables', 'ampolla', 'ampollas'", 'Gotas' => "'gota', 'gotas', 'gotero', 'goteros'",
        'Cremas' => "'crema', 'cremas', 'pomada', 'pomadas', 'unguento', 'ungüento'", 'Sueros' => "'suero', 'sueros'",
        'Gasas' => "'gasa', 'gasas', 'algodon', 'algodón'", 'Guantes' => "'guante', 'guantes'", 'Mascarillas' => "'mascarilla', 'mascarillas'",
        'Parches' => "'parche', 'parches'", 'Recipientes' => "'recipiente', 'recipientes', 'frasco', 'frascos'", 'Sondas' => "'sonda', 'sondas'",
        'Sobres' => "'sobre', 'sobres'", 'Fundas' => "'funda', 'fundas'", 'Insumos' => "'insumo', 'insumos'", 'Vacunas' => "'vacuna', 'vacunas'"
    ];
    foreach ($normClases as $nomC => $inList) { $conn->query("UPDATE `inventario_items` SET `clasificacion` = '$nomC' WHERE LOWER(TRIM(`clasificacion`)) IN ($inList)"); }

    // ASIGNACIÓN AUTOMÁTICA DE IMÁGENES TEMÁTICAS A SERVICIOS DEL CONSULTORIO (LOCAL E INFINITYFREE)
    $imgServs = [
        'domicilio' => 'https://cdn-icons-png.flaticon.com/512/2966/2966327.png', 'emergencia' => 'https://cdn-icons-png.flaticon.com/512/2854/2854378.png',
        'noche' => 'https://cdn-icons-png.flaticon.com/512/2854/2854378.png', 'obserba' => 'https://cdn-icons-png.flaticon.com/512/2854/2854378.png',
        'inyeccion' => 'https://cdn-icons-png.flaticon.com/512/2854/2854394.png', 'suero' => 'https://cdn-icons-png.flaticon.com/512/2966/2966480.png',
        'vitaminico' => 'https://cdn-icons-png.flaticon.com/512/2966/2966480.png', 'hidrata' => 'https://cdn-icons-png.flaticon.com/512/2966/2966480.png',
        'sutura' => 'https://cdn-icons-png.flaticon.com/512/2966/2966352.png', 'puntos' => 'https://cdn-icons-png.flaticon.com/512/2966/2966352.png',
        'curacion' => 'https://cdn-icons-png.flaticon.com/512/2966/2966380.png', 'callos' => 'https://cdn-icons-png.flaticon.com/512/2966/2966380.png',
        'oido' => 'https://cdn-icons-png.flaticon.com/512/2854/2854445.png', 'bebe' => 'https://cdn-icons-png.flaticon.com/512/2966/2966440.png',
        'nebuliz' => 'https://cdn-icons-png.flaticon.com/512/2854/2854415.png', 'glucosa' => 'https://cdn-icons-png.flaticon.com/512/2966/2966313.png',
        'orina' => 'https://cdn-icons-png.flaticon.com/512/2966/2966313.png', 'emo' => 'https://cdn-icons-png.flaticon.com/512/2966/2966313.png',
        'masaje' => 'https://cdn-icons-png.flaticon.com/512/2966/2966472.png', 'terapia' => 'https://cdn-icons-png.flaticon.com/512/2966/2966472.png',
        'sangre' => 'https://cdn-icons-png.flaticon.com/512/2966/2966403.png', 'flebotom' => 'https://cdn-icons-png.flaticon.com/512/2966/2966403.png',
        'implante' => 'https://cdn-icons-png.flaticon.com/512/2854/2854366.png', 'signo' => 'https://cdn-icons-png.flaticon.com/512/2966/2966334.png',
        'examen' => 'https://cdn-icons-png.flaticon.com/512/2966/2966334.png', 'dia' => 'https://cdn-icons-png.flaticon.com/512/3014/3014184.png',
        'control' => 'https://cdn-icons-png.flaticon.com/512/3014/3014184.png', 'familiar' => 'https://cdn-icons-png.flaticon.com/512/3014/3014184.png',
        'consultorio' => 'https://cdn-icons-png.flaticon.com/512/3014/3014184.png'
    ];
    foreach ($imgServs as $k => $u) {
        $p = "%$k%";
        $st = $conn->prepare("UPDATE `inventario_items` SET `foto_url` = ? WHERE `modulo_tipo` = 'servicios' AND (`foto_url` IS NULL OR `foto_url` = '' OR `foto_url` LIKE '%default-product%' OR `foto_url` = 'https://cdn-icons-png.flaticon.com/512/3014/3014184.png') AND LOWER(`nombre`) LIKE ?");
        if ($st) { $st->bind_param("ss", $u, $p); $st->execute(); $st->close(); }
    }
} catch (Exception $e) {}

// Sembrar y asegurar existencia permanente de la médica principal (Dra. Mayra)
try {
    // 1. Asegurar usuario 'mayra' en la tabla usuarios (Credenciales: mayra / 123)
    $id_usuario_mayra = 0;
    $chk_u = $conn->query("SELECT `id_usuario` FROM `usuarios` WHERE `usuario` = 'mayra' LIMIT 1");
    if ($chk_u && $chk_u->num_rows > 0) {
        $id_usuario_mayra = intval($chk_u->fetch_assoc()['id_usuario']);
    } else {
        $clave_m = password_hash('123', PASSWORD_BCRYPT);
        $conn->query("INSERT INTO `usuarios` (`usuario`, `clave`, `id_rol`, `consentimiento_datos`) VALUES ('mayra', '$clave_m', 2, 1)");
        $id_usuario_mayra = $conn->insert_id;
    }

    $perfil_def = "Médico General con amplia vocación y trayectoria en atención integral comunitaria, diagnóstico clínico preventivo, control de enfermedades crónicas y seguimiento médico personalizado en el Consultorio Luz y Vida.";
    $form_def = '• Doctora en Medicina General
• Magister en Administración Hospitalaria';
    $exp_def = '• Más de 10 años de experiencia en medicina preventiva y comunitaria
• Clínica La Luz
• Clínica Internacional
• Clínica Alemania
• Clínica Panamericana
• IESS Latacunga
• Dr. Home
• Clínica Santa María
• Auditoria Medica IESS';
    $areas_def = '• Emergencias
• Medicina General
• Pediatría';
    $horario_def = "Lunes a Viernes: 08:30 - 17:00 | Sábados: 09:00 - 13:00";
    $idiomas_def = "Español (Nativo), Inglés (Intermedio)";
    $foto_def = "https://lh3.googleusercontent.com/d/1ENHREo1A-9b_2XYnqHir6UGABcLCkH5t";

    // 2. Verificar existencia en la tabla medicos
    $cond_id_u = $id_usuario_mayra > 0 ? " OR `id_usuario` = $id_usuario_mayra" : "";
    $res_check_mayra = $conn->query("SELECT `id_medico`, `id_usuario` FROM `medicos` WHERE `cedula_profesional` = '1716279995' OR `nombres` LIKE '%Mayra%'$cond_id_u LIMIT 1");

    if ($res_check_mayra && $res_check_mayra->num_rows > 0) {
        $row_m = $res_check_mayra->fetch_assoc();
        $id_m = $row_m['id_medico'];

        // Asegurar vinculación con su usuario y datos principales
        if ($id_usuario_mayra > 0) {
            $conn->query("UPDATE `medicos` SET `id_usuario` = $id_usuario_mayra WHERE `id_medico` = $id_m AND (`id_usuario` IS NULL OR `id_usuario` = 0)");
        }

        // Actualizar foto y datos profesionales si faltan
        $conn->query("UPDATE `medicos` SET 
            `foto` = COALESCE(NULLIF(`foto`, ''), '$foto_def'),
            `nombres` = COALESCE(NULLIF(`nombres`, ''), 'Mayra Alexandra'),
            `apellidos` = COALESCE(NULLIF(`apellidos`, ''), 'Navarrete Lema'),
            `especialidad` = COALESCE(NULLIF(`especialidad`, ''), 'Medicina General')
            WHERE `id_medico` = $id_m");

        // Actualizar hoja de vida si las columnas existen
        try {
            $stmt_seed = $conn->prepare("UPDATE `medicos` SET `perfil_profesional`=?, `formacion_academica`=?, `experiencia_laboral`=?, `areas_enfoque`=?, `horario_atencion`=?, `idiomas`=? WHERE `id_medico`=?");
            if ($stmt_seed) {
                $stmt_seed->bind_param("ssssssi", $perfil_def, $form_def, $exp_def, $areas_def, $horario_def, $idiomas_def, $id_m);
                $stmt_seed->execute();
                $stmt_seed->close();
            }
        } catch (Exception $e) {}
    } else {
        // 3. Si no existe en la tabla medicos, insertarla con campos básicos garantizados
        $id_u_val = $id_usuario_mayra > 0 ? $id_usuario_mayra : 3;
        $conn->query("INSERT INTO `medicos` (`id_usuario`, `nombres`, `apellidos`, `especialidad`, `cedula_profesional`, `telefono`, `correo`, `registro_msp`, `foto`, `consentimiento_datos`) 
                      VALUES ($id_u_val, 'Mayra Alexandra', 'Navarrete Lema', 'Medicina General', '1716279995', '0987462952', 'consultas@consultorioluzyvida.com', 'Reg.MSP.Libro 47 Folio 161 N472', '$foto_def', 1)");
        $id_m_nuevo = $conn->insert_id;

        if ($id_m_nuevo > 0) {
            try {
                $stmt_seed = $conn->prepare("UPDATE `medicos` SET `perfil_profesional`=?, `formacion_academica`=?, `experiencia_laboral`=?, `areas_enfoque`=?, `horario_atencion`=?, `idiomas`=? WHERE `id_medico`=?");
                if ($stmt_seed) {
                    $stmt_seed->bind_param("ssssssi", $perfil_def, $form_def, $exp_def, $areas_def, $horario_def, $idiomas_def, $id_m_nuevo);
                    $stmt_seed->execute();
                    $stmt_seed->close();
                }
            } catch (Exception $e) {}
        }
    }
} catch (Exception $e) {}

// MIGRACIÓN: TABLA INFO_PORTAL (INFORMACIÓN EDITABLE DEL PORTAL DE INICIO)
try {
    $conn->query("CREATE TABLE IF NOT EXISTS `info_portal` (
        `seccion` VARCHAR(50) NOT NULL PRIMARY KEY,
        `titulo` VARCHAR(255) DEFAULT NULL,
        `subtitulo` TEXT DEFAULT NULL,
        `contenido_json` LONGTEXT DEFAULT NULL,
        `fecha_actualizacion` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // Verificar si ya existen registros
    $check_info = $conn->query("SELECT COUNT(*) as total FROM `info_portal`");
    $total_info = ($check_info) ? intval($check_info->fetch_assoc()['total']) : 0;

    if ($total_info === 0) {
        $secciones_default = [
            'sobre_nosotros' => [
                'titulo' => 'Consultorio Médico Luz y Vida',
                'subtitulo' => 'Atención médica de calidad y calidez en Malchinguí. Comprometidos con nuestra comunidad, brindamos servicios con precios justos, solidarios y totalmente accesibles, sin costos elevados.',
                'contenido_json' => json_encode([
                    'mision' => 'Brindar atención médica integral, oportuna y con profunda vocación humana a las familias de Malchinguí. Conscientes de la realidad económica de nuestra comunidad, garantizamos servicios de salud de excelencia a precios justos y solidarios, asegurando que ninguna persona se quede sin atención médica de calidad.',
                    'vision' => 'Consolidarnos como el centro médico más cercano y confiable de la región, reconocido por la calidez de nuestros profesionales, el cuidado de la salud comunitaria y el compromiso social inquebrantable de mantener una medicina digna y al alcance de todos los hogares.',
                    'valores' => "• Precios Justos y Solidarios: Tarifas económicas y accesibles pensadas en el bienestar de las familias de Malchinguí, sin costos elevados.\n• Calidez Humana: Trato familiar, empático, digno y con vocación de servicio para cada paciente.\n• Calidad y Profesionalismo: Médicos capacitados, diagnósticos certeros y estrictas normas de bioseguridad.\n• Compromiso Comunitario: Cuidado constante de la salud física y preventiva de nuestra parroquia."
                ], JSON_UNESCAPED_UNICODE)
            ],
            'instalaciones' => [
                'titulo' => 'Áreas de Atención Médica',
                'subtitulo' => 'Equipamiento tecnológico y espacios diseñados para su comodidad y bioseguridad.',
                'contenido_json' => json_encode([
                    'area1_titulo' => 'Consultorios Clínicos',
                    'area1_desc' => 'Espacios privados equipados para chequeos médicos integrales.',
                    'area1_foto' => '',
                    'area2_titulo' => 'Sala de Signos Vitales',
                    'area2_desc' => 'Área de recepción para control inicial de presión, peso, temperatura y talla.',
                    'area2_foto' => '',
                    'area3_titulo' => 'Sala de Espera Confortable',
                    'area3_desc' => 'Espacio climatizado y con distanciamiento para su espera tranquila.',
                    'area3_foto' => '',
                    'area4_titulo' => 'Sala de Suturas y Emergencias',
                    'area4_desc' => 'Área esterilizada con camilla quirúrgica e instrumental completo para curación de heridas, retiro de puntos, suturas y atención inmediata de urgencias menores.',
                    'area4_foto' => ''
                ], JSON_UNESCAPED_UNICODE)
            ],
            'seguros_convenios' => [
                'titulo' => 'Planes Colectivos y Beneficios',
                'subtitulo' => 'Acceda a tarifas preferenciales y cobertura integral mediante nuestros convenios.',
                'contenido_json' => json_encode([
                    'plan1_titulo' => '🛡️ Seguro Familiar de Salud',
                    'plan1_desc' => 'Un plan diseñado para brindar cobertura médica a todos los miembros del núcleo familiar (padres, hijos y cónyuge). Incluye descuentos especiales en consultas generales, ginecología, pediatría y emisión de certificados oficiales.',
                    'plan2_titulo' => '🏢 Club Salud Empresas',
                    'plan2_desc' => 'Convenios corporativos destinados a la salud de los trabajadores. Brindamos chequeos médicos periódicos obligatorios ocupacionales, emisión de certificados de asistencia laboral y medicina preventiva para empresas locales.'
                ], JSON_UNESCAPED_UNICODE)
            ],
            'aliados_convenios' => [
                'titulo' => 'Alianzas Estratégicas',
                'subtitulo' => 'Colaboramos con marcas de prestigio para garantizar un soporte integral en salud.',
                'contenido_json' => json_encode([
                    'aliado1_titulo' => '🤝 Red de Farmacias Aliadas',
                    'aliado1_desc' => 'Nuestras recetas médicas le garantizan descuentos automáticos en medicamentos en farmacias seleccionadas de Malchinguí.',
                    'aliado2_titulo' => '🕊️ Convenios de Servicios Funerarios',
                    'aliado2_desc' => 'Mantenemos alianzas con empresas de servicios fúnebres de la región para dar asesoría, asistencia y facilidades de financiamiento a familias afiliadas ante imprevistos.'
                ], JSON_UNESCAPED_UNICODE)
            ],
            'tramites_iess' => [
                'titulo' => 'Gestión de Reposo y Validación',
                'subtitulo' => 'Guía rápida para la convalidación de reposos médicos ante el Instituto Ecuatoriano de Seguridad Social.',
                'contenido_json' => json_encode([
                    'iess1_titulo' => '📄 Emisión de Certificados',
                    'iess1_desc' => 'Nuestros médicos están habilitados para la emisión de certificados de reposo médico que cumplen con la normativa del IESS (formato codificado CIE-10).',
                    'iess2_titulo' => '⚙️ Proceso de Validación',
                    'iess2_desc' => 'Recuerde que todo certificado emitido de manera particular debe ser convalidado a través del portal en línea del IESS dentro de los 8 días posteriores a la culminación del reposo para justificar su ausencia laboral.'
                ], JSON_UNESCAPED_UNICODE)
            ],
            'direccion_horarios' => [
                'titulo' => '¿Dónde encontrarnos?',
                'subtitulo' => 'Ubicados en un sector de fácil acceso y estacionamiento en Malchinguí.',
                'contenido_json' => json_encode([
                    'direccion' => 'Calle Quito Sur casa Don Mateo Navarrete, al lado de la lubricadora Tigretón. Malchinguí, Pichincha, Ecuador.',
                    'horarios' => "Lunes a Viernes: 08:00 AM - 18:00 PM\nSábados: 09:00 AM - 14:00 PM",
                    'google_maps_url' => 'https://maps.app.goo.gl/EbEc8goZPmsr9uEfA',
                    'telefono_contacto' => '0991234567'
                ], JSON_UNESCAPED_UNICODE)
            ],
            'paginas_aliadas' => [
                'titulo' => 'Páginas y Portales Aliados',
                'subtitulo' => 'Acceda a los portales oficiales de nuestros aliados estratégicos e instituciones de salud.',
                'contenido_json' => json_encode([
                    'aliado1_nombre' => 'Ministerio de Salud Pública (MSP)',
                    'aliado1_desc' => 'Normativa sanitaria oficial del Ecuador, campañas de vacunación y registros profesionales.',
                    'aliado1_url' => 'https://www.salud.gob.ec',
                    'aliado1_categoria' => 'Entidad Oficial',
                    'aliado2_nombre' => 'Instituto Ecuatoriano de Seguridad Social (IESS)',
                    'aliado2_desc' => 'Portal de trámites en línea, validación de certificados médicos y citas de derivación.',
                    'aliado2_url' => 'https://www.iess.gob.ec',
                    'aliado2_categoria' => 'Seguridad Social',
                    'aliado3_nombre' => 'Agencia ACESS Ecuador',
                    'aliado3_desc' => 'Aseguramiento de la calidad de los servicios de salud y habilitación técnica.',
                    'aliado3_url' => 'https://www.calidadsalud.gob.ec',
                    'aliado3_categoria' => 'Regulación Médica',
                    'aliado4_nombre' => 'Red de Farmacias y Botiquines Malchinguí',
                    'aliado4_desc' => 'Red de farmacias locales con descuentos preferenciales en medicamentos con receta médica.',
                    'aliado4_url' => 'https://maps.google.com/?q=Farmacia+Malchingui',
                    'aliado4_categoria' => 'Convenio Local'
                ], JSON_UNESCAPED_UNICODE)
            ],
            'pie_pagina' => [
                'titulo' => 'Christian Morales',
                'subtitulo' => 'TIC 2026',
                'contenido_json' => json_encode([
                    'creador_nombre' => 'Christian Morales',
                    'creador_cargo' => 'TIC 2026',
                    'creador_foto' => 'assets/images/creador_morales.png',
                    'texto_superior' => 'SISTEMA CREADO POR:',
                    'texto_copyright' => '© 2026 Consultorio Médico Luz y Vida. Todos los derechos reservados.',
                    'total_pacientes' => 0,
                    'participacion_acumulada' => 0
                ], JSON_UNESCAPED_UNICODE)
            ],
            'encabezado' => [
                'titulo' => 'LUZ Y VIDA',
                'subtitulo' => 'CONSULTORIO MÉDICO',
                'contenido_json' => json_encode([
                    'logo_url' => 'assets/logo.png',
                    'ubicacion' => 'Malchinguí, Ecuador',
                    'etiqueta_badge' => 'PORTAL DE SALUD',
                    'nombre_centro' => 'Consultorio Médico Luz Y Vida',
                    'subtitulo_centro' => 'MALCHINGUÍ'
                ], JSON_UNESCAPED_UNICODE)
            ],
            'contacto_redes' => [
                'titulo' => 'Canales de Contacto y Redes Oficiales',
                'subtitulo' => 'Comunícate directamente con nuestro consultorio a través de nuestros canales oficiales.',
                'contenido_json' => json_encode([
                    'celular' => '0986266458',
                    'whatsapp_url' => 'https://wa.me/593986266458',
                    'telefono_fijo' => '0991234567',
                    'correo' => 'consultorioluzyvida@gmail.com',
                    'facebook_url' => 'https://facebook.com',
                    'instagram_url' => 'https://instagram.com',
                    'google_maps_url' => 'https://maps.app.goo.gl/EbEc8goZPmsr9uEfA'
                ], JSON_UNESCAPED_UNICODE)
            ]
        ];

        $stmt_ins_info = $conn->prepare("INSERT INTO `info_portal` (`seccion`, `titulo`, `subtitulo`, `contenido_json`) VALUES (?, ?, ?, ?)");
        if ($stmt_ins_info) {
            foreach ($secciones_default as $sec => $datos_sec) {
                $stmt_ins_info->bind_param("ssss", $sec, $datos_sec['titulo'], $datos_sec['subtitulo'], $datos_sec['contenido_json']);
                $stmt_ins_info->execute();
            }
            $stmt_ins_info->close();
        }
    } else {
        // Verificar si existe la sección 'paginas_aliadas' cuando la tabla ya tenía otros registros
        $chk_aliadas = $conn->query("SELECT `seccion` FROM `info_portal` WHERE `seccion` = 'paginas_aliadas'");
        if ($chk_aliadas && $chk_aliadas->num_rows == 0) {
            $sec_a = 'paginas_aliadas';
            $tit_a = 'Páginas y Portales Aliados';
            $sub_a = 'Acceda a los portales oficiales de nuestros aliados estratégicos e instituciones de salud.';
            $json_a = json_encode([
                'aliado1_nombre' => 'Ministerio de Salud Pública (MSP)',
                'aliado1_desc' => 'Normativa sanitaria oficial del Ecuador, campañas de vacunación y registros profesionales.',
                'aliado1_url' => 'https://www.salud.gob.ec',
                'aliado1_categoria' => 'Entidad Oficial',
                'aliado2_nombre' => 'Instituto Ecuatoriano de Seguridad Social (IESS)',
                'aliado2_desc' => 'Portal de trámites en línea, validación de certificados médicos y citas de derivación.',
                'aliado2_url' => 'https://www.iess.gob.ec',
                'aliado2_categoria' => 'Seguridad Social',
                'aliado3_nombre' => 'Agencia ACESS Ecuador',
                'aliado3_desc' => 'Aseguramiento de la calidad de los servicios de salud y habilitación técnica.',
                'aliado3_url' => 'https://www.calidadsalud.gob.ec',
                'aliado3_categoria' => 'Regulación Médica',
                'aliado4_nombre' => 'Red de Farmacias y Botiquines Malchinguí',
                'aliado4_desc' => 'Red de farmacias locales con descuentos preferenciales en medicamentos con receta médica.',
                'aliado4_url' => 'https://maps.google.com/?q=Farmacia+Malchingui',
                'aliado4_categoria' => 'Convenio Local'
            ], JSON_UNESCAPED_UNICODE);

            $ins_aliadas = $conn->prepare("INSERT INTO `info_portal` (`seccion`, `titulo`, `subtitulo`, `contenido_json`) VALUES (?, ?, ?, ?)");
            if ($ins_aliadas) {
                $ins_aliadas->bind_param("ssss", $sec_a, $tit_a, $sub_a, $json_a);
                $ins_aliadas->execute();
                $ins_aliadas->close();
            }
        }

        // Verificar si existe la sección 'pie_pagina' cuando la tabla ya tenía otros registros
        $chk_pie = $conn->query("SELECT `seccion`, `contenido_json` FROM `info_portal` WHERE `seccion` = 'pie_pagina'");
        if ($chk_pie && $chk_pie->num_rows == 0) {
            $sec_p = 'pie_pagina';
            $tit_p = 'Christian Morales';
            $sub_p = 'TIC 2026';
            $json_p = json_encode([
                'creador_nombre' => 'Christian Morales',
                'creador_cargo' => 'TIC 2026',
                'creador_foto' => 'assets/images/creador_morales.png',
                'texto_superior' => 'SISTEMA CREADO POR:',
                'texto_copyright' => '© 2026 Consultorio Médico Luz y Vida. Todos los derechos reservados.',
                'total_pacientes' => 0,
                'participacion_acumulada' => 0
            ], JSON_UNESCAPED_UNICODE);

            $ins_pie = $conn->prepare("INSERT INTO `info_portal` (`seccion`, `titulo`, `subtitulo`, `contenido_json`) VALUES (?, ?, ?, ?)");
            if ($ins_pie) {
                $ins_pie->bind_param("ssss", $sec_p, $tit_p, $sub_p, $json_p);
                $ins_pie->execute();
                $ins_pie->close();
            }
        }

        // Verificar si existe la sección 'encabezado'
        $chk_enc = $conn->query("SELECT `seccion` FROM `info_portal` WHERE `seccion` = 'encabezado'");
        if ($chk_enc && $chk_enc->num_rows == 0) {
            $sec_e = 'encabezado';
            $tit_e = 'LUZ Y VIDA';
            $sub_e = 'CONSULTORIO MÉDICO';
            $json_e = json_encode([
                'logo_url' => 'assets/logo.png',
                'ubicacion' => 'Malchinguí, Ecuador',
                'etiqueta_badge' => 'PORTAL DE SALUD',
                'nombre_centro' => 'Consultorio Médico Luz Y Vida',
                'subtitulo_centro' => 'MALCHINGUÍ'
            ], JSON_UNESCAPED_UNICODE);

            $ins_enc = $conn->prepare("INSERT INTO `info_portal` (`seccion`, `titulo`, `subtitulo`, `contenido_json`) VALUES (?, ?, ?, ?)");
            if ($ins_enc) {
                $ins_enc->bind_param("ssss", $sec_e, $tit_e, $sub_e, $json_e);
                $ins_enc->execute();
                $ins_enc->close();
            }
        }

        // Verificar si existe la sección 'contacto_redes'
        $chk_redes = $conn->query("SELECT `seccion` FROM `info_portal` WHERE `seccion` = 'contacto_redes'");
        if ($chk_redes && $chk_redes->num_rows == 0) {
            $sec_cr = 'contacto_redes';
            $tit_cr = 'Canales de Contacto y Redes Oficiales';
            $sub_cr = 'Comunícate directamente con nuestro consultorio a través de nuestros canales oficiales.';
            $json_cr = json_encode([
                'celular' => '0986266458',
                'whatsapp_url' => 'https://wa.me/593986266458',
                'telefono_fijo' => '0991234567',
                'correo' => 'consultorioluzyvida@gmail.com',
                'facebook_url' => 'https://facebook.com',
                'instagram_url' => 'https://instagram.com',
                'google_maps_url' => 'https://maps.app.goo.gl/EbEc8goZPmsr9uEfA'
            ], JSON_UNESCAPED_UNICODE);

            $ins_redes = $conn->prepare("INSERT INTO `info_portal` (`seccion`, `titulo`, `subtitulo`, `contenido_json`) VALUES (?, ?, ?, ?)");
            if ($ins_redes) {
                $ins_redes->bind_param("ssss", $sec_cr, $tit_cr, $sub_cr, $json_cr);
                $ins_redes->execute();
                $ins_redes->close();
            }
        }

        // Actualización v38: Mensaje empático sobre precios justos, accesibles y realidad económica en Malchinguí
        $chk_sn = $conn->query("SELECT `subtitulo` FROM `info_portal` WHERE `seccion` = 'sobre_nosotros'");
        if ($chk_sn && $row_sn = $chk_sn->fetch_assoc()) {
            if (strpos($row_sn['subtitulo'], 'tecnología de punta') !== false || strpos($row_sn['subtitulo'], 'elevados') === false) {
                $sub_sn_n = 'Atención médica de calidad y calidez en Malchinguí. Comprometidos con nuestra comunidad, brindamos servicios con precios justos, solidarios y totalmente accesibles, sin costos elevados.';
                $json_sn_n = json_encode([
                    'mision' => 'Brindar atención médica integral, oportuna y con profunda vocación humana a las familias de Malchinguí. Conscientes de la realidad económica de nuestra comunidad, garantizamos servicios de salud de excelencia a precios justos y solidarios, asegurando que ninguna persona se quede sin atención médica de calidad.',
                    'vision' => 'Consolidarnos como el centro médico más cercano y confiable de la región, reconocido por la calidez de nuestros profesionales, el cuidado de la salud comunitaria y el compromiso social inquebrantable de mantener una medicina digna y al alcance de todos los hogares.',
                    'valores' => "• Precios Justos y Solidarios: Tarifas económicas y accesibles pensadas en el bienestar de las familias de Malchinguí, sin costos elevados.\n• Calidez Humana: Trato familiar, empático, digno y con vocación de servicio para cada paciente.\n• Calidad y Profesionalismo: Médicos capacitados, diagnósticos certeros y estrictas normas de bioseguridad.\n• Compromiso Comunitario: Cuidado constante de la salud física y preventiva de nuestra parroquia."
                ], JSON_UNESCAPED_UNICODE);
                $stmt_up_sn = $conn->prepare("UPDATE `info_portal` SET `subtitulo` = ?, `contenido_json` = ? WHERE `seccion` = 'sobre_nosotros'");
                if ($stmt_up_sn) {
                    $stmt_up_sn->bind_param("ss", $sub_sn_n, $json_sn_n);
                    $stmt_up_sn->execute();
                    $stmt_up_sn->close();
                }
            }
        }

        // Actualización v39: Galería de Áreas e Instalaciones con Sala de Suturas y Emergencias
        $chk_inst = $conn->query("SELECT `contenido_json` FROM `info_portal` WHERE `seccion` = 'instalaciones'");
        if ($chk_inst && $row_inst = $chk_inst->fetch_assoc()) {
            $cont_inst = json_decode($row_inst['contenido_json'], true) ?: [];
            if (empty($cont_inst['area4_titulo'])) {
                $cont_inst['area1_foto'] = $cont_inst['area1_foto'] ?? '';
                $cont_inst['area2_foto'] = $cont_inst['area2_foto'] ?? '';
                $cont_inst['area3_foto'] = $cont_inst['area3_foto'] ?? '';
                $cont_inst['area4_titulo'] = 'Sala de Suturas y Emergencias';
                $cont_inst['area4_desc'] = 'Área esterilizada con camilla quirúrgica e instrumental completo para curación de heridas, retiro de puntos, suturas y atención inmediata de urgencias menores.';
                $cont_inst['area4_foto'] = '';
                $json_inst = json_encode($cont_inst, JSON_UNESCAPED_UNICODE);
                $up_inst = $conn->prepare("UPDATE `info_portal` SET `contenido_json` = ? WHERE `seccion` = 'instalaciones'");
                if ($up_inst) {
                    $up_inst->bind_param("s", $json_inst);
                    $up_inst->execute();
                    $up_inst->close();
                }
            }
        }
    }
} catch (Exception $e) {}

// MIGRACIONES COMPLEMENTARIAS: TABLA PACIENTES
try {
    $c = $conn->query("SHOW COLUMNS FROM `pacientes` LIKE 'consentimiento_datos'");
    if ($c && $c->num_rows == 0) $conn->query("ALTER TABLE `pacientes` ADD COLUMN `consentimiento_datos` TINYINT(1) DEFAULT 0");
    $c = $conn->query("SHOW COLUMNS FROM `pacientes` LIKE 'sexo'");
    if ($c && $c->num_rows == 0) $conn->query("ALTER TABLE `pacientes` ADD COLUMN `sexo` VARCHAR(20) DEFAULT NULL AFTER `apellidos`");
    $c = $conn->query("SHOW COLUMNS FROM `pacientes` LIKE 'tipo_sangre'");
    if ($c && $c->num_rows == 0) $conn->query("ALTER TABLE `pacientes` ADD COLUMN `tipo_sangre` VARCHAR(10) DEFAULT NULL AFTER `alergia`");
    $res_index = $conn->query("SHOW INDEX FROM `pacientes` WHERE Key_name = 'email'");
    if ($res_index && $res_index->num_rows > 0) $conn->query("ALTER TABLE `pacientes` DROP INDEX `email`");
    $conn->query("ALTER TABLE `pacientes` MODIFY COLUMN `telefono` VARCHAR(255) NULL DEFAULT NULL, MODIFY COLUMN `fecha_nacimiento` DATE NULL DEFAULT NULL, MODIFY COLUMN `direccion` TEXT NULL DEFAULT NULL, MODIFY COLUMN `email` VARCHAR(100) NULL DEFAULT NULL, MODIFY COLUMN `parroquia` VARCHAR(100) NULL DEFAULT NULL, MODIFY COLUMN `barrio_sector` VARCHAR(100) NULL DEFAULT NULL, MODIFY COLUMN `foto` TEXT NULL DEFAULT NULL");
    $idx_check = $conn->query("SHOW INDEX FROM `pacientes` WHERE Key_name = 'idx_pacientes_apellidos_nombres'");
    if ($idx_check && $idx_check->num_rows == 0) $conn->query("ALTER TABLE `pacientes` ADD INDEX `idx_pacientes_apellidos_nombres` (`apellidos`(50), `nombres`(50))");
    $c = $conn->query("SHOW COLUMNS FROM `pacientes` LIKE 'password'");
    if ($c && $c->num_rows == 0) $conn->query("ALTER TABLE `pacientes` ADD COLUMN `password` VARCHAR(255) DEFAULT NULL AFTER `email`");
    $c = $conn->query("SHOW COLUMNS FROM `pacientes` LIKE 'password_cambiado'");
    if ($c && $c->num_rows == 0) $conn->query("ALTER TABLE `pacientes` ADD COLUMN `password_cambiado` TINYINT(1) DEFAULT 1 AFTER `password`");
} catch (Exception $e) {}

// MIGRACIONES COMPLEMENTARIAS: CONSENTIMIENTO DATOS MÉDICOS Y USUARIOS
try {
    $c = $conn->query("SHOW COLUMNS FROM `medicos` LIKE 'consentimiento_datos'");
    if ($c && $c->num_rows == 0) $conn->query("ALTER TABLE `medicos` ADD COLUMN `consentimiento_datos` TINYINT(1) DEFAULT 0");
    $c = $conn->query("SHOW COLUMNS FROM `usuarios` LIKE 'consentimiento_datos'");
    if ($c && $c->num_rows == 0) $conn->query("ALTER TABLE `usuarios` ADD COLUMN `consentimiento_datos` TINYINT(1) DEFAULT 0");
} catch (Exception $e) {}

// MIGRACIÓN DE TABLA CONTADOR_VISITAS
try {
    $sql_visitas = "CREATE TABLE IF NOT EXISTS `contador_visitas` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `cantidad` INT NOT NULL DEFAULT 0
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;";
    $conn->query($sql_visitas);

    // Insertar fila inicial si no hay ninguna
    $check_visitas = $conn->query("SELECT id FROM `contador_visitas` LIMIT 1");
    if ($check_visitas && $check_visitas->num_rows == 0) {
        $conn->query("INSERT INTO `contador_visitas` (cantidad) VALUES (0)");
    }
} catch (Exception $e) {
    // Ignorar excepciones
}

// MIGRACIÓN DE TABLA REGISTRO_VISITAS_GEO (MAPA DE CONEXIONES Y UBICACIONES REALES)
try {
    $conn->query("CREATE TABLE IF NOT EXISTS `registro_visitas_geo` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `ciudad` VARCHAR(100) NOT NULL,
        `pais` VARCHAR(100) NOT NULL,
        `codigo_pais` VARCHAR(5) DEFAULT 'EC',
        `latitud` DECIMAL(10, 6) NOT NULL,
        `longitud` DECIMAL(10, 6) NOT NULL,
        `visitas` INT DEFAULT 1,
        `ultima_conexion` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY `idx_ciudad_pais` (`ciudad`, `pais`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");

    // Auto-migración única: Reiniciar contadores a cero y vaciar datos simulados
    $conn->query("CREATE TABLE IF NOT EXISTS `configuracion_sistema` (
        `clave` VARCHAR(50) PRIMARY KEY,
        `valor` TEXT,
        `fecha_modificacion` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");

    $res_mig = $conn->query("SELECT `valor` FROM `configuracion_sistema` WHERE `clave` = 'reset_contadores_visitas_reales'");
    if (!$res_mig || $res_mig->num_rows === 0) {
        $conn->query("UPDATE `contador_visitas` SET `cantidad` = 0");
        $conn->query("TRUNCATE TABLE `registro_visitas_geo`");
        $conn->query("INSERT INTO `configuracion_sistema` (`clave`, `valor`) VALUES ('reset_contadores_visitas_reales', 'completado') ON DUPLICATE KEY UPDATE `valor` = 'completado'");
    }
} catch (Exception $e) {}

// MIGRACIÓN DE TABLA CITAS_TEMPORALES_TIC (REGISTRO ASISTIDO RÁPIDO PARA PERSONAL TIC)
try {
    $conn->query("CREATE TABLE IF NOT EXISTS `citas_temporales_tic` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `nombre_paciente` VARCHAR(150) NOT NULL,
        `telefono` VARCHAR(30) DEFAULT NULL,
        `id_medico` INT NOT NULL,
        `fecha_cita` DATE NOT NULL,
        `hora_cita` VARCHAR(10) NOT NULL,
        `motivo` TEXT DEFAULT NULL,
        `estado` VARCHAR(20) DEFAULT 'Pendiente',
        `registrado_por` VARCHAR(50) DEFAULT 'TIC',
        `fecha_creacion` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        KEY `idx_temp_medico` (`id_medico`),
        KEY `idx_temp_fecha` (`fecha_cita`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
} catch (Exception $e) {}

// MIGRACIÓN DE EVENTOS, CAPACITACIONES E INSCRIPCIONES
@include_once __DIR__ . '/migraciones_eventos.php';
if (function_exists('verificarMigracionesEventos')) {
    verificarMigracionesEventos($conn);
}

// MIGRACIÓN DE TABLA AVISOS
try {
    $sql_avisos = "CREATE TABLE IF NOT EXISTS `avisos` (
        `id_aviso` INT AUTO_INCREMENT PRIMARY KEY,
        `titulo` VARCHAR(255) NOT NULL,
        `contenido` TEXT NOT NULL,
        `imagen_url` TEXT DEFAULT NULL,
        `activo` TINYINT(1) NOT NULL DEFAULT 1,
        `fecha_registro` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;";
    $conn->query($sql_avisos);
    $conn->query("ALTER TABLE `avisos` MODIFY COLUMN `imagen_url` TEXT DEFAULT NULL");
} catch (Exception $e) {
    // Ignorar excepciones
}

// MIGRACIÓN: Ampliar columna foto en pacientes a TEXT para soporte seguro de URLs Google Drive
try {
    $conn->query("ALTER TABLE `pacientes` MODIFY COLUMN `foto` TEXT DEFAULT NULL");
} catch (Exception $e) {}

// MIGRACIÓN DE TABLAS DE EXÁMENES Y VACUNAS
try {
    $sql_examenes = "CREATE TABLE IF NOT EXISTS `examenes_paciente` (
      `id_examen` INT AUTO_INCREMENT PRIMARY KEY,
      `id_paciente` INT NOT NULL,
      `id_medico` INT NOT NULL,
      `tipo_examen` VARCHAR(30) NOT NULL, -- 'emo', 'glucosa', 'laboratorio'
      `fecha_examen` DATE NOT NULL,
      `resultado` TEXT NOT NULL,
      `observaciones` TEXT DEFAULT NULL,
      `archivo_adjunto` VARCHAR(255) DEFAULT NULL,
      `fecha_registro` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      FOREIGN KEY (`id_paciente`) REFERENCES `pacientes` (`id_paciente`) ON DELETE CASCADE ON UPDATE CASCADE,
      FOREIGN KEY (`id_medico`) REFERENCES `medicos` (`id_medico`) ON DELETE CASCADE ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;";
    $conn->query($sql_examenes);

    $sql_vacunas = "CREATE TABLE IF NOT EXISTS `vacunas_paciente` (
      `id_vacuna` INT AUTO_INCREMENT PRIMARY KEY,
      `id_paciente` INT NOT NULL,
      `id_medico` INT NOT NULL,
      `nombre_vacuna` VARCHAR(100) NOT NULL,
      `dosis` VARCHAR(50) NOT NULL, -- e.g., '1era Dosis', '2da Dosis', 'Refuerzo', 'Única'
      `fecha_aplicacion` DATE NOT NULL,
      `lote` VARCHAR(50) DEFAULT NULL,
      `observaciones` TEXT DEFAULT NULL,
      `fecha_registro` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      FOREIGN KEY (`id_paciente`) REFERENCES `pacientes` (`id_paciente`) ON DELETE CASCADE ON UPDATE CASCADE,
      FOREIGN KEY (`id_medico`) REFERENCES `medicos` (`id_medico`) ON DELETE CASCADE ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;";
    $conn->query($sql_vacunas);

    if (!file_exists(__DIR__ . '/archivos_examenes')) {
        @mkdir(__DIR__ . '/archivos_examenes', 0777, true);
    }
} catch (Exception $e) {
    // Ignorar excepciones
}

try {
// MIGRACIÓN DE TABLAS DE INVENTARIO Y LISTADOS DE PRECIOS (NUEVO MÓDULO)
    // 1. Catálogo de Ítems (Productos y Servicios)
    $sql_inv_items = "CREATE TABLE IF NOT EXISTS `inventario_items` (
      `id_item` INT AUTO_INCREMENT PRIMARY KEY,
      `modulo_tipo` VARCHAR(50) NOT NULL,
      `registro_tipo` ENUM('producto', 'servicio') NOT NULL DEFAULT 'producto',
      `nombre` VARCHAR(150) NOT NULL,
      `casa_comercial` VARCHAR(100) DEFAULT NULL,
      `clasificacion` VARCHAR(50) DEFAULT NULL, -- ej. pastillas, frascos, ampollas, jeringas, etc.
      `codigo_barras_qr` VARCHAR(100) UNIQUE DEFAULT NULL,
      `precio_cliente` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
      `precio_mayorista` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
      `margen_ganancia` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
      `precio_unidad` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
      `precio_min_3_unidades` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
      `promociones_info` TEXT DEFAULT NULL,
      `control_medida` ENUM('unidad', 'cantidad') NOT NULL DEFAULT 'unidad',
      `unidades_por_caja` INT NOT NULL DEFAULT 1,
      `stock_minimo` INT NOT NULL DEFAULT 5,
      `foto_url` VARCHAR(255) DEFAULT NULL,
      `estado_activo` TINYINT(1) DEFAULT 1,
      `fecha_creacion` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;";
    $conn->query($sql_inv_items);

    // MIGRACIÓN DE MODULO_TIPO A VARCHAR(50) PARA PERMITIR PROMOCIONES, PAQUETES/COMBOS Y NUEVOS MÓDULOS
    try {
        $conn->query("ALTER TABLE `inventario_items` MODIFY COLUMN `modulo_tipo` VARCHAR(50) NOT NULL");
    } catch (Exception $e) {}

    // MIGRACIÓN: ASEGURAR QUE FOTO_URL SOPORTE ENLACES LARGOS DE GOOGLE DRIVE O CDN
    try {
        $conn->query("ALTER TABLE `inventario_items` MODIFY COLUMN `foto_url` TEXT DEFAULT NULL");
    } catch (Exception $e) {}

    // MIGRACIONES DE COLUMNAS ADICIONALES PARA INVENTARIO
    try {
        $check_col = $conn->query("SHOW COLUMNS FROM `inventario_items` LIKE 'margen_ganancia'");
        if ($check_col && $check_col->num_rows == 0) {
            $conn->query("ALTER TABLE `inventario_items` ADD COLUMN `margen_ganancia` DECIMAL(5,2) DEFAULT 0.00 AFTER precio_mayorista");
        }
    } catch (Exception $e) {}

    try {
        $c1 = $conn->query("SHOW COLUMNS FROM `inventario_items` LIKE 'tipo_margen'");
        if ($c1 && $c1->num_rows == 0) $conn->query("ALTER TABLE `inventario_items` ADD COLUMN `tipo_margen` VARCHAR(20) DEFAULT 'porcentaje' AFTER `margen_ganancia`");
        $conn->query("UPDATE `inventario_items` SET `tipo_margen` = 'dolares' WHERE (`clasificacion` LIKE '%inyectable%' OR `clasificacion` LIKE '%ampolla%') AND (`tipo_margen` IS NULL OR `tipo_margen` = '' OR `tipo_margen` = 'porcentaje')");

        $c2 = $conn->query("SHOW COLUMNS FROM `inventario_items` LIKE 'unidades_por_caja'");
        if ($c2 && $c2->num_rows == 0) $conn->query("ALTER TABLE `inventario_items` ADD COLUMN `unidades_por_caja` INT DEFAULT 1 AFTER control_medida");

        $c3 = $conn->query("SHOW COLUMNS FROM `inventario_items` LIKE 'especificacion'");
        if ($c3 && $c3->num_rows == 0) $conn->query("ALTER TABLE `inventario_items` ADD COLUMN `especificacion` TEXT DEFAULT NULL AFTER promociones_info");

        $c4 = $conn->query("SHOW COLUMNS FROM `inventario_items` LIKE 'items_combo_json'");
        if ($c4 && $c4->num_rows == 0) $conn->query("ALTER TABLE `inventario_items` ADD COLUMN `items_combo_json` LONGTEXT DEFAULT NULL AFTER especificacion");
    } catch (Exception $e) {}

    try {
        $sql_inv_combos = "CREATE TABLE IF NOT EXISTS `inventario_combo_items` (
          `id_combo_item` INT AUTO_INCREMENT PRIMARY KEY,
          `id_combo` INT NOT NULL,
          `id_item_hijo` INT NOT NULL,
          `cantidad` INT NOT NULL DEFAULT 1,
          `precio_unitario` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
          FOREIGN KEY (`id_combo`) REFERENCES `inventario_items`(`id_item`) ON DELETE CASCADE ON UPDATE CASCADE,
          FOREIGN KEY (`id_item_hijo`) REFERENCES `inventario_items`(`id_item`) ON DELETE CASCADE ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;";
        $conn->query($sql_inv_combos);
    } catch (Exception $e) {}

    // MIGRACIÓN DE TABLAS USUARIOS Y PACIENTES: RECONOCIMIENTO FACIAL BIOMÉTRICO (CÁMARA WEB / DISPOSITIVO)
    try {
        $cols_facial = [
            'foto_rostro' => "MEDIUMTEXT DEFAULT NULL",
            'biometria_facial_activa' => "TINYINT(1) DEFAULT 0",
            'fecha_registro_facial' => "DATETIME DEFAULT NULL"
        ];
        foreach ($cols_facial as $col => $def) {
            $check_u = $conn->query("SHOW COLUMNS FROM `usuarios` LIKE '$col'");
            if ($check_u && $check_u->num_rows == 0) {
                $conn->query("ALTER TABLE `usuarios` ADD COLUMN `$col` $def");
            }
            $check_p = $conn->query("SHOW COLUMNS FROM `pacientes` LIKE '$col'");
            if ($check_p && $check_p->num_rows == 0) {
                $conn->query("ALTER TABLE `pacientes` ADD COLUMN `$col` $def");
            }
        }
    } catch (Throwable $e) {}

    // MIGRACIÓN DE TABLAS USUARIOS Y PACIENTES: HUELLA DACTILAR BIOMÉTRICA (WEBAUTHN / SENSOR DE HUELLA)
    try {
        $cols_huella = [
            'credencial_huella' => "TEXT DEFAULT NULL",
            'biometria_huella_activa' => "TINYINT(1) DEFAULT 0",
            'fecha_registro_huella' => "DATETIME DEFAULT NULL"
        ];
        foreach ($cols_huella as $col => $def) {
            $check_u = $conn->query("SHOW COLUMNS FROM `usuarios` LIKE '$col'");
            if ($check_u && $check_u->num_rows == 0) {
                $conn->query("ALTER TABLE `usuarios` ADD COLUMN `$col` $def");
            }
            $check_p = $conn->query("SHOW COLUMNS FROM `pacientes` LIKE '$col'");
            if ($check_p && $check_p->num_rows == 0) {
                $conn->query("ALTER TABLE `pacientes` ADD COLUMN `$col` $def");
            }
        }
    } catch (Throwable $e) {}

    // MIGRACIÓN DE TABLA CAJA_RECAUDACIONES: REGISTRO Y EMISIONES SRI
    $cols_sri = array(
        'registro_sri' => "TINYINT(1) DEFAULT 0",
        'sri_cedula_ruc' => "VARCHAR(20) DEFAULT NULL",
        'sri_nombre' => "VARCHAR(100) DEFAULT NULL",
        'sri_apellido' => "VARCHAR(100) DEFAULT NULL",
        'sri_direccion_parroquia' => "VARCHAR(255) DEFAULT NULL",
        'sri_telefono' => "VARCHAR(20) DEFAULT NULL",
        'sri_correo' => "VARCHAR(100) DEFAULT NULL",
        'sri_estado_registro' => "VARCHAR(50) DEFAULT 'Pendiente de registrar'",
        'sri_fecha_registro' => "DATETIME DEFAULT NULL",
        'sri_numero_factura' => "VARCHAR(50) DEFAULT NULL",
        'sri_registrado_por' => "VARCHAR(100) DEFAULT NULL"
    );

    foreach ($cols_sri as $col => $def) {
        try {
            $check_col = $conn->query("SHOW COLUMNS FROM `caja_recaudaciones` LIKE '$col'");
            if ($check_col && $check_col->num_rows == 0) {
                $conn->query("ALTER TABLE `caja_recaudaciones` ADD COLUMN `$col` $def");
            }
        } catch (Exception $e) {}
    }

    // Inicializar registros antiguos marcados con SRI en 'Pendiente de registrar' si no tienen estado
    try {
        $conn->query("UPDATE `caja_recaudaciones` SET `sri_estado_registro` = 'Pendiente de registrar' WHERE (`registro_sri` = 1 OR `registro_sri` = '1') AND (`sri_estado_registro` IS NULL OR `sri_estado_registro` = '')");
    } catch (Exception $e) {}

// MIGRACIÓN DE TABLA CAJA_RECAUDACION_ITEMS
    try {
        $sql_rec_items = "CREATE TABLE IF NOT EXISTS `caja_recaudacion_items` (
          `id_detalle` INT AUTO_INCREMENT PRIMARY KEY,
          `id_cobro` INT NOT NULL,
          `id_item` INT DEFAULT NULL,
          `nombre` VARCHAR(255) NOT NULL,
          `modulo_tipo` VARCHAR(50) NOT NULL,
          `precio_unitario` DECIMAL(10,2) NOT NULL,
          `cantidad` INT NOT NULL,
          `descuento` DECIMAL(5,2) DEFAULT 0.00,
          `subtotal` DECIMAL(10,2) NOT NULL,
          FOREIGN KEY (`id_cobro`) REFERENCES `caja_recaudaciones`(`id_cobro`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;";
        $conn->query($sql_rec_items);
    } catch (Exception $e) {}

    // 2. Lotes de Productos (PEPS)
    $sql_inv_lotes = "CREATE TABLE IF NOT EXISTS `inventario_lotes` (
      `id_lote` INT AUTO_INCREMENT PRIMARY KEY,
      `id_item` INT NOT NULL,
      `codigo_lote` VARCHAR(50) DEFAULT NULL,
      `fecha_fabricacion` DATE DEFAULT NULL,
      `cantidad_ingresada` INT NOT NULL DEFAULT 0,
      `cantidad_actual` INT NOT NULL DEFAULT 0,
      `fecha_ingreso` DATE NOT NULL,
      `fecha_vencimiento` DATE DEFAULT NULL,
      `estado_lote` ENUM('activo', 'agotado', 'vencido') DEFAULT 'activo',
      FOREIGN KEY (`id_item`) REFERENCES `inventario_items`(`id_item`) ON DELETE CASCADE ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;";
    $conn->query($sql_inv_lotes);

    try {
        $check_col = $conn->query("SHOW COLUMNS FROM `inventario_lotes` LIKE 'fecha_fabricacion'");
        if ($check_col && $check_col->num_rows == 0) {
            $conn->query("ALTER TABLE `inventario_lotes` ADD COLUMN `fecha_fabricacion` DATE DEFAULT NULL AFTER codigo_lote");
        }
        $check_cu = $conn->query("SHOW COLUMNS FROM `inventario_lotes` LIKE 'costo_unitario'");
        if ($check_cu && $check_cu->num_rows == 0) {
            $conn->query("ALTER TABLE `inventario_lotes` ADD COLUMN `costo_unitario` DECIMAL(10,2) NULL DEFAULT NULL AFTER `estado_lote`");
        }
        $check_pv = $conn->query("SHOW COLUMNS FROM `inventario_lotes` LIKE 'precio_venta'");
        if ($check_pv && $check_pv->num_rows == 0) {
            $conn->query("ALTER TABLE `inventario_lotes` ADD COLUMN `precio_venta` DECIMAL(10,2) NULL DEFAULT NULL AFTER `costo_unitario`");
            $conn->query("UPDATE inventario_lotes l JOIN inventario_items i ON l.id_item = i.id_item SET l.precio_venta = i.precio_cliente WHERE (l.precio_venta IS NULL OR l.precio_venta = 0) AND i.precio_cliente > 0");
        }
    } catch (Exception $e) {}

    // 3. Historial de Movimientos de Inventario
    $sql_inv_mov = "CREATE TABLE IF NOT EXISTS `inventario_movimientos` (
      `id_movimiento` INT AUTO_INCREMENT PRIMARY KEY,
      `id_item` INT NOT NULL,
      `id_lote` INT DEFAULT NULL,
      `tipo_movimiento` ENUM('entrada', 'salida', 'ajuste', 'vencimiento') NOT NULL,
      `cantidad` INT NOT NULL,
      `descripcion` VARCHAR(255) DEFAULT NULL,
      `usuario_responsable` VARCHAR(50) NOT NULL,
      `fecha_movimiento` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      FOREIGN KEY (`id_item`) REFERENCES `inventario_items`(`id_item`) ON DELETE CASCADE ON UPDATE CASCADE,
      FOREIGN KEY (`id_lote`) REFERENCES `inventario_lotes`(`id_lote`) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;";
    $conn->query($sql_inv_mov);

} catch (Exception $e) {
    // Ignorar excepciones de migración
}

// AUTO-MIGRACIÓN: TABLA HISTORIAS CLÍNICAS (ATENCIONES MÉDICAS DEL CONSULTORIO)
try {
    $sql_hc = "CREATE TABLE IF NOT EXISTS `historias_clinicas` (
      `id_historia` int(11) NOT NULL AUTO_INCREMENT,
      `codigo_historia` varchar(50) DEFAULT NULL,
      `fecha` date DEFAULT NULL,
      `hora` time DEFAULT NULL,
      `id_paciente` int(11) DEFAULT NULL,
      `cedula_paciente` varchar(20) DEFAULT NULL,
      `nombre_apellido` varchar(200) DEFAULT NULL,
      `edad` varchar(50) DEFAULT NULL,
      `alergia` text DEFAULT NULL,
      `datos_filiacion` text DEFAULT NULL,
      `medico_tratante` varchar(200) DEFAULT NULL,
      `antecedentes_personales` text DEFAULT NULL,
      `antecedentes_familiares` text DEFAULT NULL,
      `medicacion_habitual` text DEFAULT NULL,
      `habitos` text DEFAULT NULL,
      `gpca` varchar(50) DEFAULT NULL,
      `fum` varchar(50) DEFAULT NULL,
      `metodo_anticonceptivo` varchar(100) DEFAULT NULL,
      `vacunas` text DEFAULT NULL,
      `discapacidad` varchar(100) DEFAULT NULL,
      `tipo_historia` varchar(100) DEFAULT NULL,
      `motivo_consulta` text DEFAULT NULL,
      `enfermedad_actual` text DEFAULT NULL,
      `examen_fisico` text DEFAULT NULL,
      `tratamiento` text DEFAULT NULL,
      `foto_historia` text DEFAULT NULL,
      `temperatura` varchar(20) DEFAULT NULL,
      `presion_arterial` varchar(20) DEFAULT NULL,
      `saturacion` varchar(20) DEFAULT NULL,
      `frecuencia_cardiaca` varchar(20) DEFAULT NULL,
      `peso` varchar(20) DEFAULT NULL,
      `talla` varchar(20) DEFAULT NULL,
      `imc` varchar(20) DEFAULT NULL,
      `perimetro_cefalico` varchar(20) DEFAULT NULL,
      `pancita` varchar(20) DEFAULT NULL,
      `dosis_mg_kg` varchar(50) DEFAULT NULL,
      `conc_jarabe_mg` varchar(50) DEFAULT NULL,
      `vol_jarabe_ml` varchar(50) DEFAULT NULL,
      `diagnostico_cie10_a` varchar(20) DEFAULT NULL,
      `descripcion_cie10_a` varchar(255) DEFAULT NULL,
      `diagnostico_cie10_b` varchar(20) DEFAULT NULL,
      `descripcion_cie10_b` varchar(255) DEFAULT NULL,
      `diagnostico_cie10_c` varchar(20) DEFAULT NULL,
      `descripcion_cie10_c` varchar(255) DEFAULT NULL,
      `diagnostico_cie10_d` varchar(20) DEFAULT NULL,
      `descripcion_cie10_d` varchar(255) DEFAULT NULL,
      `diagnostico_cie10_e` varchar(20) DEFAULT NULL,
      `descripcion_cie10_e` varchar(255) DEFAULT NULL,
      `sello_qr_medico` text DEFAULT NULL,
      `fecha_registro` timestamp NOT NULL DEFAULT current_timestamp(),
      PRIMARY KEY (`id_historia`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;";
    $conn->query($sql_hc);

    // Índices de alto rendimiento para búsqueda y ordenamiento instantáneo
    try {
        $conn->query("ALTER TABLE `historias_clinicas` ADD INDEX `idx_hc_fecha` (`fecha`, `hora`, `id_historia`)");
    } catch (Throwable $e) {}
    try {
        $conn->query("ALTER TABLE `historias_clinicas` ADD INDEX `idx_hc_cedula` (`cedula_paciente`)");
    } catch (Throwable $e) {}
    try {
        $conn->query("ALTER TABLE `historias_clinicas` ADD INDEX `idx_hc_paciente` (`id_paciente`)");
    } catch (Throwable $e) {}
} catch (Exception $e) {
    // Ignorar excepciones
}

// MIGRACIÓN DE ROL FARMACIA (ID 5), USUARIO 'farm' Y SUS PERMISOS
try {
    // 1. Asegurar la existencia del rol 5
    $conn->query("INSERT INTO `roles` (`id_rol`, `nombre_rol`) VALUES (5, 'Farmacia') ON DUPLICATE KEY UPDATE nombre_rol = 'Farmacia'");

    // 2. Asegurar la existencia del usuario 'farm' con clave '123456' hasheada
    $check_user = $conn->query("SELECT id_usuario FROM `usuarios` WHERE usuario = 'farm'");
    if ($check_user && $check_user->num_rows == 0) {
        $clave_hash = password_hash('123456', PASSWORD_BCRYPT);
        $conn->query("INSERT INTO `usuarios` (`usuario`, `clave`, `id_rol`, `consentimiento_datos`) VALUES ('farm', '$clave_hash', 5, 1)");
    } else {
        // Asegurar que el rol sea 5 por si acaso
        $conn->query("UPDATE `usuarios` SET id_rol = 5, consentimiento_datos = 1 WHERE usuario = 'farm'");
    }

    // 3. Asegurar permiso para el módulo 60 al rol 5, rol 1 y rol 2 (Médico - Solo lectura)
    $conn->query("INSERT INTO `permisos_roles` (`id_rol`, `id_modulo`) VALUES (5, 60) ON DUPLICATE KEY UPDATE id_modulo = 60");
    $conn->query("INSERT IGNORE INTO `permisos_roles` (`id_rol`, `id_modulo`) VALUES (1, 60), (2, 60)");

    // 4. Asegurar módulos administrativos esenciales para TIC (Rol 1)
    $conn->query("INSERT IGNORE INTO `permisos_roles` (`id_rol`, `id_modulo`) VALUES (1, 15), (1, 16), (1, 17), (1, 50), (1, 51), (1, 52), (1, 53), (1, 70), (1, 99), (1, 100)");

    // 5. Asegurar que Informes y Estadísticas (70) esté asignado a TIC (Rol 1) y Médico (Rol 2) en la BD
    $conn->query("INSERT IGNORE INTO `permisos_roles` (`id_rol`, `id_modulo`) VALUES (1, 70), (2, 70)");

    // 6. Asegurar módulos clínicos (101 a 125) para roles de salud y administración (1, 2, 3, 4)
    for ($m = 101; $m <= 125; $m++) {
        $conn->query("INSERT IGNORE INTO `permisos_roles` (`id_rol`, `id_modulo`) VALUES (1, $m), (2, $m), (3, $m), (4, $m)");
    }
} catch (Exception $e) {
    // Ignorar excepciones
}

    // GESTIÓN DE AVISOS INFORMATIVOS INICIALES (SI LA TABLA ESTÁ VACÍA)
    try {
        $check_av = $conn->query("SELECT COUNT(*) as c FROM `avisos`");
        $total_av = $check_av ? intval($check_av->fetch_assoc()['c']) : 0;
        if ($total_av === 0) {
            $conn->query("INSERT INTO `avisos` (`titulo`, `contenido`, `imagen_url`, `activo`) VALUES
                ('Bienvenidos a Luz y Vida', 'Cuidamos de ti y de tu familia con los mejores especialistas de la región en medicina general y certificados oficiales.', 'https://images.unsplash.com/photo-1519494026892-80bbd2d6fd0d?auto=format&fit=crop&q=80&w=800', 1),
                ('Campaña de Vacunación e Inmunización', 'Consulte con nuestro personal sobre los esquemas de vacunación infantil y preventiva vigentes.', 'https://images.unsplash.com/photo-1581594693702-fbdc51b2763b?auto=format&fit=crop&q=80&w=800', 1),
                ('Telemedicina y Citas en Línea', 'Agende su consulta médica en tiempo real seleccionando el horario y médico de su preferencia.', 'https://images.unsplash.com/photo-1576091160399-112ba8d25d1d?auto=format&fit=crop&q=80&w=800', 1)");
        }
    } catch (Throwable $e) {}

    // Migración automática de tabla de sesiones
    try {
        $conn->query("CREATE TABLE IF NOT EXISTS `usuarios_sesiones` (
          `id_sesion` INT AUTO_INCREMENT PRIMARY KEY,
          `id_usuario` INT NOT NULL,
          `session_php_id` VARCHAR(128) NOT NULL,
          `remember_token` VARCHAR(255) DEFAULT NULL,
          `ip_direccion` VARCHAR(45) NOT NULL,
          `user_agent` TEXT NOT NULL,
          `fecha_creacion` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
          `ultima_actividad` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
          FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");
    } catch (Throwable $e) {}

    // Migración automática de tabla estado_consultorio
    try {
        $conn->query("CREATE TABLE IF NOT EXISTS `estado_consultorio` (
            `id` INT PRIMARY KEY DEFAULT 1,
            `esta_abierto` TINYINT(1) NOT NULL DEFAULT 1,
            `hora_apertura_real` VARCHAR(30) DEFAULT '08:00 AM',
            `hora_cierre_real` VARCHAR(30) DEFAULT '18:00 PM',
            `horario_habitual` VARCHAR(255) DEFAULT 'Lunes a Viernes: 08:00 AM - 18:00 PM | Sábados: 09:00 AM - 14:00 PM',
            `horario_especial_activo` TINYINT(1) DEFAULT 0,
            `horario_especial_texto` VARCHAR(255) DEFAULT 'Sábado de 10:00 AM a Domingo 12:00 PM',
            `es_feriado_activo` TINYINT(1) DEFAULT 0,
            `mensaje_feriado` VARCHAR(255) DEFAULT 'Atendiendo con normalidad este feriado',
            `no_atencion_activo` TINYINT(1) DEFAULT 0,
            `mensaje_no_atencion` VARCHAR(255) DEFAULT 'Aviso: Esta semana no habrá atención presencial',
            `fecha_actualizacion` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            `usuario_actualizacion` VARCHAR(100) DEFAULT 'Personal'
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");

        $chk_est = $conn->query("SELECT id FROM `estado_consultorio` WHERE id = 1");
        if ($chk_est && $chk_est->num_rows == 0) {
            $conn->query("INSERT IGNORE INTO `estado_consultorio` (
                id, esta_abierto, hora_apertura_real, hora_cierre_real, horario_habitual,
                horario_especial_activo, horario_especial_texto, es_feriado_activo, mensaje_feriado,
                no_atencion_activo, mensaje_no_atencion, usuario_actualizacion
            ) VALUES (
                1, 0, '08:00 AM', '18:00 PM', 'Lunes a Viernes: 08:00 AM - 18:00 PM | Sábados: 09:00 AM - 14:00 PM',
                0, 'Sábado de 10:00 AM a Domingo 12:00 PM', 0, 'Atendiendo con normalidad este feriado',
                0, 'Aviso: Esta semana no habrá atención presencial', 'Sistema'
            )");
        }

        $chk_col_cierre = $conn->query("SHOW COLUMNS FROM `estado_consultorio` LIKE 'hora_cierre_programada'");
        if ($chk_col_cierre && $chk_col_cierre->num_rows == 0) {
            $conn->query("ALTER TABLE `estado_consultorio` ADD COLUMN `hora_cierre_programada` VARCHAR(30) DEFAULT '18:00 PM' AFTER `hora_cierre_real`");
        }
    } catch (Throwable $e) {}

    // Migración automática de tabla recetas_certificados_medicos
    try {
        $conn->query("CREATE TABLE IF NOT EXISTS `recetas_certificados_medicos` (
            `id_receta` INT AUTO_INCREMENT PRIMARY KEY,
            `numero_documento` VARCHAR(30) NOT NULL,
            `fecha_emision` DATE NOT NULL,
            `ciudad_emision` VARCHAR(50) DEFAULT 'Quito',
            `id_paciente` INT DEFAULT NULL,
            `paciente_nombre` VARCHAR(255) NOT NULL,
            `paciente_edad` VARCHAR(50) DEFAULT NULL,
            `paciente_cedula` VARCHAR(30) DEFAULT NULL,
            `paciente_alergias` VARCHAR(255) DEFAULT NULL,
            `diagnostico` TEXT DEFAULT NULL,
            `cie10_codigo` VARCHAR(50) DEFAULT NULL,
            `prescripcion_rp` MEDIUMTEXT DEFAULT NULL,
            `indicaciones` MEDIUMTEXT DEFAULT NULL,
            `signos_alarma` TEXT DEFAULT NULL,
            `recomendaciones_no_farmaco` TEXT DEFAULT NULL,
            `fecha_proxima_cita` VARCHAR(100) DEFAULT NULL,
            `id_medico` INT DEFAULT NULL,
            `medico_nombre` VARCHAR(200) DEFAULT 'Dra. Mayra Navarrete L.',
            `medico_acess` VARCHAR(100) DEFAULT '',
            `fecha_creacion` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `fecha_actualizacion` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            KEY `idx_paciente_receta` (`id_paciente`),
            KEY `idx_numero_documento_receta` (`numero_documento`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");
    } catch (Throwable $e) {}

    // MIGRACIÓN: AGREGAR CAMPOS 'contraindicaciones' Y 'medicamentos_alternativos' EN inventario_items
    try {
        $chk_contrain = $conn->query("SHOW COLUMNS FROM `inventario_items` LIKE 'contraindicaciones'");
        if ($chk_contrain && $chk_contrain->num_rows == 0) {
            $conn->query("ALTER TABLE `inventario_items` ADD COLUMN `contraindicaciones` TEXT DEFAULT NULL AFTER `especificacion`");
        }
        $chk_alt = $conn->query("SHOW COLUMNS FROM `inventario_items` LIKE 'medicamentos_alternativos'");
        if ($chk_alt && $chk_alt->num_rows == 0) {
            $conn->query("ALTER TABLE `inventario_items` ADD COLUMN `medicamentos_alternativos` TEXT DEFAULT NULL AFTER `contraindicaciones`");
        }
    } catch (Throwable $e) {}

    // MIGRACIÓN: AGREGAR CAMPOS 'paciente_email' Y 'fecha_envio_correo' EN recetas_certificados_medicos
    try {
        $chk_email = $conn->query("SHOW COLUMNS FROM `recetas_certificados_medicos` LIKE 'paciente_email'");
        if ($chk_email && $chk_email->num_rows == 0) {
            $conn->query("ALTER TABLE `recetas_certificados_medicos` ADD COLUMN `paciente_email` VARCHAR(100) DEFAULT NULL AFTER `paciente_alergias`");
        }
        $chk_fenv = $conn->query("SHOW COLUMNS FROM `recetas_certificados_medicos` LIKE 'fecha_envio_correo'");
        if ($chk_fenv && $chk_fenv->num_rows == 0) {
            $conn->query("ALTER TABLE `recetas_certificados_medicos` ADD COLUMN `fecha_envio_correo` DATETIME DEFAULT NULL AFTER `paciente_email`");
        }
    } catch (Throwable $e) {}

    // MIGRACIÓN AUTOMÁTICA DE PACIENTES DEL SISTEMA ANTERIOR
    try {
        if (file_exists(__DIR__ . '/migrar_pacientes_antiguos_auto.php')) {
            require_once __DIR__ . '/migrar_pacientes_antiguos_auto.php';
            if (function_exists('ejecutarMigracionPacientesAntiguos')) {
                ejecutarMigracionPacientesAntiguos($conn);
            }
        }
    } catch (Throwable $e) {
        error_log("Error en migración de pacientes antiguos: " . $e->getMessage());
    }

    // MIGRACIÓN AUTOMÁTICA DE TABLA Y REGISTROS DE signos_vitales
    try {
        if (file_exists(__DIR__ . '/migrar_signos_vitales_auto.php')) {
            require_once __DIR__ . '/migrar_signos_vitales_auto.php';
            if (function_exists('ejecutarMigracionSignosVitales')) {
                ejecutarMigracionSignosVitales($conn);
            }
        }
    } catch (Throwable $e) {
        error_log("Error en migración de signos_vitales: " . $e->getMessage());
    }

    // MIGRACIÓN AUTOMÁTICA DE TABLA Y REGISTROS DE historias_clinicas
    try {
        if (file_exists(__DIR__ . '/migrar_historias_clinicas_auto.php')) {
            require_once __DIR__ . '/migrar_historias_clinicas_auto.php';
            if (function_exists('ejecutarMigracionHistoriasClinicas')) {
                ejecutarMigracionHistoriasClinicas($conn);
            }
        }
    } catch (Throwable $e) {
        error_log("Error en migración de historias_clinicas: " . $e->getMessage());
    }

    // MIGRACIÓN AUTOMÁTICA DE EXÁMENES CLÍNICOS (274 REGISTROS: GLUCOSA, EMO, LABORATORIO, RAYOS X)
    try {
        if (file_exists(__DIR__ . '/migrar_examenes_emo_glucosa_auto.php')) {
            require_once __DIR__ . '/migrar_examenes_emo_glucosa_auto.php';
            if (function_exists('ejecutarMigracionExamenes')) {
                ejecutarMigracionExamenes($conn);
            }
        }
    } catch (Throwable $e) {
        error_log("Error en migración de examenes clínicos: " . $e->getMessage());
    }

    // MIGRACIÓN AUTOMÁTICA DE VACUNAS, SUEROTERAPIA Y TERAPIA DEL DOLOR (226 REGISTROS)
    try {
        if (file_exists(__DIR__ . '/migrar_vacunas_auto.php')) {
            require_once __DIR__ . '/migrar_vacunas_auto.php';
            if (function_exists('ejecutarMigracionVacunas')) {
                ejecutarMigracionVacunas($conn);
            }
        }
    } catch (Throwable $e) {
        error_log("Error en migración de vacunas: " . $e->getMessage());
    }

    // MIGRACIÓN AUTOMÁTICA DE ÓRDENES Y PETICIONES DE LABORATORIO CLÍNICO CON CARGA A CAJA
    try {
        $conn->query("CREATE TABLE IF NOT EXISTS `ordenes_laboratorio` (
          `id_orden` INT AUTO_INCREMENT PRIMARY KEY,
          `codigo_orden` VARCHAR(50) NOT NULL UNIQUE,
          `id_paciente` INT NOT NULL,
          `id_medico` INT NULL,
          `id_cobro` INT NULL,
          `fecha_orden` DATE NOT NULL,
          `hora_orden` TIME NOT NULL,
          `examenes_solicitados` LONGTEXT NOT NULL,
          `total_costo` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
          `indicaciones_clinicas` TEXT NULL,
          `estado` VARCHAR(50) NOT NULL DEFAULT 'Pendiente',
          `archivo_pdf` VARCHAR(255) NULL,
          `informe_resultados` LONGTEXT NULL,
          `parametros_analizados` LONGTEXT NULL,
          `fecha_resultados` DATETIME NULL,
          `fecha_registro` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
          INDEX `idx_ordenes_paciente` (`id_paciente`),
          INDEX `idx_ordenes_fecha` (`fecha_orden`),
          INDEX `idx_ordenes_cobro` (`id_cobro`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

        // Directorio físico para PDFs de resultados de exámenes de laboratorio
        $dirArchivos = __DIR__ . '/archivos_examenes';
        if (!file_exists($dirArchivos)) {
            @mkdir($dirArchivos, 0777, true);
        }
        // Sincronización automática de cobros de laboratorio pendientes desde Caja
        require_once __DIR__ . '/laboratorio_caja_helper.php';
        sincronizarCobrosLaboratorioAOrdenes($conn, 0);
    } catch (Throwable $e) {
        error_log("Error en migración de ordenes_laboratorio: " . $e->getMessage());
    }

    // MIGRACIÓN AUTOMÁTICA DE ÓRDENES Y CONVENIO DE RAYOS X / IMAGENOLOGÍA (SIN CARGA A CAJA)
    try {
        $conn->query("CREATE TABLE IF NOT EXISTS `ordenes_rayos_x` (
          `id_orden_rx` INT AUTO_INCREMENT PRIMARY KEY,
          `codigo_orden` VARCHAR(50) NOT NULL UNIQUE,
          `id_paciente` INT NOT NULL,
          `id_medico` INT NULL,
          `fecha_orden` DATE NOT NULL,
          `hora_orden` TIME NOT NULL,
          `estudio_solicitado` VARCHAR(255) NOT NULL,
          `id_item_inventario` INT NULL,
          `clasificacion` VARCHAR(100) DEFAULT 'RAYOS X',
          `precio_referencial` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
          `porcentaje_comision` DECIMAL(5,2) NOT NULL DEFAULT 10.00,
          `monto_comision` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
          `indicaciones_clinicas` TEXT NULL,
          `estado` VARCHAR(50) NOT NULL DEFAULT 'Enviado a Convenio',
          `archivo_pdf` VARCHAR(255) NULL,
          `informe_resultados` LONGTEXT NULL,
          `fecha_resultados` DATETIME NULL,
          `centro_convenio` VARCHAR(150) DEFAULT 'Centro Radiológico Convenio',
          `fecha_registro` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
          INDEX `idx_rx_paciente` (`id_paciente`),
          INDEX `idx_rx_fecha` (`fecha_orden`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

        // Verificación y ampliación para permitir múltiples exámenes (Rayos X, Ecografías, etc.)
        $chk_det = $conn->query("SHOW COLUMNS FROM `ordenes_rayos_x` LIKE 'detalle_estudios'");
        if ($chk_det && $chk_det->num_rows == 0) {
            $conn->query("ALTER TABLE `ordenes_rayos_x` ADD COLUMN `detalle_estudios` LONGTEXT NULL AFTER `estudio_solicitado`");
        }

        $chk_cant = $conn->query("SHOW COLUMNS FROM `ordenes_rayos_x` LIKE 'cantidad_estudios'");
        if ($chk_cant && $chk_cant->num_rows == 0) {
            $conn->query("ALTER TABLE `ordenes_rayos_x` ADD COLUMN `cantidad_estudios` INT NOT NULL DEFAULT 1 AFTER `detalle_estudios`");
        }

        @$conn->query("ALTER TABLE `ordenes_rayos_x` MODIFY COLUMN `estudio_solicitado` TEXT NOT NULL");
        @$conn->query("ALTER TABLE `ordenes_rayos_x` MODIFY COLUMN `clasificacion` VARCHAR(150) DEFAULT 'RAYOS X'");

        // Directorio físico para PDFs de informes de rayos x / imagenología
        $dirArchivos = __DIR__ . '/archivos_examenes';
        if (!file_exists($dirArchivos)) {
            @mkdir($dirArchivos, 0777, true);
        }

        // Si la tabla ordenes_rayos_x está vacía, poblar con los registros existentes de examenes_paciente
        $chk_rx = $conn->query("SELECT COUNT(*) as c FROM `ordenes_rayos_x`");
        if ($chk_rx && ($row_rx = $chk_rx->fetch_assoc()) && intval($row_rx['c']) === 0) {
            $prev_rx = $conn->query("SELECT * FROM `examenes_paciente` WHERE `tipo_examen` = 'rayos_x'");
            if ($prev_rx && $prev_rx->num_rows > 0) {
                while ($p = $prev_rx->fetch_assoc()) {
                    $estudio = 'Estudio de Imagenología / Rayos X';
                    $precio_ref = 30.00;
                    $clasif = 'RAYOS X';
                    if (!empty($p['resultado'])) {
                        $dec = json_decode($p['resultado'], true);
                        if (isset($dec['nombreExamen']) && !empty($dec['nombreExamen'])) {
                            $estudio = str_replace('Imagenología (', '', str_replace(')', '', $dec['nombreExamen']));
                        }
                    }
                    $cod_rx = !empty($p['codigo_examen']) ? 'ORD-' . $p['codigo_examen'] : ('ORD-RX-' . date('Y') . '-' . substr(md5(uniqid()), 0, 5));
                    $comision = round($precio_ref * 0.10, 2);
                    $estado_ini = !empty($p['archivo_adjunto']) ? 'Informe Recibido' : 'Enviado a Convenio';
                    
                    $stmt_ins = $conn->prepare("INSERT IGNORE INTO `ordenes_rayos_x` (
                        codigo_orden, id_paciente, id_medico, fecha_orden, hora_orden, estudio_solicitado, clasificacion,
                        precio_referencial, porcentaje_comision, monto_comision, indicaciones_clinicas, estado, archivo_pdf, informe_resultados
                    ) VALUES (?, ?, ?, ?, '09:00:00', ?, ?, ?, 10.00, ?, ?, ?, ?, ?)");
                    if ($stmt_ins) {
                        $stmt_ins->bind_param("siisssddssss",
                            $cod_rx, $p['id_paciente'], $p['id_medico'], $p['fecha_examen'],
                            $estudio, $clasif, $precio_ref, $comision, $p['observaciones'],
                            $estado_ini, $p['archivo_adjunto'], $p['observaciones']
                        );
                        $stmt_ins->execute();
                        $stmt_ins->close();
                    }
                }
            }
        }
    } catch (Throwable $e) {
        error_log("Error en migración de ordenes_rayos_x: " . $e->getMessage());
    }

    // MIGRACIÓN: RECORDATORIO Y TRAZABILIDAD CLÍNICA DE EXÁMENES COBRADOS EN CAJA
    // (EMO, Glucosa y Vacunas cobrados pendientes de registrar valores clínicos)
    try {
        // 1. Columnas en caja_recaudacion_items
        $chk_col = $conn->query("SHOW COLUMNS FROM `caja_recaudacion_items` LIKE 'tipo_clinico'");
        if ($chk_col && $chk_col->num_rows === 0) {
            $conn->query("ALTER TABLE `caja_recaudacion_items` ADD COLUMN `tipo_clinico` VARCHAR(30) DEFAULT NULL AFTER `modulo_tipo`");
        }

        $chk_col2 = $conn->query("SHOW COLUMNS FROM `caja_recaudacion_items` LIKE 'estado_clinico'");
        if ($chk_col2 && $chk_col2->num_rows === 0) {
            $conn->query("ALTER TABLE `caja_recaudacion_items` ADD COLUMN `estado_clinico` VARCHAR(30) DEFAULT NULL AFTER `tipo_clinico`");
        }

        $chk_col3 = $conn->query("SHOW COLUMNS FROM `caja_recaudacion_items` LIKE 'id_referencia_clinica'");
        if ($chk_col3 && $chk_col3->num_rows === 0) {
            $conn->query("ALTER TABLE `caja_recaudacion_items` ADD COLUMN `id_referencia_clinica` INT DEFAULT NULL AFTER `estado_clinico`");
        }

        $chk_col4 = $conn->query("SHOW COLUMNS FROM `caja_recaudacion_items` LIKE 'fecha_registro_clinico'");
        if ($chk_col4 && $chk_col4->num_rows === 0) {
            $conn->query("ALTER TABLE `caja_recaudacion_items` ADD COLUMN `fecha_registro_clinico` DATETIME DEFAULT NULL AFTER `id_referencia_clinica`");
        }

        // 2. Clasificar items existentes en caja_recaudacion_items que no tengan tipo_clinico asignado
        $conn->query("UPDATE `caja_recaudacion_items` 
                      SET `tipo_clinico` = 'emo' 
                      WHERE (`tipo_clinico` IS NULL OR `tipo_clinico` = '') 
                        AND (LOWER(nombre) LIKE '%emo%' OR LOWER(nombre) LIKE '%elemental%')");

        $conn->query("UPDATE `caja_recaudacion_items` 
                      SET `tipo_clinico` = 'glucosa' 
                      WHERE (`tipo_clinico` IS NULL OR `tipo_clinico` = '') 
                        AND (LOWER(nombre) LIKE '%glucosa%')");

        $conn->query("UPDATE `caja_recaudacion_items` 
                      SET `tipo_clinico` = 'vacuna' 
                      WHERE (`tipo_clinico` IS NULL OR `tipo_clinico` = '') 
                        AND (modulo_tipo = 'vacunas' OR LOWER(nombre) LIKE '%vacuna%' OR LOWER(nombre) LIKE '%suero%')");

        // 3. Para los items clínicos identificados que tengan estado_clinico NULL, verificar si el paciente ya tiene el examen registrado
        $conn->query("UPDATE `caja_recaudacion_items` i
                      INNER JOIN `caja_recaudaciones` c ON i.id_cobro = c.id_cobro
                      SET i.estado_clinico = 'registrado'
                      WHERE i.tipo_clinico IN ('emo', 'glucosa') 
                        AND (i.estado_clinico IS NULL OR i.estado_clinico = '')
                        AND EXISTS (
                            SELECT 1 FROM `examenes_paciente` e 
                            WHERE e.id_paciente = c.id_paciente 
                              AND e.tipo_examen = i.tipo_clinico 
                              AND e.fecha_examen >= c.fecha
                        )");

        $conn->query("UPDATE `caja_recaudacion_items` i
                      INNER JOIN `caja_recaudaciones` c ON i.id_cobro = c.id_cobro
                      SET i.estado_clinico = 'registrado'
                      WHERE i.tipo_clinico = 'vacuna' 
                        AND (i.estado_clinico IS NULL OR i.estado_clinico = '')
                        AND EXISTS (
                            SELECT 1 FROM `vacunas_paciente` v 
                            WHERE v.id_paciente = c.id_paciente 
                              AND v.fecha_aplicacion >= c.fecha
                        )");

        // Los que queden con tipo_clinico pero sin estado_clinico, ponerlos en 'pendiente'
        $conn->query("UPDATE `caja_recaudacion_items` 
                      SET `estado_clinico` = 'pendiente' 
                      WHERE `tipo_clinico` IS NOT NULL 
                        AND (`estado_clinico` IS NULL OR `estado_clinico` = '')");

    } catch (Throwable $e) {
        error_log("Error en migración de estado_clinico caja_recaudacion_items: " . $e->getMessage());
    }

    // MIGRACIÓN: CATEGORIZACIÓN AUTOMÁTICA DE IMAGENOLOGÍA (RAYOS X, ECOGRAFÍAS, ETC.)
    try {
        $conn->query("UPDATE `inventario_items` SET `clasificacion` = 'ECOGRAFIA' 
                      WHERE `modulo_tipo` = 'imagenologia' 
                        AND (`nombre` LIKE 'ECOGRAFIA%' OR `nombre` LIKE 'ECO %' OR `nombre` LIKE '%ECOGRAF%') 
                        AND (`clasificacion` != 'ECOGRAFIA' OR `clasificacion` IS NULL)");

        $conn->query("UPDATE `inventario_items` SET `clasificacion` = 'TOMOGRAFIA' 
                      WHERE `modulo_tipo` = 'imagenologia' 
                        AND (`nombre` LIKE 'TC %' OR `nombre` LIKE 'TOMOGRAFIA%') 
                        AND (`clasificacion` != 'TOMOGRAFIA' OR `clasificacion` IS NULL)");

        $conn->query("UPDATE `inventario_items` SET `clasificacion` = 'RESONANCIA' 
                      WHERE `modulo_tipo` = 'imagenologia' 
                        AND (`nombre` LIKE 'RM %' OR `nombre` LIKE 'RESONANCIA%') 
                        AND (`clasificacion` != 'RESONANCIA' OR `clasificacion` IS NULL)");

        $conn->query("UPDATE `inventario_items` SET `clasificacion` = 'MAMOGRAFIA' 
                      WHERE `modulo_tipo` = 'imagenologia' 
                        AND `nombre` LIKE 'MAMOGRAFIA%' 
                        AND (`clasificacion` != 'MAMOGRAFIA' OR `clasificacion` IS NULL)");
    } catch (Throwable $e) {
        error_log("Error en categorización de imagenologia: " . $e->getMessage());
    }

    // MIGRACIÓN: CATÁLOGO CLÍNICO DE VACUNAS Y SUEROTERAPIAS
    try {
        // Normalizar clasificaciones existentes en inventario_items
        $conn->query("UPDATE `inventario_items` SET `clasificacion` = 'VACUNAS' 
                      WHERE `modulo_tipo` = 'vacunas' AND (LOWER(`nombre`) LIKE '%vacuna%' OR LOWER(`clasificacion`) LIKE '%vacuna%')");

        $conn->query("UPDATE `inventario_items` SET `clasificacion` = 'SUEROTERAPIA' 
                      WHERE `modulo_tipo` = 'vacunas' AND (LOWER(`nombre`) LIKE '%suero%' OR LOWER(`clasificacion`) LIKE '%suero%')");

        $conn->query("UPDATE `inventario_items` SET `clasificacion` = 'TERAPIAS E INYECTABLES' 
                      WHERE `modulo_tipo` = 'vacunas' AND `clasificacion` NOT IN ('VACUNAS', 'SUEROTERAPIA')");

        // Lista de vacunas clínicas estándar a sembrar si no existen (total 15 vacunas clínicas con HPV, Tétanos e Influenza)
        $vacunasEstandar = [
            ['Vacuna Hepatitis A', 'VACUNAS', 35.00],
            ['Vacuna Hepatitis B', 'VACUNAS', 18.00],
            ['Vacuna Fiebre Amarilla', 'VACUNAS', 25.00],
            ['Vacuna Neumococo', 'VACUNAS', 85.00],
            ['Vacuna Meningococo', 'VACUNAS', 95.00],
            ['Vacuna Varicela', 'VACUNAS', 45.00],
            ['Vacuna dT (Difteria y Tétanos)', 'VACUNAS', 12.00],
            ['Vacuna Sarampión, Rubéola, Paperas (SRP)', 'VACUNAS', 22.00],
            ['Vacuna Covid-19', 'VACUNAS', 0.00],
            ['Vacuna Rotavirus', 'VACUNAS', 38.00],
            ['Vacuna Herpes Zóster', 'VACUNAS', 150.00],
            ['Vacuna Rabia Humana', 'VACUNAS', 30.00]
        ];

        foreach ($vacunasEstandar as $v) {
            $nombreV = $v[0];
            $clasifV = $v[1];
            $precioV = $v[2];
            $chk = $conn->prepare("SELECT id_item FROM inventario_items WHERE modulo_tipo = 'vacunas' AND nombre = ? LIMIT 1");
            if ($chk) {
                $chk->bind_param("s", $nombreV);
                $chk->execute();
                $resChk = $chk->get_result();
                if ($resChk && $resChk->num_rows == 0) {
                    $ins = $conn->prepare("INSERT INTO inventario_items (modulo_tipo, registro_tipo, nombre, clasificacion, precio_cliente, precio_unidad, stock_minimo, estado_activo) VALUES ('vacunas', 'servicio', ?, ?, ?, ?, 5, 1)");
                    if ($ins) {
                        $ins->bind_param("ssdd", $nombreV, $clasifV, $precioV, $precioV);
                        $ins->execute();
                        $ins->close();
                    }
                }
                $chk->close();
            }
        }
    } catch (Throwable $e) {
        error_log("Error en migración de catálogo de vacunas: " . $e->getMessage());
    }

    // MIGRACIÓN: SOPORTE DE COMPOSICIÓN Y DESCUENTO DE STOCK EN PAQUETES Y COMBOS
    try {
        $chk_combo_json = $conn->query("SHOW COLUMNS FROM `inventario_items` LIKE 'items_combo_json'");
        if ($chk_combo_json && $chk_combo_json->num_rows === 0) {
            $conn->query("ALTER TABLE `inventario_items` ADD COLUMN `items_combo_json` LONGTEXT DEFAULT NULL AFTER `promociones_info`");
        }

        $conn->query("CREATE TABLE IF NOT EXISTS `inventario_combo_items` (
            `id_combo_item` INT AUTO_INCREMENT PRIMARY KEY,
            `id_combo` INT NOT NULL,
            `id_item_hijo` INT NOT NULL,
            `cantidad` INT NOT NULL DEFAULT 1,
            `precio_unitario` DECIMAL(10,2) DEFAULT 0.00,
            `fecha_creacion` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX (`id_combo`),
            INDEX (`id_item_hijo`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    } catch (Throwable $e) {
        error_log("Error en migración de inventario_combo_items: " . $e->getMessage());
    }

    // MIGRACIÓN: CONVERSIÓN DE VACUNAS A PRODUCTOS FÍSICOS (CONTROL DE LOTES Y STOCK)
    try {
        $conn->query("UPDATE `inventario_items` SET `registro_tipo` = 'producto' WHERE `modulo_tipo` = 'vacunas' AND `registro_tipo` != 'producto'");
    } catch (Throwable $e) {
        error_log("Error en migración de vacunas a productos: " . $e->getMessage());
    }

    // MIGRACIÓN: REUBICACIÓN DE MEDICAMENTOS ERRÓNEOS Y PURIFICACIÓN DE SERVICIOS
    try {
        $conn->query("UPDATE `inventario_items` SET `modulo_tipo` = 'botiquin' WHERE `modulo_tipo` = 'servicios' AND `registro_tipo` = 'producto'");
        $conn->query("UPDATE `inventario_items` SET `registro_tipo` = 'servicio' WHERE `modulo_tipo` = 'servicios'");
        $conn->query("UPDATE `inventario_items` SET `codigo_barras_qr` = NULL WHERE (`modulo_tipo` = 'servicios' OR `registro_tipo` = 'servicio') AND `codigo_barras_qr` IS NOT NULL");
    } catch (Throwable $e) {
        error_log("Error en normalización de servicios/botiquin: " . $e->getMessage());
    }

    // Normalización de casas comerciales en productos e insumos
    try {
        $conn->query("UPDATE `inventario_items` SET `casa_comercial` = 'Bayer' WHERE `nombre` LIKE '%Aspirina%' AND (`casa_comercial` IS NULL OR `casa_comercial` = '')");
        $conn->query("UPDATE `inventario_items` SET `casa_comercial` = 'Baxter' WHERE `nombre` LIKE '%Cloruro de Sodio%' AND (`casa_comercial` IS NULL OR `casa_comercial` = '')");
        $conn->query("UPDATE `inventario_items` SET `casa_comercial` = 'Fagol' WHERE `nombre` LIKE '%Fagol%' AND (`casa_comercial` IS NULL OR `casa_comercial` = '')");
        $conn->query("UPDATE `inventario_items` SET `casa_comercial` = 'Roemmers' WHERE `nombre` LIKE '%Migradorixina%' AND (`casa_comercial` IS NULL OR `casa_comercial` = '')");
        $conn->query("UPDATE `inventario_items` SET `casa_comercial` = 'Chalver' WHERE `nombre` LIKE '%Lactulosa%' AND (`casa_comercial` IS NULL OR `casa_comercial` = '')");
        $conn->query("UPDATE `inventario_items` SET `casa_comercial` = '3M' WHERE `nombre` LIKE '%Steri%' AND (`casa_comercial` IS NULL OR `casa_comercial` = '' OR `casa_comercial` = 'stery stripe')");
        $conn->query("UPDATE `inventario_items` SET `casa_comercial` = 'Vital' WHERE `nombre` LIKE '%Bistur%' AND (`casa_comercial` LIKE '%Bistur%' OR `casa_comercial` IS NULL)");
        $conn->query("UPDATE `inventario_items` SET `casa_comercial` = 'Nipro' WHERE `nombre` LIKE '%Mariposa%' AND (`casa_comercial` LIKE '%Mariposa%' OR `casa_comercial` IS NULL)");
        $conn->query("UPDATE `inventario_items` SET `casa_comercial` = 'Vifor Pharma' WHERE `nombre` LIKE '%Venofer%' AND (`casa_comercial` IS NULL OR `casa_comercial` = '')");
        $conn->query("UPDATE `inventario_items` SET `casa_comercial` = 'Hudson RCI' WHERE `nombre` LIKE '%Incentivometro%' AND (`casa_comercial` IS NULL OR `casa_comercial` = '')");
        $conn->query("UPDATE `inventario_items` SET `casa_comercial` = 'Plastilab' WHERE (`nombre` LIKE '%Recipiente%' OR `nombre` LIKE '%Frasco Orina%' OR `nombre` LIKE '%Set Papanicolaou%') AND (`casa_comercial` IS NULL OR `casa_comercial` = '')");
        $conn->query("UPDATE `inventario_items` SET `casa_comercial` = 'Safelet' WHERE `nombre` LIKE '%Mascarilla%' AND (`casa_comercial` IS NULL OR `casa_comercial` = '')");
    } catch (Throwable $e) {}

    // MIGRACIÓN V46: PURGA DEFINITIVA DE HORARIOS DE PRUEBA EN DISPONIBILIDAD Y REINICIO LIMPIO
    try {
        $conn->query("UPDATE `citas` SET `id_disponibilidad` = NULL WHERE `id_disponibilidad` IS NOT NULL");
        $conn->query("DELETE FROM `disponibilidad`");
        $conn->query("ALTER TABLE `disponibilidad` AUTO_INCREMENT = 1");
        $conn->query("UPDATE `estado_consultorio` SET `esta_abierto` = 0 WHERE `id` = 1");
    } catch (Throwable $e) {
        error_log("Error en reinicio limpio de disponibilidad v46: " . $e->getMessage());
    }

    @touch($archivo_marca);
    @touch($archivo_marca_visible);
    $ya_verificado_estatico = true;
}
autoVerificarEsquema($conn);

/**
 * Valida si una cédula ecuatoriana es matemáticamente correcta.
 * @param string $cedula
 * @return bool
 */
function validarCedulaEcuador($cedula) {
    if (empty($cedula)) return false;
    
    // Quitar cualquier carácter que no sea dígito
    $clean = preg_replace('/\D/', '', $cedula);
    
    if (strlen($clean) !== 10) return false;
    
    // Código de provincia (dos primeros dígitos)
    $provincia = intval(substr($clean, 0, 2));
    if ($provincia < 1 || ($provincia > 24 && $provincia !== 30)) {
        return false;
    }
    
    // Tercer dígito debe ser menor a 6 (0-5)
    $tercerDigito = intval($clean[2]);
    if ($tercerDigito >= 6) {
        return false;
    }
    
    // Coeficientes
    $coeficientes = [2, 1, 2, 1, 2, 1, 2, 1, 2];
    $suma = 0;
    
    for ($i = 0; $i < 9; $i++) {
        $valor = intval($clean[$i]) * $coeficientes[$i];
        if ($valor >= 10) {
            $valor -= 9;
        }
        $suma += $valor;
    }
    
    $verificador = intval($clean[9]);
    $residuo = $suma % 10;
    $digitoVerificadorEsperado = ($residuo === 0) ? 0 : 10 - $residuo;
    
    return $verificador === $digitoVerificadorEsperado;
}

/**
 * Registra una acción de usuario en la bitácora de actividades para auditoría forense.
 * Opera de forma tolerante a fallos para que un error de bitácora no detenga la transacción principal.
 */
function registrarActividad($conn, $id_usuario, $usuario, $nombre_completo, $rol_nombre, $tabla_afectada, $accion, $detalle) {
    try {
        if (!$conn || $conn->connect_error) return false;

        $id_usuario = !empty($id_usuario) ? intval($id_usuario) : 0;
        $usuario = !empty($usuario) ? substr(trim($usuario), 0, 50) : 'desconocido';
        $nombre_completo = !empty($nombre_completo) ? substr(trim($nombre_completo), 0, 150) : 'Usuario Desconocido';
        $rol_nombre = !empty($rol_nombre) ? substr(trim($rol_nombre), 0, 50) : 'Ninguno';
        $tabla_afectada = !empty($tabla_afectada) ? substr(trim($tabla_afectada), 0, 100) : 'sistema';
        $accion = !empty($accion) ? substr(trim($accion), 0, 50) : 'ACCION';
        
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $sql = "INSERT INTO bitacora_actividades (id_usuario, usuario, nombre_completo, rol_nombre, tabla_afectada, accion, detalle, ip_cliente) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        if ($stmt) {
            $stmt->bind_param("isssssss", $id_usuario, $usuario, $nombre_completo, $rol_nombre, $tabla_afectada, $accion, $detalle, $ip);
            $stmt->execute();
            $stmt->close();
            return true;
        }
    } catch (Exception $e) {
        // Tolerancia a fallos: no interrumpir la transacción del usuario si la bitácora falla
        error_log("Error al registrar auditoría forense: " . $e->getMessage());
    }
    return false;
}

/**
 * Alias de registrarActividad() para compatibilidad con estándares de auditoría
 */
function registrarBitacora($conn, $id_usuario, $usuario, $nombre_completo, $rol_nombre, $tabla_afectada, $accion, $detalle) {
    return registrarActividad($conn, $id_usuario, $usuario, $nombre_completo, $rol_nombre, $tabla_afectada, $accion, $detalle);
}

// CONFIGURACIÓN DE SEGURIDAD PARA SESIONES Y COOKIES EN PHP 8
ini_set('session.use_strict_mode', 1);
ini_set('session.use_cookies', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_httponly', 1);

if (!$is_local) {
    // En producción (InfinityFree) con HTTPS, SameSite=None para peticiones cruzadas desde Ionic
    ini_set('session.cookie_secure', 1);
    ini_set('session.cookie_samesite', 'None');
} else {
    // En local con HTTP estándar, SameSite=Lax (ya que localhost:8100 y localhost son SameSite)
    ini_set('session.cookie_secure', 0);
    ini_set('session.cookie_samesite', 'Lax');
}

// 6.2 Control de inactividad: Paciente/Personal 15 min, Médico 30 min (Atención)
define('TIEMPO_INACTIVIDAD_PACIENTE', 900);   // 15 minutos
define('TIEMPO_INACTIVIDAD_PERSONAL', 900);   // 15 minutos
define('TIEMPO_INACTIVIDAD_MEDICO', 1800);    // 30 minutos (Solo Médico)

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isset($_SESSION['id_usuario']) || isset($_SESSION['id_paciente']) || isset($_SESSION['usuario'])) {
    $ahora = time();
    $es_paciente = isset($_SESSION['id_paciente']) && !isset($_SESSION['id_usuario']);
    $es_medico = (isset($_SESSION['id_rol']) && (int)$_SESSION['id_rol'] === 2) || 
                 (isset($_SESSION['rol']) && stripos($_SESSION['rol'], 'médic') !== false) ||
                 (isset($_SESSION['usuario']) && strtolower($_SESSION['usuario']) === 'mayra');

    if ($es_paciente) {
        $max_inactividad = TIEMPO_INACTIVIDAD_PACIENTE;
        $minutos_texto = '15';
    } elseif ($es_medico) {
        $max_inactividad = TIEMPO_INACTIVIDAD_MEDICO;
        $minutos_texto = '30';
    } else {
        $max_inactividad = TIEMPO_INACTIVIDAD_PERSONAL;
        $minutos_texto = '15';
    }

    if (isset($_SESSION['ultimo_acceso']) && ($ahora - $_SESSION['ultimo_acceso']) > $max_inactividad) {
        // Sesión expirada por inactividad
        $_SESSION = array();
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }

        // Expirar cookie remember_me en el cliente
        if (isset($_COOKIE['remember_me'])) {
            setcookie('remember_me', '', time() - 3600, [
                'path' => '/',
                'secure' => !$is_local,
                'httponly' => true,
                'samesite' => !$is_local ? 'None' : 'Lax'
            ]);
        }

        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            "error" => true,
            "status" => "error",
            "sesion_expirada" => true,
            "mensaje" => "La sesión ha expirado por tiempo de inactividad ($minutos_texto minutos sin uso)."
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }
    $_SESSION['ultimo_acceso'] = $ahora;
}

// SEGURIDAD INFORMÁTICA: CONTROL DE CORS Y CREDENCIALES
if (!empty($origin)) {
    header("Access-Control-Allow-Origin: $origin", true);
    header('Access-Control-Allow-Credentials: true', true);
}
