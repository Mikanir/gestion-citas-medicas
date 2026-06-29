-- Sistema de Gestión de Citas Médicas
-- Datos iniciales para pruebas

USE citas_medicas;

-- Insertar usuario administrador
INSERT INTO usuarios (usuario, password, rol, activo) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 1);

-- Insertar especialidades médicas
INSERT INTO especialidades (nombre, descripcion, activa) VALUES
('Medicina General', 'Atención médica general y preventiva', 1),
('Pediatría', 'Atención médica especializada en niños', 1),
('Cardiología', 'Especialidad en enfermedades del corazón', 1),
('Dermatología', 'Especialidad en enfermedades de la piel', 1),
('Ginecología', 'Especialidad en salud de la mujer', 1),
('Traumatología', 'Especialidad en lesiones óseas y musculares', 1),
('Oftalmología', 'Especialidad en enfermedades de los ojos', 1),
('Odontología', 'Especialidad en salud bucal', 1);

-- Insertar establecimientos de salud
INSERT INTO establecimientos (nombre, tipo, direccion, telefono, email, activo) VALUES
('Posta de Salud San Juan', 'posta', 'Av. Principal 123, San Juan', '01-2345678', 'postasanjuan@salud.gob.pe', 1),
('Centro de Salud Santa María', 'centro_salud', 'Jr. Secundaria 456, Santa María', '01-8765432', 'centrosantamaria@salud.gob.pe', 1),
('Posta de Salud Los Olivos', 'posta', 'Calle Esperanza 789, Los Olivos', '01-4567890', 'postalosolivos@salud.gob.pe', 1),
('Centro de Salud San Martín', 'centro_salud', 'Av. Libertad 321, San Martín', '01-3456789', 'centrosanmartin@salud.gob.pe', 1);

-- Insertar médicos de prueba
INSERT INTO usuarios (usuario, password, rol, activo) VALUES
('medico1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'medico', 1),
('medico2', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'medico', 1),
('medico3', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'medico', 1);

INSERT INTO medicos (usuario_id, dni, nombres, apellidos, cmp, telefono, email, activo) VALUES
(2, '12345678', 'Carlos', 'Mendoza Ruiz', '12345', '999888777', 'carlos.mendoza@salud.gob.pe', 1),
(3, '87654321', 'Ana', 'Rodríguez López', '54321', '999777666', 'ana.rodriguez@salud.gob.pe', 1),
(4, '45678901', 'Luis', 'Fernández Castro', '67890', '999666555', 'luis.fernandez@salud.gob.pe', 1);

-- Asignar especialidades a médicos
INSERT INTO medico_especialidad (medico_id, especialidad_id, activa) VALUES
(1, 1, 1), -- Carlos Mendoza - Medicina General
(1, 2, 1), -- Carlos Mendoza - Pediatría
(2, 3, 1), -- Ana Rodríguez - Cardiología
(2, 1, 1), -- Ana Rodríguez - Medicina General
(3, 4, 1), -- Luis Fernández - Dermatología
(3, 5, 1); -- Luis Fernández - Ginecología

-- Asignar médicos a establecimientos
INSERT INTO medico_establecimiento (medico_id, establecimiento_id, activa) VALUES
(1, 1, 1), -- Carlos Mendoza - Posta San Juan
(1, 2, 1), -- Carlos Mendoza - Centro Santa María
(2, 2, 1), -- Ana Rodríguez - Centro Santa María
(2, 4, 1), -- Ana Rodríguez - Centro San Martín
(3, 1, 1), -- Luis Fernández - Posta San Juan
(3, 3, 1); -- Luis Fernández - Posta Los Olivos

-- Insertar horarios de atención
INSERT INTO horarios (medico_id, establecimiento_id, dia_semana, hora_inicio, hora_fin, duracion_cita, activo) VALUES
(1, 1, 'lunes', '08:00:00', '12:00:00', 30, 1),
(1, 1, 'miercoles', '08:00:00', '12:00:00', 30, 1),
(1, 1, 'viernes', '08:00:00', '12:00:00', 30, 1),
(1, 2, 'martes', '14:00:00', '18:00:00', 30, 1),
(1, 2, 'jueves', '14:00:00', '18:00:00', 30, 1),
(2, 2, 'lunes', '09:00:00', '13:00:00', 30, 1),
(2, 2, 'miercoles', '09:00:00', '13:00:00', 30, 1),
(2, 4, 'martes', '15:00:00', '19:00:00', 30, 1),
(2, 4, 'jueves', '15:00:00', '19:00:00', 30, 1),
(3, 1, 'lunes', '10:00:00', '14:00:00', 30, 1),
(3, 3, 'miercoles', '10:00:00', '14:00:00', 30, 1),
(3, 3, 'viernes', '10:00:00', '14:00:00', 30, 1);

-- Insertar secretarias de prueba
INSERT INTO usuarios (usuario, password, rol, activo) VALUES
('secretaria1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'secretaria', 1),
('secretaria2', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'secretaria', 1);

INSERT INTO secretarias (usuario_id, dni, nombres, apellidos, telefono, email, establecimiento_id, activa) VALUES
(5, '11111111', 'María', 'García Pérez', '999555444', 'maria.garcia@salud.gob.pe', 1, 1),
(6, '22222222', 'Laura', 'Sánchez Torres', '999444333', 'laura.sanchez@salud.gob.pe', 2, 1);

-- Insertar pacientes de prueba
INSERT INTO usuarios (usuario, password, rol, activo) VALUES
('paciente1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'paciente', 1),
('paciente2', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'paciente', 1),
('paciente3', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'paciente', 1);

INSERT INTO pacientes (usuario_id, dni, nombres, apellidos, fecha_nacimiento, sexo, telefono, email, direccion) VALUES
(7, '33333333', 'Juan', 'Pérez Ramos', '1985-05-15', 'M', '999333222', 'juan.perez@email.com', 'Av. Los Pinos 123'),
(8, '44444444', 'Rosa', 'López Medina', '1990-08-20', 'F', '999222111', 'rosa.lopez@email.com', 'Calle Las Flores 456'),
(9, '55555555', 'Pedro', 'Martínez Vega', '1978-12-10', 'M', '999111000', 'pedro.martinez@email.com', 'Jr. El Sol 789');

-- Nota: La contraseña para todos los usuarios de prueba es 'password'
-- El hash '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi' corresponde a 'password'
