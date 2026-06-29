<?php
// API de Reporte de Citas Canceladas y No Asistidas
// RF40: El sistema deberá generar un reporte de citas canceladas y de pacientes que no asistieron

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../utils/Response.php';
require_once __DIR__ . '/../../middleware/auth.php';

validateMethod(['GET']);

verifyRole(['secretaria', 'medico', 'admin']);

$database = new Database();
$db = $database->getConnection();

$fechaDesde = $_GET['fecha_desde'] ?? date('Y-m-01');
$fechaHasta = $_GET['fecha_hasta'] ?? date('Y-m-t');
$establecimientoId = $_GET['establecimiento_id'] ?? null;

try {
    $query = "SELECT c.id, c.fecha, c.hora, c.estado, c.motivo, c.observaciones,
              p.dni as paciente_dni, p.nombres as paciente_nombres, p.apellidos as paciente_apellidos,
              p.telefono as paciente_telefono,
              m.nombres as medico_nombres, m.apellidos as medico_apellidos,
              e.nombre as establecimiento_nombre,
              esp.nombre as especialidad_nombre
              FROM citas c
              INNER JOIN pacientes p ON c.paciente_id = p.id
              INNER JOIN medicos m ON c.medico_id = m.id
              INNER JOIN establecimientos e ON c.establecimiento_id = e.id
              INNER JOIN especialidades esp ON c.especialidad_id = esp.id
              WHERE c.estado IN ('cancelada', 'no_asistio')
              AND c.fecha BETWEEN :fecha_desde AND :fecha_hasta";
    
    $params = [
        ':fecha_desde' => $fechaDesde,
        ':fecha_hasta' => $fechaHasta
    ];
    
    if ($establecimientoId) {
        $query .= " AND c.establecimiento_id = :establecimiento_id";
        $params[':establecimiento_id'] = $establecimientoId;
    }
    
    $query .= " ORDER BY c.fecha DESC, c.hora DESC";
    
    $stmt = $db->prepare($query);
    
    foreach ($params as $key => $value) {
        $stmt->bindParam($key, $value);
    }
    
    $stmt->execute();
    $citas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Resumen
    $resumen = [
        'total' => count($citas),
        'canceladas' => 0,
        'no_asistio' => 0
    ];
    
    foreach ($citas as $cita) {
        if ($cita['estado'] === 'cancelada') {
            $resumen['canceladas']++;
        } elseif ($cita['estado'] === 'no_asistio') {
            $resumen['no_asistio']++;
        }
    }
    
    Response::success('Reporte de citas canceladas y no asistidas generado exitosamente', [
        'periodo' => [
            'fecha_desde' => $fechaDesde,
            'fecha_hasta' => $fechaHasta
        ],
        'resumen' => $resumen,
        'citas' => $citas
    ]);
    
} catch (PDOException $e) {
    error_log('Reporte citas_canceladas error: ' . $e->getMessage());
    Response::error('Error en el servidor');
}
?>
