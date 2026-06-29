# Sistema de Gestión de Citas Médicas

Sistema informático para la gestión de citas médicas en una red de postas y centros de salud, compuesto por una aplicación móvil para pacientes y una aplicación web para el personal administrativo y médico.

## Tecnologías

- **Backend**: PHP 8.0+
- **Base de Datos**: MySQL/MariaDB
- **Frontend**: Flutter (móvil y web)
- **Servidor**: XAMPP (Apache + MySQL)

## Estructura del Proyecto

```
e:/Proyecto Gestion de Citas/
├── backend/                    # API REST en PHP
│   ├── api/                   # Endpoints de la API
│   ├── config/                # Configuración (database, config)
│   ├── middleware/            # Middleware de autenticación
│   └── utils/                 # Funciones auxiliares
├── database/                   # Scripts de base de datos
│   ├── schema.sql             # Esquema completo
│   └── seed_data.sql          # Datos iniciales
├── frontend/                   # Proyecto Flutter
│   ├── lib/
│   │   ├── models/            # Modelos de datos
│   │   ├── services/          # Servicios API
│   │   └── screens/           # Pantallas
│   └── pubspec.yaml           # Dependencias
└── README.md
```

## Instalación

### 1. Configurar XAMPP

1. Instala XAMPP en tu sistema
2. Inicia Apache y MySQL desde el panel de control de XAMPP

### 2. Configurar la Base de Datos

1. Abre phpMyAdmin en http://localhost/phpmyadmin
2. Crea una nueva base de datos llamada `citas_medicas`
3. Importa el archivo `database/schema.sql`
4. Importa el archivo `database/seed_data.sql` (opcional, para datos de prueba)

### 3. Configurar el Backend

1. Copia la carpeta `backend` a `C:\xampp\htdocs\citas_medicas`
2. Configura la conexión a la base de datos en `backend/config/database.php` si es necesario:
   - Host: localhost
   - Usuario: root (por defecto en XAMPP)
   - Contraseña: (vacío por defecto en XAMPP)
   - Base de datos: citas_medicas

3. Configura la clave secreta JWT en `backend/config/config.php`:
   ```php
   define('JWT_SECRET', 'tu_clave_secreta_super_segura');
   ```

### 4. Configurar el Frontend (Flutter)

1. Instala Flutter SDK: https://flutter.dev/docs/get-started/install
2. Navega a la carpeta `frontend`
3. Instala las dependencias:
   ```bash
   flutter pub get
   ```

4. Configura la URL de la API en `frontend/lib/services/api_service.dart`:
   ```dart
   static const String baseUrl = 'http://localhost/citas_medicas/backend/api';
   ```

### 5. Ejecutar la Aplicación

#### Para móvil (Android/iOS):
```bash
cd frontend
flutter run
```

#### Para web:
```bash
cd frontend
flutter run -d chrome
```

## Usuarios de Prueba

Los siguientes usuarios están disponibles después de importar `seed_data.sql`:

| Rol | Usuario | Contraseña |
|-----|---------|------------|
| Admin | admin | password |
| Paciente 1 | paciente1 | password |
| Paciente 2 | paciente2 | password |
| Paciente 3 | paciente3 | password |
| Médico 1 | medico1 | password |
| Médico 2 | medico2 | password |
| Médico 3 | medico3 | password |
| Secretaria 1 | secretaria1 | password |
| Secretaria 2 | secretaria2 | password |

## Funcionalidades por Rol

### Paciente (App Móvil)
- Registro e inicio de sesión
- Consultar perfil y actualizar datos personales
- Consultar establecimientos de salud
- Consultar especialidades médicas
- Consultar médicos disponibles
- Agendar citas médicas
- Consultar estado e historial de citas
- Cancelar citas

### Secretaria (Web)
- Visualizar agenda diaria de citas
- Buscar citas por paciente, médico o fecha
- Registrar pacientes presencialmente
- Registrar citas para pacientes
- Reprogramar y cancelar citas
- Confirmar llegada de pacientes

### Médico (Web)
- Visualizar agenda diaria de consultas
- Consultar información básica del paciente
- Actualizar estado de citas (atendida, no asistió, cancelada)

### Administrador (Web)
- Gestión de usuarios (médicos, secretarias, administradores)
- Gestión de establecimientos de salud
- Gestión de especialidades médicas
- Asignar especialidades a médicos
- Configurar horarios de atención
- Corregir datos de identidad de pacientes
- Generar reportes

## API Endpoints

### Autenticación
- `POST /api/auth/login.php` - Iniciar sesión
- `POST /api/auth/register.php` - Registrar paciente

### Pacientes
- `GET /api/pacientes/perfil.php` - Consultar perfil
- `PUT /api/pacientes/perfil.php` - Actualizar perfil

### Establecimientos
- `GET /api/establecimientos/index.php` - Listar establecimientos

### Especialidades
- `GET /api/especialidades/index.php` - Listar especialidades

### Médicos
- `GET /api/medicos/index.php` - Listar médicos (con filtros)

### Horarios
- `GET /api/horarios/disponibles.php` - Consultar horarios disponibles

### Citas
- `GET /api/citas/index.php` - Listar citas
- `POST /api/citas/index.php` - Crear cita
- `PUT /api/citas/index.php` - Actualizar cita
- `DELETE /api/citas/index.php` - Cancelar cita

### Secretaria
- `POST /api/secretaria/registrar_paciente.php` - Registrar paciente presencial

### Médico
- `GET /api/medico/agenda.php` - Consultar agenda diaria

### Administración
- `GET /api/admin/usuarios.php` - Listar usuarios
- `POST /api/admin/usuarios.php` - Crear usuario
- `PUT /api/admin/usuarios.php` - Actualizar usuario
- `DELETE /api/admin/usuarios.php` - Desactivar usuario
- `GET /api/admin/establecimientos.php` - Listar establecimientos
- `POST /api/admin/establecimientos.php` - Crear establecimiento
- `PUT /api/admin/establecimientos.php` - Actualizar establecimiento
- `GET /api/admin/especialidades.php` - Listar especialidades
- `POST /api/admin/especialidades.php` - Crear especialidad
- `PUT /api/admin/especialidades.php` - Actualizar especialidad
- `POST /api/admin/asignar_especialidad.php` - Asignar especialidad a médico
- `GET /api/admin/horarios_medico.php` - Listar horarios de médico
- `POST /api/admin/horarios_medico.php` - Crear horario
- `PUT /api/admin/horarios_medico.php` - Actualizar horario
- `PUT /api/admin/corregir_paciente.php` - Corregir datos de paciente

### Reportes
- `GET /api/reportes/citas_dia.php` - Reporte de citas por día
- `GET /api/reportes/citas_medico.php` - Reporte de citas atendidas por médico
- `GET /api/reportes/citas_canceladas.php` - Reporte de citas canceladas y no asistidas

## Seguridad

- Autenticación con usuario y contraseña
- Tokens JWT para sesiones
- Control de acceso basado en roles
- Validación de datos en backend y frontend
- Password hashing con bcrypt

## Notas Importantes

1. **Configuración de CORS**: En producción, especifica los dominios permitidos en `backend/config/config.php`
2. **Clave JWT**: Cambia la clave secreta JWT en producción
3. **Contraseñas de MySQL**: Cambia la contraseña de root en producción
4. **HTTPS**: Usa HTTPS en producción para seguridad
5. **Validaciones**: El sistema valida datos de identidad (DNI, nombres, apellidos) para prevenir modificaciones no autorizadas

## Soporte

Para problemas o preguntas, revisa la documentación de cada módulo o contacta al equipo de desarrollo.
