<?php
// API de Reporte de Citas por Día
// RF38: El sistema deberá generar un reporte de citas programadas por día

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../utils/Response.php';
require_once __DIR__ . '/../../middleware/auth.php';

validateMethod(['GET']);

verifyRole(['secretaria', 'medico', 'admin']);

$database = new Database();
$db = $database->getConnection();

$fecha = $_GET['fecha'] ?? date('Y-m-d');
$establecimientoId = $_GET['establecimiento_id'] ?? null;

try {
    $query = "SELECT c.id, c.fecha, c.hora, c.estado, c.motivo,
              p.dni as paciente_dni, p.nombres as paciente_nombres, p.apellidos as paciente_apellidos,
              m.nombres as medico_nombres, m.apellidos as medico_apellidos,
              e.nombre as establecimiento_nombre,
              esp.nombre as especialidad_nombre
              FROM citas c
              INNER JOIN pacientes p ON c.paciente_id = p.id
              INNER JOIN medicos m ON c.medico_id = m.id
              INNER JOIN establecimientos e ON c.establecimiento_id = e.id
              INNER JOIN especialidades esp ON c.especialidad_id = esp.id
              WHERE c.fecha = :fecha";
    
    $params = [':fecha' => $fecha];
    
    if ($establecimientoId) {
        $query .= " AND c.establecimiento_id = :establecimiento_id";
        $params[':establecimiento_id'] = $establecimientoId;
    }
    
    $query .= " ORDER BY c.hora ASC";
    
    $stmt = $db->prepare($query);
    
    foreach ($params as $key => $value) {
        $stmt->bindParam($key, $value);
    }
    
    $stmt->execute();
    $citas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Resumen por estado
    $resumen = [
        'total' => count($citas),
        'programadas' => 0,
        'confirmadas' => 0,
        'atendidas' => 0,
        'no_asistio' => 0,
        'canceladas' => 0
    ];
    
    foreach ($citas as $cita) {
        if (isset($resumen[$cita['estado']])) {
            $resumen[$cita['estado']]++;
        }
    }
    
    Response::success('Reporte de citas por día generado exitosamente', [
        'fecha' => $fecha,
        'resumen' => $resumen,
        'citas' => $citas
    ]);
    
} catch (PDOException $e) {
    error_log('Reporte citas_dia error: ' . $e->getMessage());
    Response::error('Error en el servidor');
}
?>
