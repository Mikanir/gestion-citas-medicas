class Cita {
  final int id;
  final int pacienteId;
  final String pacienteDni;
  final String pacienteNombres;
  final String pacienteApellidos;
  final int medicoId;
  final String medicoNombres;
  final String medicoApellidos;
  final String medicoCmp;
  final int establecimientoId;
  final String establecimientoNombre;
  final String establecimientoTipo;
  final int especialidadId;
  final String especialidadNombre;
  final String fecha;
  final String hora;
  final String estado;
  final String? motivo;
  final String? observaciones;
  final String? fechaNacimiento;
  final String? sexo;
  final String? telefono;
  final String? email;
  
  Cita({
    required this.id,
    required this.pacienteId,
    required this.pacienteDni,
    required this.pacienteNombres,
    required this.pacienteApellidos,
    required this.medicoId,
    required this.medicoNombres,
    required this.medicoApellidos,
    required this.medicoCmp,
    required this.establecimientoId,
    required this.establecimientoNombre,
    required this.establecimientoTipo,
    required this.especialidadId,
    required this.especialidadNombre,
    required this.fecha,
    required this.hora,
    required this.estado,
    this.motivo,
    this.observaciones,
    this.fechaNacimiento,
    this.sexo,
    this.telefono,
    this.email,
  });
  
  static int _parseInt(dynamic v, [int fallback = 0]) =>
      v == null ? fallback : (v is int ? v : int.tryParse('$v') ?? fallback);

  factory Cita.fromJson(Map<String, dynamic> json) {
    return Cita(
      id: _parseInt(json['id']),
      pacienteId: _parseInt(json['paciente_id']),
      pacienteDni: json['paciente_dni'] ?? '',
      pacienteNombres: json['paciente_nombres'] ?? '',
      pacienteApellidos: json['paciente_apellidos'] ?? '',
      medicoId: _parseInt(json['medico_id']),
      medicoNombres: json['medico_nombres'] ?? '',
      medicoApellidos: json['medico_apellidos'] ?? '',
      medicoCmp: json['cmp'] ?? '',
      establecimientoId: _parseInt(json['establecimiento_id']),
      establecimientoNombre: json['establecimiento_nombre'] ?? '',
      establecimientoTipo: json['establecimiento_tipo'] ?? '',
      especialidadId: _parseInt(json['especialidad_id']),
      especialidadNombre: json['especialidad_nombre'] ?? '',
      fecha: json['fecha'],
      hora: json['hora'],
      estado: json['estado'],
      motivo: json['motivo'],
      observaciones: json['observaciones'],
      fechaNacimiento: json['fecha_nacimiento'],
      sexo: json['sexo'],
      telefono: json['telefono'],
      email: json['email'],
    );
  }
  
  String get pacienteNombreCompleto => '$pacienteNombres $pacienteApellidos';
  String get medicoNombreCompleto => '$medicoNombres $medicoApellidos';
  
  String get estadoFormateado {
    switch (estado) {
      case 'programada':
        return 'Programada';
      case 'confirmada':
        return 'Confirmada';
      case 'atendida':
        return 'Atendida';
      case 'no_asistio':
        return 'No asistió';
      case 'cancelada':
        return 'Cancelada';
      default:
        return estado;
    }
  }
  
  String get fechaFormateada {
    final fechaObj = DateTime.parse(fecha);
    return '${fechaObj.day}/${fechaObj.month}/${fechaObj.year}';
  }
}
