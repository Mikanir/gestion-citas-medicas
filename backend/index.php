<?php
// Router principal del backend
// Sistema de Gestión de Citas Médicas

require_once __DIR__ . '/config/config.php';

// Obtener la ruta de la solicitud
$requestUri = $_SERVER['REQUEST_URI'];
$scriptName = $_SERVER['SCRIPT_NAME'];

// Eliminar el directorio base de la URI
$path = str_replace(dirname($scriptName), '', $requestUri);
$path = rtrim($path, '/');
$path = ltrim($path, '/');

// Eliminar prefijo 'api' si existe
$path = preg_replace('#^api/#', '', $path);

// Eliminar parámetros de consulta
$path = explode('?', $path)[0];

// Rutas de la API
$routes = [
    'auth/login' => 'api/auth/login.php',
    'auth/register' => 'api/auth/register.php',
    'pacientes/perfil' => 'api/pacientes/perfil.php',
    'establecimientos' => 'api/establecimientos/index.php',
    'especialidades' => 'api/especialidades/index.php',
    'medicos' => 'api/medicos/index.php',
    'horarios/disponibles' => 'api/horarios/disponibles.php',
    'citas' => 'api/citas/index.php',
    'secretaria/registrar_paciente' => 'api/secretaria/registrar_paciente.php',
    'medico/agenda' => 'api/medico/agenda.php',
    'medico/perfil' => 'api/medico/perfil.php',
    'admin/usuarios' => 'api/admin/usuarios.php',
    'admin/establecimientos' => 'api/admin/establecimientos.php',
    'admin/especialidades' => 'api/admin/especialidades.php',
    'admin/asignar_especialidad' => 'api/admin/asignar_especialidad.php',
    'admin/horarios_medico' => 'api/admin/horarios_medico.php',
    'admin/corregir_paciente' => 'api/admin/corregir_paciente.php',
    'reportes/citas_dia' => 'api/reportes/citas_dia.php',
    'reportes/citas_medico' => 'api/reportes/citas_medico.php',
    'reportes/citas_canceladas' => 'api/reportes/citas_canceladas.php',
];

// Debug: mostrar la ruta recibida
error_log("Ruta recibida: " . $path);
error_log("Método: " . $_SERVER['REQUEST_METHOD']);
error_log("Rutas disponibles: " . implode(', ', array_keys($routes)));

// Buscar la ruta
if (array_key_exists($path, $routes)) {
    $file = __DIR__ . '/' . $routes[$path];
    if (file_exists($file)) {
        include $file;
    } else {
        sendResponse(404, 'Endpoint no encontrado');
    }
} else {
    sendResponse(404, 'Ruta no encontrada');
}
?>
