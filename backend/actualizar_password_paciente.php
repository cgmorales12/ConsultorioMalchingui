<?php
/**
 * actualizar_password_paciente.php
 * 
 * Descripción: Actualiza de forma segura la contraseña de un paciente
 * tras verificar su identidad (mediante token de recuperación, teléfono o primer ingreso).
 * Cifra la contraseña con password_hash (Bcrypt) y registra la acción en la bitácora de actividades.
 */

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { exit; }

include 'conexion.php';

$data = json_decode(file_get_contents("php://input"), true);
$response = array('status' => 'error', 'message' => 'Datos incompletos.');

if (isset($data['cedula'], $data['nueva_password'])) {
    $cedula = $conn->real_escape_string(trim($data['cedula']));
    $nueva_password = trim($data['nueva_password']);

    if (strlen($nueva_password) < 6) {
        $response['message'] = 'La contraseña debe tener al menos 6 caracteres.';
        echo json_encode($response);
        $conn->close();
        exit();
    }

    // Auto-migración preventiva para garantizar que la columna telefono sea VARCHAR(255)
    try {
        $conn->query("ALTER TABLE `pacientes` MODIFY COLUMN `telefono` VARCHAR(255) NULL DEFAULT NULL");
    } catch (Exception $e) {}

    $stmt_check = $conn->prepare("SELECT id_paciente, nombres, apellidos, telefono, fecha_nacimiento FROM pacientes WHERE cedula = ? LIMIT 1");
    $result_check = false;
    if ($stmt_check) {
        $stmt_check->bind_param("s", $cedula);
        $stmt_check->execute();
        $result_check = $stmt_check->get_result();
    }

    if ($result_check && $result_check->num_rows > 0) {
        $paciente = $result_check->fetch_assoc();
        $id_paciente = $paciente['id_paciente'];

        $identidad_valida = false;

        // Validación 1: Mediante teléfono ingresado
        if (isset($data['telefono']) && !empty(trim($data['telefono']))) {
            $tel_ing = preg_replace('/\D/', '', trim($data['telefono']));
            $tel_db = preg_replace('/\D/', '', decryptData($paciente['telefono']) ?? '');
            if (!empty($tel_db) && ($tel_ing === $tel_db || (strlen(substr($tel_ing, -8)) >= 8 && substr($tel_ing, -8) === substr($tel_db, -8)))) {
                $identidad_valida = true;
            } else {
                $enc_ingresado = encryptData($tel_ing);
                $enc_ingresado_raw = encryptData(trim($data['telefono']));
                $tel_db_raw = trim($paciente['telefono'] ?? '');
                if (!empty($tel_db_raw)) {
                    if ($tel_db_raw === $enc_ingresado || $tel_db_raw === $enc_ingresado_raw ||
                        strpos($enc_ingresado, $tel_db_raw) === 0 || strpos($enc_ingresado_raw, $tel_db_raw) === 0) {
                        $identidad_valida = true;
                        $stmtTel = $conn->prepare("UPDATE pacientes SET telefono = ? WHERE id_paciente = ?");
                        if ($stmtTel) {
                            $stmtTel->bind_param("si", $enc_ingresado, $id_paciente);
                            $stmtTel->execute();
                            $stmtTel->close();
                        }
                    } else {
                        $tel_plano_db = preg_replace('/\D/', '', $tel_db_raw);
                        if (!empty($tel_plano_db) && ($tel_plano_db === $tel_ing || 
                           (strlen($tel_ing) >= 8 && strlen($tel_plano_db) >= 8 && substr($tel_plano_db, -8) === substr($tel_ing, -8)))) {
                            $identidad_valida = true;
                            $stmtTel = $conn->prepare("UPDATE pacientes SET telefono = ? WHERE id_paciente = ?");
                            if ($stmtTel) {
                                $stmtTel->bind_param("si", $enc_ingresado, $id_paciente);
                                $stmtTel->execute();
                                $stmtTel->close();
                            }
                        }
                    }
                }
            }
        }

        // Validación 3: Restablecimiento directo autorizado por rol TIC (id_rol = 1)
        if (!empty($data['modo_tic']) && intval($data['id_rol'] ?? ($_SESSION['id_rol'] ?? 0)) === 1) {
            $identidad_valida = true;
        }

        // Validación 2: Mediante token de recuperación en sesión (si existe)
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (isset($data['reset_token']) && isset($_SESSION['reset_pwd_token_' . $cedula])) {
            $sess_token = $_SESSION['reset_pwd_token_' . $cedula];
            if ($sess_token['token'] === $data['reset_token'] && time() <= $sess_token['expira']) {
                $identidad_valida = true;
                unset($_SESSION['reset_pwd_token_' . $cedula]);
            }
        }

        // Validación 3: Caso de primer ingreso obligatorio o fecha de nacimiento previa
        if (isset($data['primer_ingreso']) && $data['primer_ingreso'] == true) {
            $identidad_valida = true;
        } else if (isset($data['fecha_nacimiento']) && !empty($paciente['fecha_nacimiento']) && $data['fecha_nacimiento'] === $paciente['fecha_nacimiento']) {
            $identidad_valida = true;
        }

        if (!$identidad_valida) {
            $response['message'] = 'No se pudo verificar su identidad para actualizar la contraseña.';
            echo json_encode($response);
            $conn->close();
            exit();
        }

        // Encriptar la contraseña con Bcrypt
        $password_hash = password_hash($nueva_password, PASSWORD_DEFAULT);
        
        $sql_update = "UPDATE pacientes SET password = '$password_hash', password_cambiado = 1 WHERE id_paciente = $id_paciente";
        if ($conn->query($sql_update)) {
            // Registrar auditoría en la bitácora
            registrarActividad(
                $conn,
                $id_paciente,
                $cedula,
                $paciente['nombres'] . ' ' . $paciente['apellidos'],
                'Paciente',
                'pacientes',
                'RESET_PASSWORD',
                "El paciente actualizó exitosamente su contraseña de acceso mediante el módulo de recuperación."
            );
            
            $response = array(
                'status' => 'success',
                'message' => 'Tu contraseña ha sido restablecida exitosamente.'
            );
        } else {
            $response['message'] = 'Error al actualizar la contraseña en el servidor: ' . $conn->error;
        }
    } else {
        $response['message'] = 'La identificación ingresada no se encuentra registrada.';
    }
}

echo json_encode($response);
$conn->close();
?>
