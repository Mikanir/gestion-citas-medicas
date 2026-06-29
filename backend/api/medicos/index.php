<?php
// API de Médicos
// RF09: El sistema deberá permitir al paciente consultar los médicos disponibles según la especialidad y el establecimiento seleccionado

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../utils/Response.php';
require_once __DIR__ . '/../../middleware/auth.php';

validateMethod(['GET']);

verifyRole(['paciente', 'secretaria', 'medico', 'admin']);

$database = new Database();
$db = $database->getConnection();

$especialidadId = $_GET['especialidad_id'] ?? null;
$establecimientoId = $_GET['establecimiento_id'] ?? null;

try {
    $query = "SELECT DISTINCT m.id, m.nombres, m.apellidos, m.cmp, m.telefono, m.email, m.activo
              FROM medicos m
              INNER JOIN medico_especialidad me ON m.id = me.medico_id
              INNER JOIN medico_establecimiento mee ON m.id = mee.medico_id
              WHERE m.activo = 1 
              AND me.activa = 1 
              AND mee.activa = 1";
    
    $params = [];
    
    if ($especialidadId) {
        $query .= " AND me.especialidad_id = :especialidad_id";
        $params[':especialidad_id'] = $especialidadId;
    }
    
    if ($establecimientoId) {
        $query .= " AND mee.establecimiento_id = :establecimiento_id";
        $params[':establecimiento_id'] = $establecimientoId;
    }
    
    $query .= " ORDER BY m.apellidos, m.nombres";
    
    $stmt = $db->prepare($query);
    
    foreach ($params as $key => $value) {
        $stmt->bindParam($key, $value);
    }
    
    $stmt->execute();
    
    $medicos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Agregar especialidades y establecimientos de cada médico
    foreach ($medicos as &$medico) {
        // Obtener especialidades del médico
        $queryEsp = "SELECT e.id, e.nombre 
                     FROM especialidades e
                     INNER JOIN medico_especialidad me ON e.id = me.especialidad_id
                     WHERE me.medico_id = :medico_id AND me.activa = 1";
        $stmtEsp = $db->prepare($queryEsp);
        $stmtEsp->bindParam(':medico_id', $medico['id']);
        $stmtEsp->execute();
        $medico['especialidades'] = $stmtEsp->fetchAll(PDO::FETCH_ASSOC);
        
        // Obtener establecimientos del médico
        $queryEst = "SELECT e.id, e.nombre, e.tipo 
                     FROM establecimientos e
                     INNER JOIN medico_establecimiento mee ON e.id = mee.establecimiento_id
                     WHERE mee.medico_id = :medico_id AND mee.activa = 1";
        $stmtEst = $db->prepare($queryEst);
        $stmtEst->bindParam(':medico_id', $medico['id']);
        $stmtEst->execute();
        $medico['establecimientos'] = $stmtEst->fetchAll(PDO::FETCH_ASSOC);
    }
    
    Response::success('Médicos obtenidos exitosamente', $medicos);
    
} catch (PDOException $e) {
    error_log('Medicos error: ' . $e->getMessage());
    Response::error('Error en el servidor');
}
?>
