<?php
// API de Horarios Disponibles
// RF10: El sistema deberá permitir al paciente consultar los horarios disponibles de un médico

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../utils/Response.php';
require_once __DIR__ . '/../../middleware/auth.php';

validateMethod(['GET']);

verifyRole(['paciente', 'secretaria', 'medico', 'admin']);

$medicoId = $_GET['medico_id'] ?? null;
$establecimientoId = $_GET['establecimiento_id'] ?? null;
$fecha = $_GET['fecha'] ?? null;

if (!$medicoId || !$establecimientoId || !$fecha) {
    Response::badRequest('medico_id, establecimiento_id y fecha son requeridos');
}

$database = new Database();
$db = $database->getConnection();

try {
    // Obtener día de la semana de la fecha
    $fechaObj = new DateTime($fecha);
    $diaSemana = strtolower($fechaObj->format('l'));
    
    // Mapear días de inglés a español
    $diasMap = [
        'monday' => 'lunes',
        'tuesday' => 'martes',
        'wednesday' => 'miercoles',
        'thursday' => 'jueves',
        'friday' => 'viernes',
        'saturday' => 'sabado',
        'sunday' => 'domingo'
    ];
    
    $diaSemana = $diasMap[$diaSemana] ?? $diaSemana;
    
    // Obtener horarios del médico para ese día y establecimiento
    $query = "SELECT h.id, h.dia_semana, h.hora_inicio, h.hora_fin, h.duracion_cita
              FROM horarios h
              WHERE h.medico_id = :medico_id 
              AND h.establecimiento_id = :establecimiento_id
              AND h.dia_semana = :dia_semana
              AND h.activo = 1";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':medico_id', $medicoId);
    $stmt->bindParam(':establecimiento_id', $establecimientoId);
    $stmt->bindParam(':dia_semana', $diaSemana);
    $stmt->execute();
    
    $horarios = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($horarios)) {
        Response::success('No hay horarios disponibles para esta fecha', []);
    }
    
    // Obtener citas ya reservadas para ese médico en esa fecha
    $query = "SELECT hora FROM citas 
              WHERE medico_id = :medico_id 
              AND fecha = :fecha 
              AND estado IN ('programada', 'confirmada')";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':medico_id', $medicoId);
    $stmt->bindParam(':fecha', $fecha);
    $stmt->execute();
    
    $citasReservadas = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    // Generar horarios disponibles
    $horariosDisponibles = [];
    
    foreach ($horarios as $horario) {
        $inicio = new DateTime($horario['hora_inicio']);
        $fin = new DateTime($horario['hora_fin']);
        $duracion = $horario['duracion_cita'];
        
        while ($inicio < $fin) {
            $horaStr = $inicio->format('H:i');
            
            // Verificar si el horario ya está reservado
            if (!in_array($horaStr, $citasReservadas)) {
                $horariosDisponibles[] = [
                    'hora' => $horaStr,
                    'duracion' => $duracion
                ];
            }
            
            // Avanzar a la siguiente cita
            $inicio->modify("+$duracion minutes");
        }
    }
    
    Response::success('Horarios disponibles obtenidos exitosamente', $horariosDisponibles);
    
} catch (PDOException $e) {
    error_log('Horarios disponibles error: ' . $e->getMessage());
    Response::error('Error en el servidor');
} catch (Exception $e) {
    error_log('Horarios disponibles error: ' . $e->getMessage());
    Response::error('Error en el servidor');
}
?>
