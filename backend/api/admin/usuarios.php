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
require_once __DIR__ . '/../../middleware/auth.php';

validateMethod(['GET', 'POST', 'PUT', 'DELETE']);

verifyRole(['admin']);

$database = new Database();
$db = $database->getConnection();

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
        error_log('Admin usuarios error: ' . $e->getMessage());
        Response::error('Error en el servidor');
    }
    
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Registrar nuevo usuario (médico, secretaria o admin)
    $data = getRequestData();
    
    if (empty($data['rol'])) {
        Response::badRequest('El campo rol es requerido');
    }
    
    if (!in_array($data['rol'], ['medico', 'secretaria', 'admin'])) {
        Response::badRequest('Rol inválido');
    }
    
    if (empty($data['usuario']) || empty($data['password'])) {
        Response::badRequest('Usuario y contraseña son requeridos');
    }
    
    if (strlen($data['password']) < 8) {
        Response::badRequest('La contraseña debe tener al menos 8 caracteres');
    }
    
    try {
        $db->beginTransaction();
        
        // Verificar si el usuario ya existe
        $query = "SELECT id FROM usuarios WHERE usuario = :usuario";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':usuario', $data['usuario']);
        $stmt->execute();
        
        if ($stmt->fetch()) {
            Response::badRequest('El usuario ya existe');
        }
        
        // Insertar usuario
        $hashedPassword = password_hash($data['password'], PASSWORD_DEFAULT);
        $query = "INSERT INTO usuarios (usuario, password, rol, activo) VALUES (:usuario, :password, :rol, 1)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':usuario', $data['usuario']);
        $stmt->bindParam(':password', $hashedPassword);
        $stmt->bindParam(':rol', $data['rol']);
        $stmt->execute();
        
        $usuarioId = $db->lastInsertId();
        
        // Insertar datos específicos según el rol
        if ($data['rol'] === 'medico') {
            $requiredFields = ['dni', 'nombres', 'apellidos', 'cmp'];
            foreach ($requiredFields as $field) {
                if (empty($data[$field])) {
                    Response::badRequest("El campo $field es requerido para médicos");
                }
            }
            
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
            $requiredFields = ['dni', 'nombres', 'apellidos', 'establecimiento_id'];
            foreach ($requiredFields as $field) {
                if (empty($data[$field])) {
                    Response::badRequest("El campo $field es requerido para secretarias");
                }
            }
            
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
        error_log('Admin usuarios error: ' . $e->getMessage());
        Response::error('Error en el servidor');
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
            $updates = [];
            $params = [];
            
            $allowedFields = ['nombres', 'apellidos', 'telefono', 'email'];
            foreach ($allowedFields as $field) {
                if (isset($data[$field])) {
                    $updates[] = "$field = :$field";
                    $params[":$field"] = $data[$field];
                }
            }
            
            if (!empty($updates)) {
                $query = "UPDATE medicos SET " . implode(', ', $updates) . " WHERE usuario_id = :id";
                $stmt = $db->prepare($query);
                
                foreach ($params as $key => $value) {
                    $stmt->bindParam($key, $value);
                }
                $stmt->bindParam(':id', $data['id']);
                $stmt->execute();
            }
        }
        
        $db->commit();
        
        Response::success('Usuario actualizado exitosamente');
        
    } catch (PDOException $e) {
        $db->rollBack();
        error_log('Admin usuarios error: ' . $e->getMessage());
        Response::error('Error en el servidor');
    }
    
} elseif ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    // Desactivar usuario (no eliminar)
    $usuarioId = $_GET['id'] ?? null;
    
    if (!$usuarioId) {
        Response::badRequest('ID de usuario es requerido');
    }
    
    try {
        $query = "UPDATE usuarios SET activo = 0 WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $usuarioId);
        $stmt->execute();
        
        Response::success('Usuario desactivado exitosamente');
        
    } catch (PDOException $e) {
        error_log('Admin usuarios error: ' . $e->getMessage());
        Response::error('Error en el servidor');
    }
}
?>
