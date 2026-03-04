<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

include_once 'conexion.php';

// Obtener datos del cuerpo de la petición (JSON)
$data = json_decode(file_get_contents("php://input"));

if (!empty($data->id_disponibilidad) && !empty($data->id_medico) && !empty($data->fecha_dia) && !empty($data->hora_inicio) && !empty($data->hora_fin)) {

    $id_disponibilidad = $data->id_disponibilidad;
    $id_medico = $data->id_medico;
    $fecha_dia = $data->fecha_dia;
    $hora_inicio = $data->hora_inicio;
    $hora_fin = $data->hora_fin;

    $sql = "UPDATE disponibilidad 
            SET id_medico = ?, fecha_dia = ?, hora_inicio = ?, hora_fin = ? 
            WHERE id_disponibilidad = ?";

    if ($stmt = $conn->prepare($sql)) {
        // Enlazar parámetros: i s s s i (entero, string, string, string, entero)
        $stmt->bind_param("isssi", $id_medico, $fecha_dia, $hora_inicio, $hora_fin, $id_disponibilidad);

        if ($stmt->execute()) {
            echo json_encode(array("status" => "success", "message" => "Disponibilidad actualizada exitosamente."));
        } else {
            echo json_encode(array("status" => "error", "message" => "No se pudo actualizar la disponibilidad. Error: " . $stmt->error));
        }
        $stmt->close();
    } else {
        echo json_encode(array("status" => "error", "message" => "Error de preparación de consulta: " . $conn->error));
    }
} else {
    echo json_encode(array("status" => "error", "message" => "Faltan datos requeridos (ID, médico, fecha u horas)."));
}

$conn->close();
?>
