<?php
// C:\xampp\htdocs\consultorio\update_paciente.php

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

include 'conexion.php';

// Recibir los datos JSON enviados desde Angular
$data = json_decode(file_get_contents("php://input"), true);
$response = array('status' => 'error', 'message' => 'Solicitud inválida.');

// Auto-migración preventiva de columnas foto y teléfono
try {
    $conn->query("ALTER TABLE `pacientes` MODIFY COLUMN `telefono` VARCHAR(255) NULL DEFAULT NULL");
    $conn->query("ALTER TABLE `pacientes` MODIFY COLUMN `foto` MEDIUMTEXT NULL DEFAULT NULL");
} catch (Exception $e) {}

// Verificamos que existan los campos obligatorios del paciente y su identificador
if (isset($data['cedula'], $data['telefono'], $data['nombres'], $data['apellidos'], $data['fecha_nacimiento'])) {

    $cedula = trim($data['cedula']);
    $telefono_texto_plano = trim($data['telefono']);
    $telefono = encryptData($telefono_texto_plano); // Cifrado AES-256
    
    // Dirección (Cifrado AES-256 sensible)
    $direccion_plain = isset($data['direccion']) ? trim($data['direccion']) : '';
    $direccion = !empty($direccion_plain) ? encryptData($direccion_plain) : null;

    $email = isset($data['email']) ? trim($data['email']) : '';
    
    // Foto del rostro y soporte para eliminar o conservar existente
    $foto_recibida = isset($data['foto']) ? trim($data['foto']) : (isset($data['foto_rostro']) ? trim($data['foto_rostro']) : null);
    $eliminar_foto = (isset($data['eliminar_foto']) && ($data['eliminar_foto'] === true || $data['eliminar_foto'] === 1 || $data['eliminar_foto'] === '1')) || $foto_recibida === 'ELIMINAR';
    $foto = (!$eliminar_foto && !empty($foto_recibida)) ? $foto_recibida : null;

    $consentimiento_datos = isset($data['consentimiento_datos']) ? intval($data['consentimiento_datos']) : 0;

    $nombres = trim($data['nombres']);
    $apellidos = trim($data['apellidos']);
    $fecha_nacimiento = trim($data['fecha_nacimiento']);

    // Si el paciente quiere cambiar su clave desde su perfil
    $password_plain = isset($data['password']) ? trim($data['password']) : '';
    
    if (!empty($password_plain) && strlen($password_plain) >= 6) {
        $password_hash = password_hash($password_plain, PASSWORD_DEFAULT);
        
        $sql = "UPDATE pacientes SET 
                nombres = ?,
                apellidos = ?,
                fecha_nacimiento = ?,
                telefono = ?, 
                direccion = ?,
                email = ?,
                consentimiento_datos = ?,
                password = ?,
                password_cambiado = 1
                WHERE cedula = ?";
                
        $stmt = $conn->prepare($sql);
        if ($stmt !== false) {
            $stmt->bind_param("ssssssiss", $nombres, $apellidos, $fecha_nacimiento, $telefono, $direccion, $email, $consentimiento_datos, $password_hash, $cedula);
        }
    } else {
        $sql = "UPDATE pacientes SET 
                nombres = ?,
                apellidos = ?,
                fecha_nacimiento = ?,
                telefono = ?, 
                direccion = ?,
                email = ?,
                consentimiento_datos = ?
                WHERE cedula = ?";
                
        $stmt = $conn->prepare($sql);
        if ($stmt !== false) {
            $stmt->bind_param("ssssssis", $nombres, $apellidos, $fecha_nacimiento, $telefono, $direccion, $email, $consentimiento_datos, $cedula);
        }
    }

    if ($stmt === false) {
        $response['message'] = 'Error al preparar la consulta: ' . $conn->error;
    } else {

        if ($stmt->execute()) {
            // Sincronización de foto y biometría facial según acción
            if ($eliminar_foto) {
                $stmtDelFoto = $conn->prepare("UPDATE pacientes SET foto = NULL, foto_rostro = NULL, biometria_facial_activa = 0 WHERE cedula = ?");
                if ($stmtDelFoto) {
                    $stmtDelFoto->bind_param("s", $cedula);
                    $stmtDelFoto->execute();
                    $stmtDelFoto->close();
                }
            } elseif (!empty($foto)) {
                $updFacial = $conn->prepare("UPDATE pacientes SET foto = ?, foto_rostro = ?, biometria_facial_activa = 1, fecha_registro_facial = NOW() WHERE cedula = ?");
                if ($updFacial) {
                    $updFacial->bind_param("sss", $foto, $foto, $cedula);
                    $updFacial->execute();
                    $updFacial->close();
                }
            }

            // affected_rows puede ser 0 si el usuario no cambió nada físicamente
            $response = array(
                'status' => 'success',
                'message' => 'Información actualizada correctamente.'
            );
        } else {
            $response['message'] = 'Error al ejecutar la actualización: ' . $stmt->error;
        }
        $stmt->close();
    }
} else {
    $response['message'] = 'Faltan campos obligatorios (Cédula, Nombres, Apellidos, Fecha Nacimiento, Teléfono o Email).';
}

echo json_encode($response);
$conn->close();
?>