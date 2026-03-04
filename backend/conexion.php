<?php
/**
 * conexion.php
 * 
 * Este archivo gestiona la conexión centralizada a la base de datos MySQL 'luz_y_vida_db'.
 * Se utiliza en todos los scripts del sistema para interactuar con los datos.
 */

// Credenciales de conexión
define('DB_SERVER', 'localhost');
define('DB_USER', 'root');     // Usuario por defecto de XAMPP
define('DB_PASS', '');         // Contraseña por defecto de XAMPP (vacía)
define('DB_NAME', 'luz_y_vida_db');

// Intentar conectar a la base de datos
$conn = new mysqli(DB_SERVER, DB_USER, DB_PASS, DB_NAME);

// Verificar si hubo error en la conexión
if ($conn->connect_error) {
    // Si falla, responder con JSON para alertar al frontend
    header('Access-Control-Allow-Origin: *');
    header('Content-Type: application/json');

    $response = array(
        'status' => 'error',
        'message' => 'Fallo al conectar con la base de datos: ' . $conn->connect_error
    );
    echo json_encode($response);
    exit();
}

// Establecer codificación de caracteres UTF-8
$conn->set_charset("utf8");

// ==========================================
// SEGURIDAD INFORMÁTICA: FUNCIONES DE CIFRADO (AES-256-CBC)
// ==========================================

// Claves de cifrado para AES-256 (En producción, estas deberían estar en variables de entorno o un archivo config separado)
define('ENCRYPTION_KEY', 'LaV1d4YLaLuzC0nsultor1o2024#@Key'); // Clave secreta fuerte
define('ENCRYPTION_IV', '1234567890123456'); // Vector de inicialización (16 bytes para AES)
define('ENCRYPTION_METHOD', 'aes-256-cbc');

/**
 * Función para cifrar información sensible usando AES-256
 * @param string $data Dato en texto plano a cifrar (ej: teléfono, dirección)
 * @return string Dato cifrado en base64
 */
function encryptData($data) {
    if (empty($data)) return null;
    $encrypted = openssl_encrypt($data, ENCRYPTION_METHOD, ENCRYPTION_KEY, 0, ENCRYPTION_IV);
    return base64_encode($encrypted); // Retornamos en base64 para guardarlo en la DB sin problemas de caracteres
}

/**
 * Función para descifrar información sensible almacenada
 * @param string $data Dato cifrado en base64 (desde la DB)
 * @return string Dato en texto plano
 */
function decryptData($data) {
    if (empty($data)) return null;
    $decoded = base64_decode($data);
    return openssl_decrypt($decoded, ENCRYPTION_METHOD, ENCRYPTION_KEY, 0, ENCRYPTION_IV);
}

?>