<?php
// API de Citas
// RF11: El sistema deberá permitir al paciente agendar una cita médica
// RF12: El sistema deberá permitir al paciente consultar el estado de sus citas
// RF13: El sistema deberá permitir al paciente cancelar una cita
// RF14: El sistema deberá permitir al paciente consultar el historial de sus citas

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../utils/Response.php';
require_once __DIR__ . '/../../middleware/auth.php';

validateMethod(['GET', 'POST', 'PUT', 'DELETE']);

$payload = authenticate();
$rol = $payload['rol'];
$usuarioId = $payload['user_id'];

$database = new Database();
$db = $database->getConnection();

// Obtener ID del paciente si el rol es paciente
$pacienteId = null;
if ($rol === 'paciente') {
    $query = "SELECT id FROM pacientes WHERE usuario_id = :usuario_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':usuario_id', $usuarioId);
    $stmt->execute();
    $paciente = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$paciente) {
        Response::notFound('Perfil de paciente no encontrado para el usuario autenticado');
    }
    $pacienteId = $paciente['id'];
}

// Obtener ID del médico si el rol es médico
$medicoId = null;
if ($rol === 'medico') {
    $query = "SELECT id FROM medicos WHERE usuario_id = :usuario_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':usuario_id', $usuarioId);
    $stmt->execute();
    $medico = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$medico) {
        Response::notFound('Perfil de médico no encontrado para el usuario autenticado');
    }
    $medicoId = $medico['id'];
}

// Obtener ID del establecimiento de la secretaria
$establecimientoIdSecretaria = null;
if ($rol === 'secretaria') {
    $query = "SELECT establecimiento_id FROM secretarias WHERE usuario_id = :usuario_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':usuario_id', $usuarioId);
    $stmt->execute();
    $secretaria = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$secretaria) {
        Response::notFound('Perfil de secretaria no encontrado para el usuario autenticado');
    }
    $establecimientoIdSecretaria = $secretaria['establecimiento_id'];
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // RF12, RF14: Consultar citas según el rol
    try {
        $query = "SELECT c.id, c.fecha, c.hora, c.estado, c.motivo, c.observaciones,
                  p.dni as paciente_dni, p.nombres as paciente_nombres, p.apellidos as paciente_apellidos,
                  m.nombres as medico_nombres, m.apellidos as medico_apellidos, m.cmp,
                  e.nombre as establecimiento_nombre, e.tipo as establecimiento_tipo,
                  esp.nombre as especialidad_nombre
                  FROM citas c
                  INNER JOIN pacientes p ON c.paciente_id = p.id
                  INNER JOIN medicos m ON c.medico_id = m.id
                  INNER JOIN establecimientos e ON c.establecimiento_id = e.id
                  INNER JOIN especialidades esp ON c.especialidad_id = esp.id
                  WHERE 1=1";
        
        $params = [];
        
        if ($rol === 'paciente' && $pacienteId) {
            $query .= " AND c.paciente_id = :paciente_id";
            $params[':paciente_id'] = $pacienteId;
        } elseif ($rol === 'medico' && $medicoId) {
            $query .= " AND c.medico_id = :medico_id";
            $params[':medico_id'] = $medicoId;
        } elseif ($rol === 'secretaria' && $establecimientoIdSecretaria) {
            $query .= " AND c.establecimiento_id = :establecimiento_id";
            $params[':establecimiento_id'] = $establecimientoIdSecretaria;
        }
        
        // Filtros adicionales
        if (isset($_GET['estado'])) {
            $query .= " AND c.estado = :estado";
            $params[':estado'] = $_GET['estado'];
        }
        
        if (isset($_GET['fecha'])) {
            $query .= " AND c.fecha = :fecha";
            $params[':fecha'] = $_GET['fecha'];
        }
        
        if (isset($_GET['fecha_desde'])) {
            $query .= " AND c.fecha >= :fecha_desde";
            $params[':fecha_desde'] = $_GET['fecha_desde'];
        }
        
        if (isset($_GET['fecha_hasta'])) {
            $query .= " AND c.fecha <= :fecha_hasta";
            $params[':fecha_hasta'] = $_GET['fecha_hasta'];
        }
        
        $query .= " ORDER BY c.fecha DESC, c.hora ASC";
        
        $stmt = $db->prepare($query);
        
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        
        $stmt->execute();
        $citas = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        Response::success('Citas obtenidas exitosamente', $citas);
        
    } catch (Throwable $e) {
        Response::error('Error en el servidor: ' . $e->getMessage());
    }
    
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // RF11: Agendar cita médica
    $data = getRequestData();
    
    $requiredFields = ['medico_id', 'establecimiento_id', 'especialidad_id', 'fecha', 'hora'];
    foreach ($requiredFields as $field) {
        if (empty($data[$field])) {
            Response::badRequest("El campo $field es requerido");
        }
    }
    
    // Validar que la fecha sea futura
    $fechaCita = new DateTime($data['fecha']);
    $hoy = new DateTime();
    $hoy->setTime(0, 0, 0);
    
    if ($fechaCita < $hoy) {
        Response::badRequest('La fecha de la cita debe ser futura');
    }
    
    try {
        $db->beginTransaction();
        
        // Determinar paciente_id según el rol
        if ($rol === 'paciente') {
            if (!$pacienteId) {
                Response::badRequest('Paciente no encontrado');
            }
            $data['paciente_id'] = $pacienteId;
        } elseif ($rol === 'secretaria') {
            // RF18: Registrar citas para pacientes de manera presencial
            if (empty($data['paciente_dni'])) {
                Response::badRequest('DNI del paciente es requerido para registro presencial');
            }
            
            // Buscar paciente por DNI
            $query = "SELECT id FROM pacientes WHERE dni = :dni";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':dni', $data['paciente_dni']);
            $stmt->execute();
            $paciente = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$paciente) {
                Response::notFound('Paciente no encontrado. Debe registrarlo primero');
            }
            
            $data['paciente_id'] = $paciente['id'];
        } else {
            Response::forbidden('Solo pacientes y secretarias pueden agendar citas');
        }
        
        // Verificar que el horario esté disponible
        $query = "SELECT id FROM citas 
                  WHERE medico_id = :medico_id 
                  AND fecha = :fecha 
                  AND hora = :hora 
                  AND estado IN ('programada', 'confirmada')";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':medico_id', $data['medico_id']);
        $stmt->bindParam(':fecha', $data['fecha']);
        $stmt->bindParam(':hora', $data['hora']);
        $stmt->execute();
        
        if ($stmt->fetch()) {
            Response::badRequest('El horario ya está reservado');
        }
        
        // Insertar cita
        $query = "INSERT INTO citas (paciente_id, medico_id, establecimiento_id, especialidad_id, fecha, hora, estado, motivo, observaciones) 
                  VALUES (:paciente_id, :medico_id, :establecimiento_id, :especialidad_id, :fecha, :hora, 'programada', :motivo, :observaciones)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':paciente_id', $data['paciente_id']);
        $stmt->bindParam(':medico_id', $data['medico_id']);
        $stmt->bindParam(':establecimiento_id', $data['establecimiento_id']);
        $stmt->bindParam(':especialidad_id', $data['especialidad_id']);
        $stmt->bindParam(':fecha', $data['fecha']);
        $stmt->bindParam(':hora', $data['hora']);
        $stmt->bindParam(':motivo', $data['motivo'] ?? null);
        $stmt->bindParam(':observaciones', $data['observaciones'] ?? null);
        $stmt->execute();
        
        $citaId = $db->lastInsertId();
        
        $db->commit();
        
        Response::created('Cita agendada exitosamente', ['id' => $citaId]);
        
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        Response::error('Error en el servidor: ' . $e->getMessage());
    }
    
} elseif ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    // RF19: Reprogramar cita
    // RF21: Confirmar llegada del paciente
    // RF24: Actualizar estado de cita (médico)
    $data = getRequestData();
    
    if (empty($data['id'])) {
        Response::badRequest('ID de cita es requerido');
    }
    
    try {
        $db->beginTransaction();
        
        // Verificar que la cita existe y pertenezca al usuario según su rol
        $query = "SELECT c.*, p.usuario_id as paciente_usuario_id, m.usuario_id as medico_usuario_id
                  FROM citas c
                  INNER JOIN pacientes p ON c.paciente_id = p.id
                  INNER JOIN medicos m ON c.medico_id = m.id
                  WHERE c.id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $data['id']);
        $stmt->execute();
        $cita = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$cita) {
            Response::notFound('Cita no encontrada');
        }
        
        // Verificar permisos
        if ($rol === 'paciente' && $cita['paciente_usuario_id'] != $usuarioId) {
            Response::forbidden('No puedes modificar esta cita');
        }
        
        if ($rol === 'medico' && $cita['medico_usuario_id'] != $usuarioId) {
            Response::forbidden('No puedes modificar esta cita');
        }
        
        // Actualizar campos permitidos según el rol
        $updates = [];
        $params = [];
        
        if ($rol === 'paciente') {
            // RF13: Cancelar cita
            if (isset($data['estado']) && $data['estado'] === 'cancelada') {
                // Verificar que la cita aún no haya sido atendida
                if ($cita['estado'] === 'atendida') {
                    Response::badRequest('No se puede cancelar una cita ya atendida');
                }
                
                // Verificar que sea antes de la fecha
                $fechaCita = new DateTime($cita['fecha']);
                $hoy = new DateTime();
                if ($fechaCita < $hoy) {
                    Response::badRequest('No se puede cancelar una cita pasada');
                }
                
                $updates[] = "estado = :estado";
                $params[':estado'] = 'cancelada';
            }
            // RF19: Reprogramar cita (solo fecha y hora)
            elseif (isset($data['fecha']) || isset($data['hora'])) {
                if ($cita['estado'] !== 'programada') {
                    Response::badRequest('Solo se pueden reprogramar citas programadas');
                }
                
                if (isset($data['fecha'])) {
                    $updates[] = "fecha = :fecha";
                    $params[':fecha'] = $data['fecha'];
                }
                
                if (isset($data['hora'])) {
                    // Verificar disponibilidad del nuevo horario
                    $queryCheck = "SELECT id FROM citas 
                                   WHERE medico_id = :medico_id 
                                   AND fecha = :fecha 
                                   AND hora = :hora 
                                   AND estado IN ('programada', 'confirmada')
                                   AND id != :id";
                    $stmtCheck = $db->prepare($queryCheck);
                    $stmtCheck->bindParam(':medico_id', $cita['medico_id']);
                    $stmtCheck->bindParam(':fecha', $data['fecha'] ?? $cita['fecha']);
                    $stmtCheck->bindParam(':hora', $data['hora']);
                    $stmtCheck->bindParam(':id', $data['id']);
                    $stmtCheck->execute();
                    
                    if ($stmtCheck->fetch()) {
                        Response::badRequest('El nuevo horario ya está reservado');
                    }
                    
                    $updates[] = "hora = :hora";
                    $params[':hora'] = $data['hora'];
                }
            }
        } elseif ($rol === 'secretaria') {
            // RF19: Reprogramar cita
            // RF20: Cancelar cita
            // RF21: Confirmar llegada del paciente
            if (isset($data['estado'])) {
                $estadosPermitidos = ['programada', 'confirmada', 'cancelada'];
                if (in_array($data['estado'], $estadosPermitidos)) {
                    $updates[] = "estado = :estado";
                    $params[':estado'] = $data['estado'];
                } else {
                    Response::badRequest('Estado inválido. Estados permitidos: ' . implode(', ', $estadosPermitidos));
                }
            }
            
            if (isset($data['fecha'])) {
                $updates[] = "fecha = :fecha";
                $params[':fecha'] = $data['fecha'];
            }
            
            if (isset($data['hora'])) {
                $updates[] = "hora = :hora";
                $params[':hora'] = $data['hora'];
            }
            
            if (isset($data['observaciones'])) {
                $updates[] = "observaciones = :observaciones";
                $params[':observaciones'] = $data['observaciones'];
            }
        } elseif ($rol === 'medico') {
            // RF24: Actualizar estado de cita
            if (isset($data['estado'])) {
                $estadosPermitidos = ['atendida', 'no_asistio', 'cancelada'];
                if (in_array($data['estado'], $estadosPermitidos)) {
                    $updates[] = "estado = :estado";
                    $params[':estado'] = $data['estado'];
                } else {
                    Response::badRequest('Estado inválido. Estados permitidos: ' . implode(', ', $estadosPermitidos));
                }
            }
            
            if (isset($data['observaciones'])) {
                $updates[] = "observaciones = :observaciones";
                $params[':observaciones'] = $data['observaciones'];
            }
        }
        
        if (empty($updates)) {
            Response::badRequest('No se proporcionaron campos para actualizar');
        }
        
        $query = "UPDATE citas SET " . implode(', ', $updates) . " WHERE id = :id";
        $stmt = $db->prepare($query);
        
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindParam(':id', $data['id']);
        
        $stmt->execute();
        
        $db->commit();
        
        Response::success('Cita actualizada exitosamente');
        
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        Response::error('Error en el servidor: ' . $e->getMessage());
    }
    
} elseif ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    // RF20: Cancelar cita (alternativa a PUT)
    $citaId = $_GET['id'] ?? null;
    
    if (!$citaId) {
        Response::badRequest('ID de cita es requerido');
    }
    
    try {
        // Verificar que la cita existe y pertenezca al paciente
        $query = "SELECT c.*, p.usuario_id as paciente_usuario_id
                  FROM citas c
                  INNER JOIN pacientes p ON c.paciente_id = p.id
                  WHERE c.id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $citaId);
        $stmt->execute();
        $cita = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$cita) {
            Response::notFound('Cita no encontrada');
        }
        
        if ($rol === 'paciente' && $cita['paciente_usuario_id'] != $usuarioId) {
            Response::forbidden('No puedes cancelar esta cita');
        }
        
        // Verificar que la cita aún no haya sido atendida
        if ($cita['estado'] === 'atendida') {
            Response::badRequest('No se puede cancelar una cita ya atendida');
        }
        
        // Cancelar cita
        $query = "UPDATE citas SET estado = 'cancelada' WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $citaId);
        $stmt->execute();
        
        Response::success('Cita cancelada exitosamente');
        
    } catch (Throwable $e) {
        Response::error('Error en el servidor: ' . $e->getMessage());
    }
}
?>
