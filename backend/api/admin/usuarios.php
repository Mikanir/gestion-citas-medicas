<?php
// API de Gestión de Usuarios (Administrador)
// RF25: El sistema deberá permitir registrar médicos
// RF26: El sistema deberá permitir modificar la información de los médicos
// RF27: El sistema deberá permitir activar o desactivar las cuentas del personal
// RF28: El sistema deberá permitir registrar secretarias
// RF29: El sistema deberá permitir registrar administradores

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../utils/Response.php';
require_once __DIR__ . '/../../utils/Validator.php';
require_once __DIR__ . '/../../utils/QueryBuilder.php';
require_once __DIR__ . '/../../utils/helpers.php';
require_once __DIR__ . '/../../middleware/auth.php';

validateMethod(['GET', 'POST', 'PUT', 'DELETE']);

verifyRole(['admin']);

$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Listar usuarios según el rol
    $rol = $_GET['rol'] ?? null;
    
    try {
        if ($rol === 'medico') {
            $query = "SELECT u.id, u.usuario, u.rol, u.activo, u.fecha_creacion,
                      m.dni, m.nombres, m.apellidos, m.cmp, m.telefono, m.email
                      FROM usuarios u
                      INNER JOIN medicos m ON u.id = m.usuario_id
                      WHERE u.rol = 'medico'
                      ORDER BY m.apellidos, m.nombres";
        } elseif ($rol === 'secretaria') {
            $query = "SELECT u.id, u.usuario, u.rol, u.activo, u.fecha_creacion,
                      s.dni, s.nombres, s.apellidos, s.telefono, s.email, s.establecimiento_id,
                      e.nombre as establecimiento_nombre
                      FROM usuarios u
                      INNER JOIN secretarias s ON u.id = s.usuario_id
                      LEFT JOIN establecimientos e ON s.establecimiento_id = e.id
                      WHERE u.rol = 'secretaria'
                      ORDER BY s.apellidos, s.nombres";
        } elseif ($rol === 'admin') {
            $query = "SELECT u.id, u.usuario, u.rol, u.activo, u.fecha_creacion
                      FROM usuarios u
                      WHERE u.rol = 'admin'
                      ORDER BY u.usuario";
        } else {
            $query = "SELECT u.id, u.usuario, u.rol, u.activo, u.fecha_creacion
                      FROM usuarios u
                      WHERE u.rol IN ('medico', 'secretaria', 'admin')
                      ORDER BY u.rol, u.usuario";
        }
        
        $stmt = $db->prepare($query);
        $stmt->execute();
        $usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        Response::success('Usuarios obtenidos exitosamente', $usuarios);
        
    } catch (PDOException $e) {
        Response::error('Error en el servidor: ' . $e->getMessage());
    }
    
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Registrar nuevo usuario (médico, secretaria o admin)
    $data = getRequestData();
    
    if (empty($data['rol'])) {
        Response::badRequest('El campo rol es requerido');
    }
    
    Validator::validateInList($data['rol'], ['medico', 'secretaria', 'admin'], 'Rol inválido');
    
    if (empty($data['usuario']) || empty($data['password'])) {
        Response::badRequest('Usuario y contraseña son requeridos');
    }
    
    try {
        $db->beginTransaction();
        
        ensureUserNotExists($db, $data['usuario']);
        
        $usuarioId = createUser($db, $data['usuario'], $data['password'], $data['rol']);
        
        // Insertar datos específicos según el rol
        if ($data['rol'] === 'medico') {
            Validator::requireFields($data, ['dni', 'nombres', 'apellidos', 'cmp']);
            
            $query = "INSERT INTO medicos (usuario_id, dni, nombres, apellidos, cmp, telefono, email) 
                      VALUES (:usuario_id, :dni, :nombres, :apellidos, :cmp, :telefono, :email)";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':usuario_id', $usuarioId);
            $stmt->bindParam(':dni', $data['dni']);
            $stmt->bindParam(':nombres', $data['nombres']);
            $stmt->bindParam(':apellidos', $data['apellidos']);
            $stmt->bindParam(':cmp', $data['cmp']);
            $stmt->bindParam(':telefono', $data['telefono'] ?? null);
            $stmt->bindParam(':email', $data['email'] ?? null);
            $stmt->execute();
            
        } elseif ($data['rol'] === 'secretaria') {
            Validator::requireFields($data, ['dni', 'nombres', 'apellidos', 'establecimiento_id']);
            
            $query = "INSERT INTO secretarias (usuario_id, dni, nombres, apellidos, telefono, email, establecimiento_id) 
                      VALUES (:usuario_id, :dni, :nombres, :apellidos, :telefono, :email, :establecimiento_id)";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':usuario_id', $usuarioId);
            $stmt->bindParam(':dni', $data['dni']);
            $stmt->bindParam(':nombres', $data['nombres']);
            $stmt->bindParam(':apellidos', $data['apellidos']);
            $stmt->bindParam(':telefono', $data['telefono'] ?? null);
            $stmt->bindParam(':email', $data['email'] ?? null);
            $stmt->bindParam(':establecimiento_id', $data['establecimiento_id']);
            $stmt->execute();
        }
        
        $db->commit();
        
        Response::created('Usuario registrado exitosamente', ['id' => $usuarioId]);
        
    } catch (PDOException $e) {
        $db->rollBack();
        Response::error('Error en el servidor: ' . $e->getMessage());
    }
    
} elseif ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    // Actualizar usuario
    $data = getRequestData();
    
    if (empty($data['id'])) {
        Response::badRequest('ID de usuario es requerido');
    }
    
    try {
        $db->beginTransaction();
        
        // RF27: Activar o desactivar cuenta
        if (isset($data['activo'])) {
            $query = "UPDATE usuarios SET activo = :activo WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':activo', $data['activo']);
            $stmt->bindParam(':id', $data['id']);
            $stmt->execute();
        }
        
        // RF26: Modificar información de médicos
        if (isset($data['rol']) && $data['rol'] === 'medico') {
            QueryBuilder::buildUpdate(
                $db, 'medicos', $data,
                ['nombres', 'apellidos', 'telefono', 'email'],
                'usuario_id', $data['id']
            );
        }
        
        $db->commit();
        
        Response::success('Usuario actualizado exitosamente');
        
    } catch (PDOException $e) {
        $db->rollBack();
        Response::error('Error en el servidor: ' . $e->getMessage());
    }
    
} elseif ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    // Desactivar usuario (no eliminar)
    $usuarioId = $_GET['id'] ?? null;
    
    if (!$usuarioId) {
        Response::badRequest('ID de usuario es requerido');
    }
    
    try {
        QueryBuilder::softDelete($db, 'usuarios', 'activo', 'id', $usuarioId);
        Response::success('Usuario desactivado exitosamente');
        
    } catch (PDOException $e) {
        Response::error('Error en el servidor: ' . $e->getMessage());
    }
}
?>
