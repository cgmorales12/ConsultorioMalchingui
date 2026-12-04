<?php
/**
 * actualizar_estado_consultorio.php
 * 
 * Permite al personal del consultorio cambiar en tiempo real el estado de atención:
 * 1. 'aperturar': Cambia estado a abierto y registra la hora real de llegada/apertura.
 * 2. 'cerrar': Cambia estado a cerrado y registra la hora real de cierre anticipado/habitual.
 * 3. 'guardar_configuracion': Actualiza horarios habituales, horarios especiales de fin de semana,
 *     atención en feriados y avisos de no atención, sincronizando automáticamente toda la plataforma.
 */

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

include 'conexion.php';

// Zona horaria de Ecuador para registrar horas exactas
date_default_timezone_set('America/Guayaquil');

$inputRaw = file_get_contents("php://input");
$data = json_decode($inputRaw, true) ?: $_POST;

if (!$data || empty($data['accion'])) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Parámetros no válidos. Se requiere especificar la acción.'
    ], JSON_UNESCAPED_UNICODE);
    exit();
}

$accion = $data['accion'];
$usuario = !empty($data['usuario']) ? trim($data['usuario']) : 'Personal';
$hora_actual = date('h:i A'); // Formato: 08:00 AM

$response = ['status' => 'error', 'message' => 'Acción no reconocida.'];

try {
    if ($accion === 'aperturar') {
        $id_medico = !empty($data['id_medico']) ? intval($data['id_medico']) : null;

        // Obtener fechas y horas enviadas o inferir de la fecha actual
        $fecha_apertura = !empty($data['fecha_apertura']) ? trim($data['fecha_apertura']) : date('Y-m-d');
        $fecha_cierre = !empty($data['fecha_cierre']) ? trim($data['fecha_cierre']) : $fecha_apertura;
        $hora_apertura_raw = !empty($data['hora_apertura']) ? trim($data['hora_apertura']) : date('H:i');
        $hora_cierre_raw = !empty($data['hora_cierre']) ? trim($data['hora_cierre']) : '18:00';

        // Si no se proporcionó id_medico, buscar en disponibilidad activa, estado actual o primer médico activo
        if (!$id_medico) {
            $checkDisp = $conn->query("SELECT id_medico FROM `disponibilidad` WHERE COALESCE(`fecha_fin`, `fecha_dia`) >= CURDATE() AND (`confirmada_por_medico` = 1 OR `confirmada_por_medico` IS NULL) ORDER BY fecha_dia ASC LIMIT 1");
            if ($checkDisp && $rowD = $checkDisp->fetch_assoc()) {
                $id_medico = intval($rowD['id_medico']);
            } else {
                $checkEst = $conn->query("SELECT id_medico FROM `estado_consultorio` WHERE id = 1 LIMIT 1");
                if ($checkEst && $rowE = $checkEst->fetch_assoc()) {
                    if (!empty($rowE['id_medico'])) $id_medico = intval($rowE['id_medico']);
                }
            }
            if (!$id_medico) {
                $qMed = $conn->query("SELECT id_medico FROM `medicos` WHERE estado = 'activo' OR estado = 1 ORDER BY id_medico ASC LIMIT 1");
                if ($qMed && $rMed = $qMed->fetch_assoc()) {
                    $id_medico = intval($rMed['id_medico']);
                }
            }
        }

        // Si no se especificaron fecha/hora de cierre, buscar disponibilidad activa del médico
        if (empty($data['fecha_cierre']) || empty($data['hora_cierre'])) {
            $qDisp = $conn->query("SELECT fecha_dia, COALESCE(fecha_fin, fecha_dia) as f_fin, hora_inicio, hora_fin 
                                   FROM `disponibilidad` 
                                   WHERE COALESCE(fecha_fin, fecha_dia) >= CURDATE() 
                                   ORDER BY fecha_dia ASC LIMIT 1");
            if ($qDisp && $rD = $qDisp->fetch_assoc()) {
                if (empty($data['fecha_apertura'])) $fecha_apertura = $rD['fecha_dia'];
                if (empty($data['fecha_cierre'])) $fecha_cierre = $rD['f_fin'];
                if (empty($data['hora_apertura'])) $hora_apertura_raw = $rD['hora_inicio'];
                if (empty($data['hora_cierre'])) $hora_cierre_raw = $rD['hora_fin'];
            }
        }

        // Funciones auxiliares para formateo a 12h y 24h
        $to12h = function($hStr) {
            $ts = strtotime("2000-01-01 " . trim($hStr));
            return $ts ? date('h:i A', $ts) : $hStr;
        };
        $to24h = function($hStr) {
            $ts = strtotime("2000-01-01 " . trim($hStr));
            return $ts ? date('H:i', $ts) : $hStr;
        };

        $hora_apertura_12 = $to12h($hora_apertura_raw);
        $hora_apertura_24 = $to24h($hora_apertura_raw);
        $hora_cierre_12 = $to12h($hora_cierre_raw);
        $hora_cierre_24 = $to24h($hora_cierre_raw);

        // Nombres en español
        $dias_es = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];
        $meses_es = [1 => 'Ene', 2 => 'Feb', 3 => 'Mar', 4 => 'Abr', 5 => 'May', 6 => 'Jun', 7 => 'Jul', 8 => 'Ago', 9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dic'];

        $ts_ini = strtotime($fecha_apertura);
        $ts_fin = strtotime($fecha_cierre);

        $diaNom1 = $dias_es[date('w', $ts_ini)];
        $diaNum1 = date('j', $ts_ini);
        $mesNom1 = $meses_es[date('n', $ts_ini)];

        $diaNom2 = $dias_es[date('w', $ts_fin)];
        $diaNum2 = date('j', $ts_fin);
        $mesNom2 = $meses_es[date('n', $ts_fin)];

        if ($fecha_apertura === $fecha_cierre) {
            $horario_generado = "$diaNom1 $diaNum1 de $mesNom1: $hora_apertura_12 - $hora_cierre_12";
        } else {
            $horario_generado = "Desde el $diaNom1 $diaNum1 de $mesNom1 ($hora_apertura_12) hasta el $diaNom2 $diaNum2 de $mesNom2 ($hora_cierre_12)";
        }

        // Si se envió un horario_habitual personalizado no vacío, respetarlo
        if (!empty($data['horario_habitual'])) {
            $horario_generado = trim($data['horario_habitual']);
        }

        // AUTOMATIZACIÓN CLAVE: Registrar o actualizar la disponibilidad del médico asignado para la jornada
        if ($id_medico && $fecha_apertura) {
            try {
                $h_ini = $hora_apertura_24 ?: '08:00';
                $h_fin = substr($hora_cierre_24, 0, 5) ?: '18:00';
                if (strlen($h_ini) === 5) $h_ini .= ':00';
                if (strlen($h_fin) === 5) $h_fin .= ':00';
                $f_fin = (!empty($fecha_cierre) && $fecha_cierre >= $fecha_apertura) ? $fecha_cierre : $fecha_apertura;

                $chk_ff = $conn->query("SHOW COLUMNS FROM `disponibilidad` LIKE 'fecha_fin'");
                if ($chk_ff && $chk_ff->num_rows > 0) {
                    $conn->query("INSERT INTO disponibilidad (id_medico, fecha_dia, fecha_fin, hora_inicio, hora_fin, confirmada_por_medico) 
                                  VALUES ($id_medico, '$fecha_apertura', '$f_fin', '$h_ini', '$h_fin', 1)
                                  ON DUPLICATE KEY UPDATE fecha_fin = '$f_fin', hora_inicio = '$h_ini', hora_fin = '$h_fin', confirmada_por_medico = 1");
                } else {
                    $conn->query("INSERT INTO disponibilidad (id_medico, fecha_dia, hora_inicio, hora_fin, confirmada_por_medico) 
                                  VALUES ($id_medico, '$fecha_apertura', '$h_ini', '$h_fin', 1)
                                  ON DUPLICATE KEY UPDATE hora_inicio = '$h_ini', hora_fin = '$h_fin', confirmada_por_medico = 1");
                }
            } catch (Exception $e_disp) {
                error_log("Error al sincronizar disponibilidad en apertura: " . $e_disp->getMessage());
            }
        }

        // Garantizar existencia de registro en tabla
        $stmtIns = $conn->prepare("INSERT IGNORE INTO `estado_consultorio` (`id`, `esta_abierto`, `hora_apertura_real`) VALUES (1, 1, ?)");
        if ($stmtIns) {
            $stmtIns->bind_param("s", $hora_apertura_12);
            $stmtIns->execute();
            $stmtIns->close();
        }

        $stmt = $conn->prepare("UPDATE `estado_consultorio` SET 
            `esta_abierto` = 1, 
            `id_medico` = ?,
            `hora_apertura_real` = ?, 
            `fecha_apertura_programada` = ?,
            `hora_apertura_programada` = ?,
            `fecha_cierre_programada` = ?,
            `hora_cierre_programada` = ?,
            `horario_habitual` = ?,
            `no_atencion_activo` = 0, 
            `usuario_actualizacion` = ? 
            WHERE `id` = 1");
        
        if ($stmt) {
            $stmt->bind_param("isssssss", $id_medico, $hora_apertura_12, $fecha_apertura, $hora_apertura_24, $fecha_cierre, $hora_cierre_12, $horario_generado, $usuario);
            $stmt->execute();
            $stmt->close();
        }

        // Obtener nombre del médico asignado para la respuesta
        $medico_nombre = '';
        if ($id_medico) {
            $stmtM = $conn->prepare("SELECT nombres, apellidos, especialidad FROM `medicos` WHERE id_medico = ? LIMIT 1");
            if ($stmtM) {
                $idMedInt = intval($id_medico);
                $stmtM->bind_param("i", $idMedInt);
                $stmtM->execute();
                $resM = $stmtM->get_result();
                if ($resM && $rowM = $resM->fetch_assoc()) {
                    $medico_nombre = "Dr(a). " . trim($rowM['nombres'] . ' ' . $rowM['apellidos']) . " (" . $rowM['especialidad'] . ")";
                }
                $stmtM->close();
            }
        }

        $response = [
            'status' => 'success',
            'message' => "Consultorio aperturado exitosamente con " . ($medico_nombre ?: 'el médico de turno') . ". Horario establecido: $horario_generado.",
            'hora_registrada' => $hora_apertura_12,
            'fecha_apertura' => $fecha_apertura,
            'fecha_cierre' => $fecha_cierre,
            'horario_generado' => $horario_generado,
            'id_medico' => $id_medico,
            'medico_nombre' => $medico_nombre,
            'esta_abierto' => true
        ];

    } elseif ($accion === 'cerrar') {
        // Registrar cierre y fijar hora de cierre
        $hora_cierre = !empty($data['hora_cierre']) ? trim($data['hora_cierre']) : $hora_actual;
        $fecha_actual = date('Y-m-d');
        $hora_cierre_24 = date('H:i');

        // Garantizar existencia de registro en tabla
        $stmtInsC = $conn->prepare("INSERT IGNORE INTO `estado_consultorio` (`id`, `esta_abierto`, `hora_cierre_real`) VALUES (1, 0, ?)");
        if ($stmtInsC) {
            $stmtInsC->bind_param("s", $hora_cierre);
            $stmtInsC->execute();
            $stmtInsC->close();
        }

        $horario_defecto = 'Lunes a Viernes: 08:00 AM - 18:00 PM | Sábados: 09:00 AM - 14:00 PM';
        $stmt = $conn->prepare("UPDATE `estado_consultorio` SET 
            `esta_abierto` = 0, 
            `hora_cierre_real` = ?, 
            `fecha_cierre_programada` = ?,
            `hora_cierre_programada` = ?,
            `horario_habitual` = ?,
            `no_atencion_activo` = 0,
            `usuario_actualizacion` = ? 
            WHERE `id` = 1");
        
        if ($stmt) {
            $stmt->bind_param("sssss", $hora_cierre, $fecha_actual, $hora_cierre_24, $horario_defecto, $usuario);
            $stmt->execute();
            $stmt->close();
        }

        // Automatización: Al cerrar el consultorio, archivar y depurar registros de días pasados
        try {
            $conn->query("CREATE TABLE IF NOT EXISTS historial_disponibilidad (
                id_historial INT AUTO_INCREMENT PRIMARY KEY,
                id_disponibilidad_original INT,
                id_medico INT,
                fecha_dia DATE,
                hora_inicio TIME,
                hora_fin TIME,
                confirmada_por_medico TINYINT,
                fecha_archivado DATETIME DEFAULT CURRENT_TIMESTAMP
            )");

            $chk_ff = $conn->query("SHOW COLUMNS FROM `disponibilidad` LIKE 'fecha_fin'");
            $has_ff = ($chk_ff && $chk_ff->num_rows > 0);

            // Archivar registros pasados cuyo turno completo haya concluido
            if ($has_ff) {
                $conn->query("INSERT INTO historial_disponibilidad (id_disponibilidad_original, id_medico, fecha_dia, fecha_fin, hora_inicio, hora_fin, confirmada_por_medico)
                              SELECT id_disponibilidad, id_medico, fecha_dia, fecha_fin, hora_inicio, hora_fin, confirmada_por_medico
                              FROM disponibilidad
                              WHERE COALESCE(fecha_fin, fecha_dia) < CURDATE()");
                $conn->query("DELETE FROM disponibilidad WHERE COALESCE(fecha_fin, fecha_dia) < CURDATE()");
            } else {
                $conn->query("INSERT INTO historial_disponibilidad (id_disponibilidad_original, id_medico, fecha_dia, hora_inicio, hora_fin, confirmada_por_medico)
                              SELECT id_disponibilidad, id_medico, fecha_dia, hora_inicio, hora_fin, confirmada_por_medico
                              FROM disponibilidad
                              WHERE fecha_dia < CURDATE()");
                $conn->query("DELETE FROM disponibilidad WHERE fecha_dia < CURDATE()");
            }
        } catch (Exception $ex) {
            error_log("Error al archivar disponibilidad al cerrar: " . $ex->getMessage());
        }

        $response = [
            'status' => 'success',
            'message' => "Consultorio marcado como cerrado a las $hora_cierre.",
            'hora_registrada' => $hora_cierre,
            'esta_abierto' => false
        ];

    } elseif ($accion === 'guardar_configuracion') {
        // Actualizar horarios habituales, especiales, feriados y avisos
        $horario_habitual = !empty($data['horario_habitual']) ? trim($data['horario_habitual']) : 'Lunes a Viernes: 08:00 AM - 18:00 PM | Sábados: 09:00 AM - 14:00 PM';
        $hora_cierre_programada = !empty($data['hora_cierre_programada']) ? trim($data['hora_cierre_programada']) : '18:00 PM';
        $horario_especial_activo = !empty($data['horario_especial_activo']) ? 1 : 0;
        $horario_especial_texto = !empty($data['horario_especial_texto']) ? trim($data['horario_especial_texto']) : 'Sábado de 10:00 AM a Domingo 12:00 PM';
        $es_feriado_activo = !empty($data['es_feriado_activo']) ? 1 : 0;
        $mensaje_feriado = !empty($data['mensaje_feriado']) ? trim($data['mensaje_feriado']) : 'Atendiendo con normalidad este feriado';
        $no_atencion_activo = !empty($data['no_atencion_activo']) ? 1 : 0;
        $mensaje_no_atencion = !empty($data['mensaje_no_atencion']) ? trim($data['mensaje_no_atencion']) : 'Aviso: Esta semana no habrá atención presencial';

        $id_medico = !empty($data['id_medico']) ? intval($data['id_medico']) : null;
        $fecha_apertura_programada = !empty($data['fecha_apertura_programada']) ? trim($data['fecha_apertura_programada']) : null;
        $hora_apertura_programada = !empty($data['hora_apertura_programada']) ? trim($data['hora_apertura_programada']) : '08:00';
        $fecha_cierre_programada = !empty($data['fecha_cierre_programada']) ? trim($data['fecha_cierre_programada']) : null;

        $fecha_apertura_feriado = !empty($data['fecha_apertura_feriado']) ? trim($data['fecha_apertura_feriado']) : null;
        $hora_apertura_feriado = !empty($data['hora_apertura_feriado']) ? trim($data['hora_apertura_feriado']) : '08:00';
        $fecha_cierre_feriado = !empty($data['fecha_cierre_feriado']) ? trim($data['fecha_cierre_feriado']) : null;
        $hora_cierre_feriado = !empty($data['hora_cierre_feriado']) ? trim($data['hora_cierre_feriado']) : '14:00';

        $stmt = $conn->prepare("UPDATE `estado_consultorio` SET 
            `id_medico` = ?,
            `fecha_apertura_programada` = ?,
            `hora_apertura_programada` = ?,
            `fecha_cierre_programada` = ?,
            `hora_cierre_programada` = ?,
            `fecha_apertura_feriado` = ?,
            `hora_apertura_feriado` = ?,
            `fecha_cierre_feriado` = ?,
            `hora_cierre_feriado` = ?,
            `horario_habitual` = ?,
            `horario_especial_activo` = ?,
            `horario_especial_texto` = ?,
            `es_feriado_activo` = ?,
            `mensaje_feriado` = ?,
            `no_atencion_activo` = ?,
            `mensaje_no_atencion` = ?,
            `usuario_actualizacion` = ?
            WHERE `id` = 1");

        if ($stmt) {
            $stmt->bind_param("isssssssssisisiss", 
                $id_medico,
                $fecha_apertura_programada,
                $hora_apertura_programada,
                $fecha_cierre_programada,
                $hora_cierre_programada,
                $fecha_apertura_feriado,
                $hora_apertura_feriado,
                $fecha_cierre_feriado,
                $hora_cierre_feriado,
                $horario_habitual, 
                $horario_especial_activo, 
                $horario_especial_texto, 
                $es_feriado_activo, 
                $mensaje_feriado, 
                $no_atencion_activo, 
                $mensaje_no_atencion, 
                $usuario
            );
            $stmt->execute();
            $stmt->close();

            // Automatización: Si se seleccionó médico, garantizar disponibilidad activa para las fechas configuradas
            if ($id_medico && $fecha_apertura_programada) {
                try {
                    $h_ini = $hora_apertura_programada ?: '08:00';
                    $h_fin = substr($hora_cierre_programada, 0, 5) ?: '18:00';
                    if (strlen($h_ini) === 5) $h_ini .= ':00';
                    if (strlen($h_fin) === 5) $h_fin .= ':00';
                    $f_fin = (!empty($fecha_cierre_programada) && $fecha_cierre_programada >= $fecha_apertura_programada) ? $fecha_cierre_programada : $fecha_apertura_programada;

                    $chk_ff = $conn->query("SHOW COLUMNS FROM `disponibilidad` LIKE 'fecha_fin'");
                    if ($chk_ff && $chk_ff->num_rows > 0) {
                        $conn->query("INSERT INTO disponibilidad (id_medico, fecha_dia, fecha_fin, hora_inicio, hora_fin, confirmada_por_medico) 
                                      VALUES ($id_medico, '$fecha_apertura_programada', '$f_fin', '$h_ini', '$h_fin', 1)
                                      ON DUPLICATE KEY UPDATE fecha_fin = '$f_fin', hora_inicio = '$h_ini', hora_fin = '$h_fin', confirmada_por_medico = 1");
                    } else {
                        $conn->query("INSERT INTO disponibilidad (id_medico, fecha_dia, hora_inicio, hora_fin, confirmada_por_medico) 
                                      VALUES ($id_medico, '$fecha_apertura_programada', '$h_ini', '$h_fin', 1)
                                      ON DUPLICATE KEY UPDATE hora_inicio = '$h_ini', hora_fin = '$h_fin', confirmada_por_medico = 1");
                    }
                } catch (Exception $e_disp) {
                    error_log("Error al sincronizar disponibilidad de médico en estado_consultorio: " . $e_disp->getMessage());
                }
            }

            // SINCRONIZACIÓN GLOBAL: Actualizar automáticamente la sección 'direccion_horarios' en 'info_portal'
            $texto_horario_portal = $horario_especial_activo 
                ? ($horario_habitual . "\n★ HORARIO ESPECIAL: " . $horario_especial_texto)
                : $horario_habitual;

            $res_portal = $conn->query("SELECT `contenido_json` FROM `info_portal` WHERE `seccion` = 'direccion_horarios' LIMIT 1");
            if ($res_portal && $res_portal->num_rows > 0) {
                $row_p = $res_portal->fetch_assoc();
                $cont_p = json_decode($row_p['contenido_json'], true) ?: [];
                $cont_p['horarios'] = $texto_horario_portal;
                $nuevo_json = json_encode($cont_p, JSON_UNESCAPED_UNICODE);

                $upd_portal = $conn->prepare("UPDATE `info_portal` SET `contenido_json` = ? WHERE `seccion` = 'direccion_horarios'");
                if ($upd_portal) {
                    $upd_portal->bind_param("s", $nuevo_json);
                    $upd_portal->execute();
                    $upd_portal->close();
                }
            }

            $response = [
                'status' => 'success',
                'message' => 'Configuración de horarios y avisos guardada y sincronizada globalmente.',
                'horario_sincronizado' => $texto_horario_portal
            ];
        } else {
            $response['message'] = "Error al guardar configuración: " . $conn->error;
        }
    }

} catch (Exception $e) {
    $response['message'] = "Excepción en el servidor: " . $e->getMessage();
}

echo json_encode($response, JSON_UNESCAPED_UNICODE);
$conn->close();
?>
