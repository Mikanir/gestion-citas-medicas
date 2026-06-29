<?php
// API de Reporte de Citas Atendidas por Médico
// RF39: El sistema deberá generar un reporte de citas atendidas por médico

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../utils/Response.php';
require_once __DIR__ . '/../../middleware/auth.php';

validateMethod(['GET']);

verifyRole(['secretaria', 'medico', 'admin']);

$database = new Database();
$db = $database->getConnection();

$fechaDesde = $_GET['fecha_desde'] ?? date('Y-m-01'); // Primer día del mes actual
$fechaHasta = $_GET['fecha_hasta'] ?? date('Y-m-t'); // Último día del mes actual
$medicoId = $_GET['medico_id'] ?? null;

try {
    $query = "SELECT m.id as medico_id, m.nombres as medico_nombres, m.apellidos as medico_apellidos, m.cmp,
              COUNT(c.id) as total_citas,
              SUM(CASE WHEN c.estado = 'atendida' THEN 1 ELSE 0 END) as citas_atendidas,
              SUM(CASE WHEN c.estado = 'no_asistio' THEN 1 ELSE 0 END) as citas_no_asistio,
              SUM(CASE WHEN c.estado = 'cancelada' THEN 1 ELSE 0 END) as citas_canceladas
              FROM medicos m
              LEFT JOIN citas c ON m.id = c.medico_id 
                  AND c.fecha BETWEEN :fecha_desde AND :fecha_hasta
              WHERE 1=1";
    
    $params = [
        ':fecha_desde' => $fechaDesde,
        ':fecha_hasta' => $fechaHasta
    ];
    
    if ($medicoId) {
        $query .= " AND m.id = :medico_id";
        $params[':medico_id'] = $medicoId;
    }
    
    $query .= " GROUP BY m.id ORDER BY m.apellidos, m.nombres";
    
    $stmt = $db->prepare($query);
    
    foreach ($params as $key => $value) {
        $stmt->bindParam($key, $value);
    }
    
    $stmt->execute();
    $reporte = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    Response::success('Reporte de citas por médico generado exitosamente', [
        'periodo' => [
            'fecha_desde' => $fechaDesde,
            'fecha_hasta' => $fechaHasta
        ],
        'reporte' => $reporte
    ]);
    
} catch (PDOException $e) {
    error_log('Reporte citas_medico error: ' . $e->getMessage());
    Response::error('Error en el servidor');
}
?>
